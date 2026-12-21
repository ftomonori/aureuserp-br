<?php

namespace Webkul\Partner\Support;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;
use Webkul\Support\Models\Country;
use Webkul\Support\Models\State;

/**
 * Looks up public Brazilian registry data to pre-fill partner forms.
 *
 * - CNPJ: BrasilAPI, which serves the Receita Federal open CNPJ dataset
 *   (razão social, endereço, telefone, e-mail e situação cadastral).
 * - CEP: BrasilAPI (Correios and other sources), with ViaCEP as fallback.
 *
 * There is no free public source for CPF data (Serpro "Consulta CPF" is a
 * paid contract and returns only name and status), so CPFs are only
 * validated locally by {@see BrazilianDocument}.
 *
 * Every method returns null on any failure so the form keeps working when
 * the services are down or unreachable.
 */
class BrazilianRegistryLookup
{
    public const CACHE_TTL_SECONDS = 86400;

    public static function enabled(): bool
    {
        return (bool) config('services.brasilapi.enabled', true);
    }

    /**
     * @return array{
     *     name: ?string, trade_name: ?string, street1: ?string, street2: ?string,
     *     neighborhood: ?string, city: ?string, zip: ?string, state_code: ?string, phone: ?string,
     *     mobile: ?string, email: ?string, status: ?string, is_active: bool,
     *     cnae: ?string, cnae_description: ?string, founded_date: ?string,
     *     is_simples: ?bool, is_mei: ?bool, taxation: ?string
     * }|null
     */
    public static function cnpj(?string $cnpj): ?array
    {
        $cnpj = BrazilianDocument::normalize($cnpj);

        if (! static::enabled() || ! BrazilianDocument::isValidCnpj($cnpj)) {
            return null;
        }

        return static::remember("cnpj:v2:{$cnpj}", function () use ($cnpj) {
            $data = static::get(static::baseUrl()."/cnpj/v1/{$cnpj}");

            return $data ? static::mapCnpj($data) : null;
        });
    }

    /**
     * @return array{street1: ?string, neighborhood: ?string, city: ?string, zip: string, state_code: ?string}|null
     */
    public static function cep(?string $cep): ?array
    {
        $cep = preg_replace('/\D/', '', (string) $cep);

        if (! static::enabled() || strlen($cep) !== 8) {
            return null;
        }

        return static::remember("cep:{$cep}", function () use ($cep) {
            if ($data = static::get(static::baseUrl()."/cep/v1/{$cep}")) {
                return [
                    'street1'      => static::clean($data['street'] ?? null),
                    'neighborhood' => static::clean($data['neighborhood'] ?? null),
                    'city'         => static::clean($data['city'] ?? null),
                    'zip'          => static::formatCep($cep),
                    'state_code'   => static::clean($data['state'] ?? null),
                ];
            }

            $data = static::get(static::viaCepUrl()."/{$cep}/json/");

            if (! $data || ! empty($data['erro'])) {
                return null;
            }

            return [
                'street1'      => static::clean($data['logradouro'] ?? null),
                'neighborhood' => static::clean($data['bairro'] ?? null),
                'city'         => static::clean($data['localidade'] ?? null),
                'zip'          => static::formatCep($cep),
                'state_code'   => static::clean($data['uf'] ?? null),
            ];
        });
    }

    public static function mapCnpj(array $data): array
    {
        $street = trim(implode(' ', array_filter([
            static::clean($data['descricao_tipo_de_logradouro'] ?? null),
            static::clean($data['logradouro'] ?? null),
        ])));

        $number = static::clean($data['numero'] ?? null);

        $street1 = $street !== ''
            ? $street.($number ? ", {$number}" : '')
            : null;

        $status = static::clean($data['descricao_situacao_cadastral'] ?? null);

        $phones = collect([$data['ddd_telefone_1'] ?? null, $data['ddd_telefone_2'] ?? null])
            ->map(fn (mixed $phone): ?string => static::formatPhone(is_scalar($phone) ? (string) $phone : null))
            ->filter();

        $zip = preg_replace('/\D/', '', (string) ($data['cep'] ?? ''));

        return [
            'name'         => static::clean($data['razao_social'] ?? null),
            'trade_name'   => static::clean($data['nome_fantasia'] ?? null),
            'street1'      => $street1,
            'street2'      => static::clean($data['complemento'] ?? null),
            'neighborhood' => static::clean($data['bairro'] ?? null),
            'city'         => static::clean($data['municipio'] ?? null),
            'zip'          => strlen($zip) === 8 ? static::formatCep($zip) : null,
            'state_code'   => static::clean($data['uf'] ?? null),
            'phone'        => $phones->reject(fn (string $phone): bool => static::isMobilePhone($phone))->first(),
            'mobile'       => $phones->first(fn (string $phone): bool => static::isMobilePhone($phone)),
            'email'        => filled($data['email'] ?? null) ? mb_strtolower(trim($data['email'])) : null,
            'status'       => $status,
            'is_active'    => $status === null || mb_strtoupper($status) === 'ATIVA',

            'cnae'             => static::formatCnae($data['cnae_fiscal'] ?? null),
            'cnae_description' => static::clean($data['cnae_fiscal_descricao'] ?? null),
            'founded_date'     => static::date($data['data_inicio_atividade'] ?? null),
            'is_simples'       => is_bool($data['opcao_pelo_simples'] ?? null) ? $data['opcao_pelo_simples'] : null,
            'is_mei'           => is_bool($data['opcao_pelo_mei'] ?? null) ? $data['opcao_pelo_mei'] : null,
            'taxation'         => static::latestTaxation($data['regime_tributario'] ?? null),
        ];
    }

