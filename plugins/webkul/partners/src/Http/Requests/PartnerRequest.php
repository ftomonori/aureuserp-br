<?php

namespace Webkul\Partner\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Webkul\Partner\Enums\AccountType;
use Webkul\Partner\Models\Partner;
use Webkul\Partner\Rules\BrazilianTaxId;
use Webkul\Partner\Support\BrazilianDocument;
use Webkul\Support\Rules\WithinAllowedCompanies;

class PartnerRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $isUpdate = $this->isMethod('PUT') || $this->isMethod('PATCH');
        $requiredRule = $isUpdate ? ['sometimes', 'required'] : ['required'];

        $rules = [
            'account_type'     => [...$requiredRule, 'string', Rule::enum(AccountType::class)],
            'name'             => [...$requiredRule, 'string', 'max:255'],
            'email'            => ['nullable', 'email', 'max:255'],
            'phone'            => ['nullable', 'string', 'max:20'],
            'mobile'           => ['nullable', 'string', 'max:20'],
            'avatar'           => ['nullable', 'string', 'max:255'],
            'job_title'        => ['nullable', 'string', 'max:255'],
            'website'          => ['nullable', 'url', 'max:255'],
            'tax_id'           => $this->taxIdRules($isUpdate),
            'is_foreign'       => ['sometimes', 'boolean'],
            'company_registry' => ['nullable', 'string', 'max:255'],
            'reference'        => ['nullable', 'string', 'max:255'],
            'color'            => ['nullable', 'string', 'max:7'],
            'street1'          => ['nullable', 'string', 'max:255'],
            'street2'          => ['nullable', 'string', 'max:255'],
            'neighborhood'     => ['nullable', 'string', 'max:255'],
            'city'             => ['nullable', 'string', 'max:255'],
            'zip'              => ['nullable', 'string', 'max:20'],
            'state_id'         => ['nullable', 'integer', 'exists:states,id'],
            'country_id'       => ['nullable', 'integer', 'exists:countries,id'],
            'parent_id'        => ['nullable', 'integer', 'exists:partners_partners,id'],
            'title_id'         => ['nullable', 'integer', 'exists:partners_titles,id'],
            'company_id'       => ['nullable', 'integer', 'exists:companies,id', new WithinAllowedCompanies],
            'industry_id'      => ['nullable', 'integer', 'exists:partners_industries,id'],
            'user_id'          => ['nullable', 'integer', 'exists:users,id'],
        ];

        return $rules;
    }

    /**
     * CPF for individuals, CNPJ for companies, required and unique when the
     * partner is Brazilian (or has no country). On update, missing fields
     * fall back to the stored partner.
     *
     * @return array<int, mixed>
     */
    protected function taxIdRules(bool $isUpdate): array
    {
        $partner = $this->routePartner();

        $accountType = $this->input('account_type', $partner?->account_type);
        $countryId = $this->has('country_id') ? $this->input('country_id') : $partner?->country_id;
        $countryId = filled($countryId) && is_numeric($countryId) ? (int) $countryId : null;

        $isForeign = $this->has('is_foreign') ? $this->boolean('is_foreign') : (bool) $partner?->is_foreign;

        $rule = new BrazilianTaxId($accountType, $countryId, $partner?->getKey(), $isForeign);

        if (! BrazilianDocument::applies($accountType, $countryId, $isForeign)) {
            return ['nullable', 'string', 'max:255', $rule];
        }

        if ($isUpdate && filled($partner?->tax_id)) {
            return ['sometimes', 'required', 'string', 'max:255', $rule];
        }

        return ['required', 'string', 'max:255', $rule];
    }

    protected function routePartner(): ?Partner
    {
        foreach (['partner', 'customer', 'vendor'] as $parameter) {
            $value = $this->route($parameter);

            if ($value instanceof Partner) {
                return $value;
            }

            if (filled($value) && is_numeric($value)) {
                return Partner::withoutGlobalScopes()->find($value);
            }
        }

        return null;
    }

    /**
     * Get body parameters for API documentation.
     *
     * @return array<string, array<string, mixed>>
     */
    public function bodyParameters(): array
    {
        return [
            'account_type' => [
                'description' => 'Account type',
                'example'     => AccountType::INDIVIDUAL->value,
            ],
            'name' => [
                'description' => 'Partner name (max 255 characters).',
                'example'     => 'Acme Corporation',
            ],
            'email' => [
                'description' => 'Email address (max 255 characters).',
                'example'     => 'contact@acme.com',
            ],
            'phone' => [
                'description' => 'Phone number (max 20 characters).',
                'example'     => '+1234567890',
            ],
            'mobile' => [
                'description' => 'Mobile number (max 20 characters).',
                'example'     => '+1234567890',
            ],
            'avatar' => [
                'description' => 'Avatar file path (max 255 characters).',
                'example'     => 'avatars/partner.jpg',
            ],
            'job_title' => [
                'description' => 'Job title (max 255 characters).',
                'example'     => 'CEO',
            ],
            'website' => [
                'description' => 'Website URL (max 255 characters).',
                'example'     => 'https://acme.com',
            ],
            'tax_id' => [
                'description' => 'Tax identification number. Required for Brazilian partners (or partners without a country, unless is_foreign is true): a valid CPF for individuals or a valid CNPJ (numeric or alphanumeric) for companies, not used by another active partner.',
                'example'     => '529.982.247-25',
            ],
            'is_foreign' => [
                'description' => 'Contact outside Brazil. When true, the tax ID is free-form and no CPF/CNPJ rules apply.',
                'example'     => false,
            ],
            'company_registry' => [
                'description' => 'Company registry number (max 255 characters).',
                'example'     => 'REG-123456',
            ],
            'reference' => [
                'description' => 'Reference code (max 255 characters).',
                'example'     => 'PART-001',
            ],
            'color' => [
                'description' => 'Color in hex format (max 7 characters).',
                'example'     => '#FF5733',
            ],
            'street1' => [
                'description' => 'Street address line 1 (max 255 characters).',
                'example'     => '123 Main Street',
            ],
            'street2' => [
                'description' => 'Street address line 2 (max 255 characters).',
                'example'     => 'Suite 100',
            ],
            'neighborhood' => [
                'description' => 'Neighborhood (bairro, max 255 characters).',
                'example'     => 'Centro',
            ],
            'city' => [
                'description' => 'City (max 255 characters).',
                'example'     => 'New York',
            ],
            'zip' => [
                'description' => 'Postal/ZIP code (max 20 characters).',
                'example'     => '10001',
            ],
            'state_id' => [
                'description' => 'State ID.',
                'example'     => 9,
            ],
            'country_id' => [
                'description' => 'Country ID.',
                'example'     => 233,
            ],
            'parent_id' => [
                'description' => 'Parent partner ID (for addresses and contacts).',
                'example'     => null,
            ],
            'title_id' => [
                'description' => 'Title ID.',
                'example'     => 1,
            ],
            'company_id' => [
                'description' => 'Company ID.',
                'example'     => 1,
            ],
            'industry_id' => [
                'description' => 'Industry ID.',
                'example'     => 1,
            ],
            'user_id' => [
                'description' => 'Associated user ID/Responsible Sale user.',
                'example'     => 1,
            ],
        ];
    }
}
