<?php

use Illuminate\Support\Facades\Validator;
use Webkul\Partner\Database\Factories\PartnerFactory;
use Webkul\Partner\Enums\AccountType;
use Webkul\Partner\Models\Partner;
use Webkul\Partner\Rules\BrazilianTaxId;
use Webkul\Partner\Support\BrazilianDocument;
use Webkul\Support\Models\Country;

require_once __DIR__.'/../../../../support/tests/Helpers/SecurityHelper.php';
require_once __DIR__.'/../../../../support/tests/Helpers/TestBootstrapHelper.php';

beforeEach(function () {
    TestBootstrapHelper::ensureERPInstalled();
    SecurityHelper::disableUserEvents();
});

afterEach(fn () => SecurityHelper::restoreUserEvents());

it('accepts valid CPFs with or without punctuation', function (string $cpf) {
    expect(BrazilianDocument::isValidCpf($cpf))->toBeTrue();
})->with(['529.982.247-25', '52998224725', '111.444.777-35']);

it('rejects invalid CPFs', function (string $cpf) {
    expect(BrazilianDocument::isValidCpf($cpf))->toBeFalse();
})->with(['529.982.247-26', '111.111.111-11', '123', '', 'ABC.DEF.GHI-JK']);

it('accepts valid numeric and alphanumeric CNPJs', function (string $cnpj) {
    expect(BrazilianDocument::isValidCnpj($cnpj))->toBeTrue();
})->with(['11.222.333/0001-81', '11222333000181', '12.ABC.345/01DE-35', '12abc34501de35']);

it('rejects invalid CNPJs', function (string $cnpj) {
    expect(BrazilianDocument::isValidCnpj($cnpj))->toBeFalse();
})->with(['11.222.333/0001-82', '00.000.000/0000-00', '12.ABC.345/01DE-3A', '1234']);

it('formats CPF and CNPJ', function () {
    expect(BrazilianDocument::format('52998224725', AccountType::INDIVIDUAL))->toBe('529.982.247-25')
        ->and(BrazilianDocument::format('12abc34501de35', AccountType::COMPANY))->toBe('12.ABC.345/01DE-35');
});

it('generates valid documents in the partner factory', function () {
    expect(BrazilianDocument::isValidCpf(PartnerFactory::fakeCpf()))->toBeTrue()
        ->and(BrazilianDocument::isValidCnpj(PartnerFactory::fakeCnpj()))->toBeTrue();
});

it('requires a CPF for individuals and a CNPJ for companies', function () {
    $validate = fn (string $value, AccountType $type) => Validator::make(
        ['tax_id' => $value],
        ['tax_id' => [new BrazilianTaxId($type)]],
    )->passes();

    expect($validate('529.982.247-25', AccountType::INDIVIDUAL))->toBeTrue()
        ->and($validate('11.222.333/0001-81', AccountType::INDIVIDUAL))->toBeFalse()
        ->and($validate('11.222.333/0001-81', AccountType::COMPANY))->toBeTrue()
        ->and($validate('529.982.247-25', AccountType::COMPANY))->toBeFalse();
});

it('does not validate tax IDs of partners from other countries', function () {
    $country = Country::query()->where('code', '!=', 'BR')->whereNotNull('code')->first();

    if (! $country) {
        $this->markTestSkipped('No non-Brazilian country seeded.');
    }

    $passes = Validator::make(
        ['tax_id' => '29ABCDE1234F1Z5'],
        ['tax_id' => [new BrazilianTaxId(AccountType::COMPANY, $country->id)]],
    )->passes();

    expect($passes)->toBeTrue();
});

it('stores Brazilian documents formatted', function () {
    $partner = Partner::factory()->create([
        'account_type' => AccountType::COMPANY,
        'tax_id'       => '11222333000181',
        'company_id'   => null,
        'title_id'     => null,
        'industry_id'  => null,
    ]);

    expect($partner->fresh()->tax_id)->toBe('11.222.333/0001-81');
});

