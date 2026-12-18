<?php

namespace Webkul\Support\Enums;

use Filament\Support\Contracts\HasLabel;

/**
 * Brazilian company tax regime (regime tributário).
 */
enum TaxRegime: string implements HasLabel
{
    case MEI = 'mei';

    case SIMPLES_NACIONAL = 'simples_nacional';

    case LUCRO_PRESUMIDO = 'lucro_presumido';

    case LUCRO_REAL = 'lucro_real';

    public function getLabel(): string
    {
        return match ($this) {
            self::MEI              => __('support::enums/tax-regime.mei'),
            self::SIMPLES_NACIONAL => __('support::enums/tax-regime.simples-nacional'),
            self::LUCRO_PRESUMIDO  => __('support::enums/tax-regime.lucro-presumido'),
            self::LUCRO_REAL       => __('support::enums/tax-regime.lucro-real'),
        };
    }

    /**
     * Regime from the Receita Federal CNPJ data: MEI and Simples Nacional come
     * from the current options, Lucro Real/Presumido from the latest declared
     * "forma de tributação". Null when the data does not tell.
     */
    public static function fromRegistry(?bool $isMei, ?bool $isSimples, ?string $taxation): ?self
    {
        if ($isMei) {
            return self::MEI;
        }

        if ($isSimples) {
            return self::SIMPLES_NACIONAL;
        }

        $taxation = mb_strtoupper((string) $taxation);

        return match (true) {
            str_contains($taxation, 'REAL')      => self::LUCRO_REAL,
            str_contains($taxation, 'PRESUMIDO') => self::LUCRO_PRESUMIDO,
            default                              => null,
        };
    }
}