    /**
     * CNAE as 9999-9/99 (e.g. 6201-5/01).
     */
    public static function formatCnae(mixed $value): ?string
    {
        $digits = str_pad(preg_replace('/\D/', '', (string) $value), 7, '0', STR_PAD_LEFT);

        if ((int) $digits === 0) {
            return null;
        }

        return substr($digits, 0, 4).'-'.substr($digits, 4, 1).'/'.substr($digits, 5, 2);
    }

    /**
     * Most recent "forma de tributação" (LUCRO REAL, LUCRO PRESUMIDO...)
     * declared by the company, when the Receita Federal publishes it.
     */
    protected static function latestTaxation(mixed $regimes): ?string
    {
        if (! is_array($regimes)) {
            return null;
        }

        $latest = collect($regimes)
            ->filter(fn (mixed $regime): bool => is_array($regime) && filled($regime['forma_de_tributacao'] ?? null))
            ->sortByDesc(fn (array $regime): int => (int) ($regime['ano'] ?? 0))
            ->first();

        return $latest ? mb_strtoupper(static::clean($latest['forma_de_tributacao'])) : null;
    }

    protected static function date(mixed $value): ?string
    {
        return is_string($value) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) ? $value : null;
    }

    public static function brazilId(): ?int
    {
        return Country::query()->where('code', BrazilianDocument::BRAZIL_COUNTRY_CODE)->value('id');
    }

    public static function stateId(?string $uf): ?int
    {
        $countryId = static::brazilId();

        if (blank($uf) || ! $countryId) {
            return null;
        }

        return State::query()
            ->where('country_id', $countryId)
            ->where('code', strtoupper($uf))
            ->value('id');
    }

    /**
     * Phone as (99) 9999-9999 (landline) or (99) 99999-9999 (mobile). Mobiles
     * still registered with 8 digits (first digit 6 to 9, before the ninth
     * digit was added by Anatel) get the leading 9.
     */
    public static function formatPhone(?string $value): ?string
    {
        $digits = preg_replace('/\D/', '', (string) $value);

        if (strlen($digits) === 10 && in_array($digits[2], ['6', '7', '8', '9'], true)) {
            $digits = substr($digits, 0, 2).'9'.substr($digits, 2);
        }

        return match (strlen($digits)) {
            10      => sprintf('(%s) %s-%s', substr($digits, 0, 2), substr($digits, 2, 4), substr($digits, 6)),
            11      => sprintf('(%s) %s-%s', substr($digits, 0, 2), substr($digits, 2, 5), substr($digits, 7)),
            default => null,
        };
    }

    /**
     * Brazilian mobiles have 9 digits starting with 9 after the DDD; landlines
     * have 8 digits starting with 2 to 5.
     */
    public static function isMobilePhone(?string $value): bool
    {
        $digits = preg_replace('/\D/', '', (string) $value);

        return strlen($digits) === 11 && $digits[2] === '9';
    }

    public static function formatCep(string $cep): string
    {
        return substr($cep, 0, 5).'-'.substr($cep, 5, 3);
    }

    protected static function clean(mixed $value): ?string
    {
        $value = is_string($value) ? trim(preg_replace('/\s+/', ' ', $value)) : null;

        return filled($value) ? $value : null;
    }

    protected static function get(string $url): ?array
    {
        try {
            $response = Http::acceptJson()
                ->timeout((int) config('services.brasilapi.timeout', 8))
                ->get($url);

            return $response->successful() && is_array($response->json()) ? $response->json() : null;
        } catch (Throwable $e) {
            Log::warning('Brazilian registry lookup failed', ['url' => $url, 'error' => $e->getMessage()]);

            return null;
        }
    }

    /**
     * Cache only successful lookups, so a temporary outage is retried.
     */
    protected static function remember(string $key, callable $callback): ?array
    {
        $key = "partners:brazil-lookup:{$key}";

        if (is_array($cached = Cache::get($key))) {
            return $cached;
        }

        $result = $callback();

        if ($result !== null) {
            Cache::put($key, $result, static::CACHE_TTL_SECONDS);
        }

        return $result;
    }

    protected static function baseUrl(): string
    {
        return rtrim((string) config('services.brasilapi.url', 'https://brasilapi.com.br/api'), '/');
    }

    protected static function viaCepUrl(): string
    {
        return rtrim((string) config('services.viacep.url', 'https://viacep.com.br/ws'), '/');
    }
}