it('rejects an invalid CPF through the API', function () {
    SecurityHelper::authenticateWithPermissions(['create_partner_partner']);

    $payload = Partner::factory()->make([
        'account_type' => AccountType::INDIVIDUAL,
        'tax_id'       => '529.982.247-26',
        'company_id'   => null,
        'title_id'     => null,
        'industry_id'  => null,
        'user_id'      => null,
        'creator_id'   => null,
    ])->toArray();

    $this->postJson(route('admin.api.v1.partners.partners.store'), $payload)
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['tax_id']);
});

it('requires a CPF for Brazilian individuals through the API', function () {
    SecurityHelper::authenticateWithPermissions(['create_partner_partner']);

    $payload = Partner::factory()->make([
        'account_type' => AccountType::INDIVIDUAL,
        'company_id'   => null,
        'title_id'     => null,
        'industry_id'  => null,
        'user_id'      => null,
        'creator_id'   => null,
    ])->toArray();

    unset($payload['tax_id']);

    $this->postJson(route('admin.api.v1.partners.partners.store'), $payload)
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['tax_id']);
});

it('does not require a tax ID for foreign partners', function () {
    $country = Country::query()->where('code', '!=', 'BR')->whereNotNull('code')->first();

    if (! $country) {
        $this->markTestSkipped('No non-Brazilian country seeded.');
    }

    SecurityHelper::authenticateWithPermissions(['create_partner_partner']);

    $payload = Partner::factory()->make([
        'account_type' => AccountType::COMPANY,
        'country_id'   => $country->id,
        'tax_id'       => null,
        'company_id'   => null,
        'title_id'     => null,
        'industry_id'  => null,
        'user_id'      => null,
        'creator_id'   => null,
    ])->toArray();

    $this->postJson(route('admin.api.v1.partners.partners.store'), $payload)
        ->assertCreated();
});

it('rejects a CNPJ already used by another partner', function () {
    $existing = Partner::factory()->create([
        'account_type' => AccountType::COMPANY,
        'tax_id'       => '11.222.333/0001-81',
        'company_id'   => null,
        'title_id'     => null,
        'industry_id'  => null,
    ]);

    $validator = Validator::make(
        ['tax_id' => '11222333000181'],
        ['tax_id' => [new BrazilianTaxId(AccountType::COMPANY)]],
    );

    expect($validator->fails())->toBeTrue()
        ->and($validator->errors()->first('tax_id'))->toContain($existing->name);

    // The partner itself may keep its own document on update.
    expect(Validator::make(
        ['tax_id' => '11.222.333/0001-81'],
        ['tax_id' => [new BrazilianTaxId(AccountType::COMPANY, null, $existing->id)]],
    )->passes())->toBeTrue();
});

it('allows reusing the document of an archived partner', function () {
    $archived = Partner::factory()->create([
        'account_type' => AccountType::INDIVIDUAL,
        'tax_id'       => '529.982.247-25',
        'company_id'   => null,
        'title_id'     => null,
        'industry_id'  => null,
    ]);

    $archived->delete();

    expect(Validator::make(
        ['tax_id' => '529.982.247-25'],
        ['tax_id' => [new BrazilianTaxId(AccountType::INDIVIDUAL)]],
    )->passes())->toBeTrue();
});

it('rejects a duplicate CPF through the API', function () {
    SecurityHelper::authenticateWithPermissions(['create_partner_partner']);

    $existing = createBrazilPartner(['tax_id' => '529.982.247-25']);

    $payload = Partner::factory()->make([
        'account_type' => AccountType::INDIVIDUAL,
        'tax_id'       => '52998224725',
        'company_id'   => null,
        'title_id'     => null,
        'industry_id'  => null,
        'user_id'      => null,
        'creator_id'   => null,
    ])->toArray();

    $this->postJson(route('admin.api.v1.partners.partners.store'), $payload)
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['tax_id']);

    expect($existing->exists)->toBeTrue();
});

function createBrazilPartner(array $overrides = []): Partner
{
    return Partner::factory()->create(array_merge([
        'account_type' => AccountType::INDIVIDUAL,
        'company_id'   => null,
        'title_id'     => null,
        'industry_id'  => null,
    ], $overrides));
}
