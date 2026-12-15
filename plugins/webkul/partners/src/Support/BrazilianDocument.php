<?php

namespace Webkul\Partner\Support;

use Webkul\Partner\Enums\AccountType;
use Webkul\Partner\Models\Partner;
use Webkul\Support\Models\Country;

/**
 * CPF (pessoa física) and CNPJ (pessoa jurídica) helpers.
 *
 * CNPJ supports the alphanumeric format introduced by the Receita Federal
 * (IN RFB 2.229/2024): the first 12 characters may be letters or digits and
 * the two check digits stay numeric. Each character is weighted by its
 * ASCII code minus 48, so purely numeric CNPJs keep validating as before.
 */
class BrazilianDocument
{
    public const BRAZIL_COUNTRY_CODE = 'BR';

    public const CPF_MASK = '999.999.999-99';

    public const CNPJ_MASK = '**.***.***/****-99';

    /**
     * Strip punctuation and upper-case the value.
     */
    public static function normalize(?string $value): string
    {
        return strtoupper(preg_replace('/[^0-9A-Za-z]/', '', (string) $value));
    }

    public static function isValidCpf(?string $value): bool
    {
        $cpf = static::normalize($value);

        if (! preg_match('/^\d{11}$/', $cpf) || preg_match('/^(\d)\1{10}$/', $cpf)) {
            return false;
        }

        for ($length = 9; $length < 11; $length++) {
            $sum = 0;

            for ($i = 0; $i < $length; $i++) {
                $sum += (int) $cpf[$i] * (($length + 1) - $i);
            }

            $digit = ((10 * $sum) % 11) % 10;

            if ((int) $cpf[$length] !== $digit) {
                return false;
            }
        }

        return true;
    }

    public static function isValidCnpj(?string $value): bool
    {
        $cnpj = static::normalize($value);

        if (! preg_match('/^[0-9A-Z]{12}\d{2}$/', $cnpj) || preg_match('/^(.)\1{13}$/', $cnpj)) {
            return false;
        }

        foreach ([12, 13] as $length) {
            $sum = 0;
            $weight = $length - 7;

            for ($i = 0; $i < $length; $i++) {
                $sum += (ord($cnpj[$i]) - 48) * $weight;
                $weight = $weight === 2 ? 9 : $weight - 1;
            }

            $remainder = $sum % 11;
            $digit = $remainder < 2 ? 0 : 11 - $remainder;

            if ((int) $cnpj[$length] !== $digit) {
                return false;
            }
        }

        return true;
    }

    public static function formatCpf(?string $value): string
    {
        $cpf = static::normalize($value);

        if (strlen($cpf) !== 11) {
            return (string) $value;
        }

        return substr($cpf, 0, 3).'.'.substr($cpf, 3, 3).'.'.substr($cpf, 6, 3).'-'.substr($cpf, 9, 2);
    }

    public static function formatCnpj(?string $value): string
    {
        $cnpj = static::normalize($value);

        if (strlen($cnpj) !== 14) {
            return (string) $value;
        }

        return substr($cnpj, 0, 2).'.'.substr($cnpj, 2, 3).'.'.substr($cnpj, 5, 3).'/'.substr($cnpj, 8, 4).'-'.substr($cnpj, 12, 2);
    }

    /**
     * Whether the partner is a legal entity (CNPJ) rather than a natural person (CPF).
     */
    public static function isCompany(AccountType|string|null $accountType): bool
    {
        $value = $accountType instanceof AccountType ? $accountType->value : $accountType;

        return $value === AccountType::COMPANY->value;
    }

    public static function isValid(?string $value, AccountType|string|null $accountType): bool
    {
        return static::isCompany($accountType)
            ? static::isValidCnpj($value)
            : static::isValidCpf($value);
    }

    public static function format(?string $value, AccountType|string|null $accountType): string
    {
        return static::isCompany($accountType)
            ? static::formatCnpj($value)
            : static::formatCpf($value);
    }

    public static function mask(AccountType|string|null $accountType): string
    {
        return static::isCompany($accountType) ? static::CNPJ_MASK : static::CPF_MASK;
    }

    /**
     * CPF/CNPJ rules apply to Brazilian partners and to partners without a
     * country yet. Partners from other countries keep a free-form tax ID.
     */
    public static function appliesToCountry(?int $countryId): bool
    {
        if (blank($countryId)) {
            return true;
        }

        return Country::query()
            ->whereKey($countryId)
            ->where('code', static::BRAZIL_COUNTRY_CODE)
            ->exists();
    }

    /**
     * Address records and other non person/company types are not checked.
     */
    public static function appliesToAccountType(AccountType|string|null $accountType): bool
    {
        $value = $accountType instanceof AccountType ? $accountType->value : $accountType;

        return in_array($value, [null, AccountType::INDIVIDUAL->value, AccountType::COMPANY->value], true);
    }

    /**
     * A partner flagged as "outside Brazil" keeps a free-form tax ID even
     * without a country.
     */
    public static function applies(AccountType|string|null $accountType, ?int $countryId, bool $isForeign = false): bool
    {
        return ! $isForeign
            && static::appliesToAccountType($accountType)
            && static::appliesToCountry($countryId);
    }

    /**
     * Another active (not archived) partner already using this document.
     * Ownership/company scopes are bypassed on purpose: a duplicate must be
     * caught even when the current user cannot see the other record.
     */
    public static function findDuplicate(?string $value, AccountType|string|null $accountType, ?int $ignorePartnerId = null): ?Partner
    {
        $normalized = static::normalize($value);

        if ($normalized === '') {
            return null;
        }

        return Partner::query()
            ->withoutGlobalScopes()
            ->whereNull('deleted_at')
            ->where('account_type', '!=', AccountType::ADDRESS->value)
            ->whereIn('tax_id', array_unique([static::format($normalized, $accountType), $normalized]))
            ->when($ignorePartnerId, fn ($query) => $query->whereKeyNot($ignorePartnerId))
            ->first(['id', 'name']);
    }

    public static function label(AccountType|string|null $accountType): string
    {
        return static::isCompany($accountType)
            ? __('partners::brazil/document.cnpj')
            : __('partners::brazil/document.cpf');
    }
}
