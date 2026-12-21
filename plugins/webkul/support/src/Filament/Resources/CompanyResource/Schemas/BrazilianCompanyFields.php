<?php

namespace Webkul\Support\Filament\Resources\CompanyResource\Schemas;

use Closure;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Support\RawJs;
use Webkul\Partner\Support\BrazilianDocument;
use Webkul\Partner\Support\BrazilianRegistryLookup;
use Webkul\Support\Enums\TaxRegime;

/**
 * Brazilian company fields shared by the company and branch forms:
 * CNPJ with Receita Federal lookup, nome fantasia, inscrições estadual e
 * municipal, regime tributário, CNAE, bairro and CEP lookup.
 *
 * The Brazilian rules apply while the company has no country or is in Brazil.
 */
class BrazilianCompanyFields
{
    public static function taxId(string $defaultLabel, ?string $tooltip = null): TextInput
    {
        return TextInput::make('tax_id')
            ->label(fn (Get $get): string => static::isBrazilian($get) ? __('support::brazil/company.cnpj') : $defaultLabel)
            ->placeholder(fn (Get $get): ?string => static::isBrazilian($get) ? '00.000.000/0000-00' : null)
            ->mask(fn (Get $get): ?string => static::isBrazilian($get) ? BrazilianDocument::CNPJ_MASK : null)
            ->extraInputAttributes(['style' => 'text-transform: uppercase;'])
            ->unique(table: 'companies', ignoreRecord: true)
            ->rule(fn (Get $get): Closure => function (string $attribute, mixed $value, Closure $fail) use ($get): void {
                if (filled($value) && static::isBrazilian($get) && ! BrazilianDocument::isValidCnpj((string) $value)) {
                    $fail(__('partners::brazil/document.validation.invalid-cnpj'));
                }
            })
            ->dehydrateStateUsing(fn (?string $state, Get $get): ?string => filled($state) && static::isBrazilian($get)
                ? BrazilianDocument::formatCnpj($state)
                : $state)
            ->live(onBlur: true)
            ->afterStateUpdated(function (?string $state, Get $get, Set $set): void {
                if (static::canLookup($get) && BrazilianDocument::isValidCnpj($state)) {
                    static::fillFromCnpj($state, $get, $set, overwrite: false);
                }
            })
            ->suffixAction(
                Action::make('lookupCnpj')
                    ->icon('heroicon-m-magnifying-glass')
                    ->tooltip(__('partners::brazil/document.lookup.action'))
                    ->visible(fn (Get $get): bool => static::canLookup($get))
                    ->action(fn (?string $state, Get $get, Set $set) => static::fillFromCnpj($state, $get, $set, overwrite: true))
            )
            ->when($tooltip, fn (TextInput $input) => $input->hintIcon('heroicon-o-question-mark-circle', tooltip: $tooltip))
            ->maxLength(255);
    }

    public static function tradeName(): TextInput
    {
        return TextInput::make('trade_name')
            ->label(__('support::brazil/company.trade-name'))
            ->maxLength(255);
    }

    public static function stateRegistration(): TextInput
    {
        return TextInput::make('state_registration')
            ->label(__('support::brazil/company.state-registration'))
            ->placeholder(__('support::brazil/company.state-registration-placeholder'))
            ->dehydrateStateUsing(fn (?string $state): ?string => filled($state) ? mb_strtoupper(trim($state)) : null)
            ->maxLength(255);
    }

    public static function municipalRegistration(): TextInput
    {
        return TextInput::make('municipal_registration')
            ->label(__('support::brazil/company.municipal-registration'))
            ->maxLength(255);
    }

    public static function taxRegime(): Select
    {
        return Select::make('tax_regime')
            ->label(__('support::brazil/company.tax-regime'))
            ->options(TaxRegime::class);
    }

    public static function cnae(): TextInput
    {
        return TextInput::make('cnae')
            ->label(__('support::brazil/company.cnae'))
            ->placeholder('0000-0/00')
            ->mask('9999-9/99')
            ->maxLength(255);
    }

    public static function zip(string $label): TextInput
    {
        return TextInput::make('zip')
            ->label($label)
            ->mask(fn (Get $get): ?string => static::isBrazilian($get) ? '99999-999' : null)
            ->placeholder(fn (Get $get): ?string => static::isBrazilian($get) ? '00000-000' : null)
            ->live(onBlur: true)
            ->afterStateUpdated(fn (?string $state, Get $get, Set $set) => static::fillFromCep($state, $get, $set))
            ->maxLength(255);
    }

    public static function neighborhood(): TextInput
    {
        return TextInput::make('neighborhood')
            ->label(__('support::brazil/company.neighborhood'))
            ->maxLength(255);
    }

