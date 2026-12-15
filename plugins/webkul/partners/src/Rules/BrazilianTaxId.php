<?php

namespace Webkul\Partner\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Webkul\Partner\Enums\AccountType;
use Webkul\Partner\Support\BrazilianDocument;

/**
 * Validates the partner tax ID as a CPF (individual) or CNPJ (company)
 * when the partner is Brazilian or has no country set.
 */
class BrazilianTaxId implements ValidationRule
{
    public function __construct(
        protected AccountType|string|null $accountType,
        protected ?int $countryId = null,
    ) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (blank($value) || ! BrazilianDocument::applies($this->accountType, $this->countryId)) {
            return;
        }

        if (BrazilianDocument::isValid((string) $value, $this->accountType)) {
            return;
        }

        $fail(BrazilianDocument::isCompany($this->accountType)
            ? __('partners::brazil/document.validation.invalid-cnpj')
            : __('partners::brazil/document.validation.invalid-cpf'));
    }
}
