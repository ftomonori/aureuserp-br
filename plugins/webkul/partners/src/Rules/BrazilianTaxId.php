<?php

namespace Webkul\Partner\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Webkul\Partner\Enums\AccountType;
use Webkul\Partner\Support\BrazilianDocument;

/**
 * Validates the partner tax ID as a CPF (individual) or CNPJ (company)
 * when the partner is Brazilian or has no country set, and rejects a
 * document already used by another active partner.
 */
class BrazilianTaxId implements ValidationRule
{
    public function __construct(
        protected AccountType|string|null $accountType,
        protected ?int $countryId = null,
        protected ?int $ignorePartnerId = null,
        protected bool $isForeign = false,
    ) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (blank($value) || ! BrazilianDocument::applies($this->accountType, $this->countryId, $this->isForeign)) {
            return;
        }

        $isCompany = BrazilianDocument::isCompany($this->accountType);

        if (! BrazilianDocument::isValid((string) $value, $this->accountType)) {
            $fail($isCompany
                ? __('partners::brazil/document.validation.invalid-cnpj')
                : __('partners::brazil/document.validation.invalid-cpf'));

            return;
        }

        $duplicate = BrazilianDocument::findDuplicate((string) $value, $this->accountType, $this->ignorePartnerId);

        if ($duplicate) {
            $fail(__($isCompany
                ? 'partners::brazil/document.validation.duplicate-cnpj'
                : 'partners::brazil/document.validation.duplicate-cpf', ['name' => $duplicate->name]));
        }
    }
}