    /**
     * (99) 9999-9999 for landlines, (99) 99999-9999 for mobiles.
     */
    public static function phone(string $name, string $label): TextInput
    {
        return TextInput::make($name)
            ->label($label)
            ->mask(fn (Get $get): ?RawJs => static::isBrazilian($get) ? RawJs::make(<<<'JS'
                $input.replace(/\D/g, '').length > 10 ? '(99) 99999-9999' : '(99) 9999-99999'
            JS) : null)
            ->placeholder(fn (Get $get): ?string => static::isBrazilian($get)
                ? ($name === 'mobile' ? '(11) 91234-5678' : '(11) 3456-7890')
                : null)
            ->tel()
            ->maxLength(255);
    }

    public static function isBrazilian(Get $get): bool
    {
        $countryId = $get('country_id');

        return BrazilianDocument::appliesToCountry(filled($countryId) ? (int) $countryId : null);
    }

    public static function canLookup(Get $get): bool
    {
        return BrazilianRegistryLookup::enabled() && static::isBrazilian($get);
    }

    /**
     * Fill the form with Receita Federal data for the CNPJ. When $overwrite is
     * false (automatic lookup on blur) only empty fields are filled, so data
     * typed by the user is never replaced.
     *
     * Clicking the lookup button also blurs the field, so both lookups run;
     * the notifications have fixed ids so the second replaces the first.
     */
    public static function fillFromCnpj(?string $cnpj, Get $get, Set $set, bool $overwrite): void
    {
        $data = BrazilianRegistryLookup::cnpj($cnpj);

        if (! $data) {
            if ($overwrite) {
                Notification::make('brazil-cnpj-not-found')
                    ->warning()
                    ->title(__('partners::brazil/document.lookup.cnpj-not-found-title'))
                    ->body(__('partners::brazil/document.lookup.cnpj-not-found-body'))
                    ->send();
            }

            return;
        }

        $taxRegime = TaxRegime::fromRegistry($data['is_mei'] ?? null, $data['is_simples'] ?? null, $data['taxation'] ?? null);

        $values = [
            'name'         => $data['name'],
            'trade_name'   => $data['trade_name'],
            'cnae'         => $data['cnae'] ?? null,
            'tax_regime'   => $taxRegime?->value,
            'founded_date' => $data['founded_date'] ?? null,
            'street1'      => $data['street1'],
            'street2'      => $data['street2'],
            'neighborhood' => $data['neighborhood'],
            'city'         => $data['city'],
            'zip'          => $data['zip'],
            'phone'        => $data['phone'],
            'mobile'       => $data['mobile'],
            'email'        => $data['email'],
            'country_id'   => BrazilianRegistryLookup::brazilId(),
            'state_id'     => BrazilianRegistryLookup::stateId($data['state_code']),
        ];

        $filled = static::fill($values, $get, $set, $overwrite);

        if (! $data['is_active']) {
            Notification::make('brazil-cnpj-inactive')
                ->danger()
                ->persistent()
                ->title(__('partners::brazil/document.lookup.cnpj-inactive-title', ['status' => $data['status']]))
                ->body(__('partners::brazil/document.lookup.cnpj-inactive-body', ['status' => $data['status']]))
                ->send();
        }

        if ($filled) {
            Notification::make('brazil-cnpj-filled')
                ->success()
                ->title(__('partners::brazil/document.lookup.cnpj-filled-title'))
                ->body(__('support::brazil/company.cnpj-filled-body'))
                ->send();
        }
    }

    /**
     * Fill the empty address fields from a Brazilian CEP.
     */
    public static function fillFromCep(?string $zip, Get $get, Set $set): void
    {
        $digits = preg_replace('/\D/', '', (string) $zip);

        if (strlen($digits) !== 8 || ! static::canLookup($get)) {
            return;
        }

        $data = BrazilianRegistryLookup::cep($digits);

        if (! $data) {
            Notification::make()
                ->warning()
                ->title(__('partners::brazil/document.lookup.cep-not-found-title'))
                ->send();

            return;
        }

        $set('zip', $data['zip']);

        static::fill([
            'street1'      => $data['street1'],
            'neighborhood' => $data['neighborhood'],
            'city'         => $data['city'],
            'country_id'   => BrazilianRegistryLookup::brazilId(),
            'state_id'     => BrazilianRegistryLookup::stateId($data['state_code']),
        ], $get, $set, overwrite: false);
    }

    /**
     * @param  array<string, mixed>  $values
     */
    protected static function fill(array $values, Get $get, Set $set, bool $overwrite): bool
    {
        $filled = false;

        foreach ($values as $field => $value) {
            if (blank($value) || (! $overwrite && filled($get($field)))) {
                continue;
            }

            $set($field, $value);

            $filled = true;
        }

        return $filled;
    }
}
