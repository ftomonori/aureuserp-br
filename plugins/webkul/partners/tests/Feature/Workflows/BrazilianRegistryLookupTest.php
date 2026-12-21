<?php

use Filament\Actions\Testing\TestAction;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\URL;
use Livewire\Livewire;
use Webkul\Contact\Filament\Resources\PartnerResource\Pages\CreatePartner;
use Webkul\Partner\Enums\AccountType;
use Webkul\Partner\Models\Partner;
use Webkul\Partner\Support\BrazilianRegistryLookup;
use Webkul\Partner\Support\CountryName;
use Webkul\PluginManager\Models\Plugin;
use Webkul\PluginManager\Package;
use Webkul\Support\Models\Country;
use Webkul\Support\Models\State;

require_once __DIR__.'/../../../../support/tests/Helpers/SecurityHelper.php';
require_once __DIR__.'/../../../../support/tests/Helpers/TestBootstrapHelper.php';
require_once __DIR__.'/../../../../support/tests/Helpers/FilamentHelper.php';

beforeEach(function () {
    TestBootstrapHelper::ensureERPInstalled();
    SecurityHelper::disableUserEvents();
    Cache::flush();
    config(['services.brasilapi.enabled' => true]);
});

afterEach(fn () => SecurityHelper::restoreUserEvents());

function actingAsContactsUser(): void
{
    TestBootstrapHelper::ensurePluginInstalled('contacts');

    DB::table('plugins')->updateOrInsert(
        ['name' => 'contacts'],
        ['is_installed' => true, 'is_active' => true, 'updated_at' => now()],
    );

    Package::$plugins = Plugin::all()->keyBy('name');

    URL::resolveMissingNamedRoutesUsing(fn () => '#');

    FilamentHelper::actingAs(['create_contact_partner', 'view_any_contact_partner']);
}

function brasilApiCnpj(array $overrides = []): array
{
    return array_merge([
        'cnpj'                         => '11222333000181',
        'razao_social'                 => 'EMPRESA EXEMPLO LTDA',
        'nome_fantasia'                => 'EXEMPLO',
        'descricao_situacao_cadastral' => 'ATIVA',
        'descricao_tipo_de_logradouro' => 'RUA',
        'logradouro'                   => 'DAS FLORES',
        'numero'                       => '100',
        'complemento'                  => 'SALA 2',
        'bairro'                       => 'CENTRO',
        'municipio'                    => 'SAO PAULO',
        'uf'                           => 'SP',
        'cep'                          => '01001000',
        'ddd_telefone_1'               => '1123456789',
        'ddd_telefone_2'               => '11987654321',
        'email'                        => 'CONTATO@EXEMPLO.COM.BR',
    ], $overrides);
}

it('maps Receita Federal CNPJ data to partner fields', function () {
    Http::fake(['brasilapi.com.br/api/cnpj/v1/11222333000181' => Http::response(brasilApiCnpj())]);

    expect(BrazilianRegistryLookup::cnpj('11.222.333/0001-81'))->toMatchArray([
        'name'         => 'EMPRESA EXEMPLO LTDA',
        'street1'      => 'RUA DAS FLORES, 100',
        'street2'      => 'SALA 2',
        'neighborhood' => 'CENTRO',
        'city'         => 'SAO PAULO',
        'zip'          => '01001-000',
        'state_code'   => 'SP',
        'phone'        => '(11) 2345-6789',
        'mobile'       => '(11) 98765-4321',
        'email'        => 'contato@exemplo.com.br',
        'is_active'    => true,
    ]);
});

it('maps CNAE, foundation date and taxation from CNPJ data', function () {
    Http::fake(['brasilapi.com.br/*' => Http::response(brasilApiCnpj([
        'cnae_fiscal'           => 4711302,
        'data_inicio_atividade' => '2010-01-05',
        'opcao_pelo_simples'    => true,
        'opcao_pelo_mei'        => false,
        'regime_tributario'     => [
            ['ano' => 2024, 'forma_de_tributacao' => 'LUCRO PRESUMIDO'],
            ['ano' => 2022, 'forma_de_tributacao' => 'LUCRO REAL'],
        ],
    ]))]);

    expect(BrazilianRegistryLookup::cnpj('11222333000181'))->toMatchArray([
        'trade_name'   => 'EXEMPLO',
        'cnae'         => '4711-3/02',
        'founded_date' => '2010-01-05',
        'is_simples'   => true,
        'is_mei'       => false,
        'taxation'     => 'LUCRO PRESUMIDO',
    ]);
});

it('flags a CNPJ that is not active', function () {
    Http::fake(['brasilapi.com.br/*' => Http::response(brasilApiCnpj(['descricao_situacao_cadastral' => 'BAIXADA']))]);

    expect(BrazilianRegistryLookup::cnpj('11222333000181'))
        ->toMatchArray(['status' => 'BAIXADA', 'is_active' => false]);
});

it('does not call the service for an invalid CNPJ or when disabled', function () {
    Http::fake();

    expect(BrazilianRegistryLookup::cnpj('11.222.333/0001-82'))->toBeNull();

    config(['services.brasilapi.enabled' => false]);

    expect(BrazilianRegistryLookup::cnpj('11.222.333/0001-81'))->toBeNull();

    Http::assertNothingSent();
});

it('returns null and caches nothing when the service fails', function () {
    Http::fake(['brasilapi.com.br/*' => Http::response(['message' => 'not found'], 404)]);

    expect(BrazilianRegistryLookup::cnpj('11222333000181'))->toBeNull()
        ->and(Cache::has('partners:brazil-lookup:cnpj:v2:11222333000181'))->toBeFalse();
});

it('puts each CNPJ phone in the phone or mobile field by its format', function (?string $first, ?string $second, ?string $phone, ?string $mobile) {
    Http::fake(['brasilapi.com.br/*' => Http::response(brasilApiCnpj([
        'ddd_telefone_1' => $first,
        'ddd_telefone_2' => $second,
    ]))]);

    expect(BrazilianRegistryLookup::cnpj('11222333000181'))->toMatchArray([
        'phone'  => $phone,
        'mobile' => $mobile,
    ]);
})->with([
    'landline then mobile'     => ['1123456789', '11987654321', '(11) 2345-6789', '(11) 98765-4321'],
    'mobile then landline'     => ['11987654321', '1123456789', '(11) 2345-6789', '(11) 98765-4321'],
    'mobile only'              => ['11987654321', null, null, '(11) 98765-4321'],
    'landline only'            => ['', '1123456789', '(11) 2345-6789', null],
    'two landlines'            => ['1123456789', '1133334444', '(11) 2345-6789', null],
    'two mobiles'              => ['11987654321', '11912345678', null, '(11) 98765-4321'],
    'mobile without ninth 9'   => ['1187654321', null, null, '(11) 98765-4321'],
    'formatted mobile'         => ['(21) 99876-5432', null, null, '(21) 99876-5432'],
]);

it('looks up a CEP and falls back to ViaCEP', function () {
    Http::fake([
        'brasilapi.com.br/*' => Http::response([], 500),
        'viacep.com.br/*'    => Http::response([
            'cep'        => '01001-000',
            'logradouro' => 'Praça da Sé',
            'bairro'     => 'Sé',
            'localidade' => 'São Paulo',
            'uf'         => 'SP',
        ]),
    ]);

    expect(BrazilianRegistryLookup::cep('01001-000'))->toBe([
        'street1'      => 'Praça da Sé',
        'neighborhood' => 'Sé',
        'city'         => 'São Paulo',
        'zip'          => '01001-000',
        'state_code'   => 'SP',
    ]);
});

it('fills a new company contact from its CNPJ', function () {
    actingAsContactsUser();

    Http::fake(['brasilapi.com.br/*' => Http::response(brasilApiCnpj())]);

    $brazil = Country::query()->where('code', 'BR')->firstOrFail();
    $saoPaulo = State::query()->where('country_id', $brazil->id)->where('code', 'SP')->firstOrFail();

    Livewire::test(CreatePartner::class)
        ->fillForm(['account_type' => AccountType::COMPANY->value, 'phone' => '(11) 1111-1111'])
        ->fillForm(['tax_id' => '11.222.333/0001-81'])
        ->assertSchemaStateSet([
            'name'       => 'EMPRESA EXEMPLO LTDA',
            'street1'    => 'RUA DAS FLORES, 100',
            'city'       => 'SAO PAULO',
            'zip'        => '01001-000',
            'phone'      => '(11) 1111-1111',
            'email'      => 'contato@exemplo.com.br',
            'country_id' => $brazil->id,
            'state_id'   => $saoPaulo->id,
        ]);

    Notification::assertNotified(__('partners::brazil/document.lookup.cnpj-filled-title'));
});

it('shows the CNPJ filled alert once when the lookup button follows the automatic lookup', function () {
    actingAsContactsUser();

    Http::fake(['brasilapi.com.br/*' => Http::response(brasilApiCnpj())]);

    Livewire::test(CreatePartner::class)
        ->fillForm(['account_type' => AccountType::COMPANY->value])
        ->fillForm(['tax_id' => '11.222.333/0001-81'])
        ->callAction(TestAction::make('lookupCnpj')->schemaComponent('tax_id'))
        ->assertSchemaStateSet(['name' => 'EMPRESA EXEMPLO LTDA']);

    expect(FilamentHelper::visibleNotificationCount(__('partners::brazil/document.lookup.cnpj-filled-title')))->toBe(1);
});

it('does not look up the CNPJ of an individual', function () {
    actingAsContactsUser();

    Http::fake();

    Livewire::test(CreatePartner::class)
        ->fillForm(['account_type' => AccountType::INDIVIDUAL->value])
        ->fillForm(['tax_id' => '529.982.247-25'])
        ->assertSchemaStateSet(['name' => null]);

    Http::assertNothingSent();
});

it('fills the address from the CEP without replacing typed fields', function () {
    actingAsContactsUser();

    Http::fake(['brasilapi.com.br/*' => Http::response([
        'cep'          => '01001000',
        'state'        => 'SP',
        'city'         => 'São Paulo',
        'neighborhood' => 'Sé',
        'street'       => 'Praça da Sé',
    ])]);

    Livewire::test(CreatePartner::class)
        ->fillForm(['city' => 'Minha cidade'])
        ->fillForm(['zip' => '01001000'])
        ->assertSchemaStateSet([
            'zip'          => '01001-000',
            'street1'      => 'Praça da Sé',
            'neighborhood' => 'Sé',
            'city'         => 'Minha cidade',
        ]);
});

it('skips CPF/CNPJ rules and lookups for a contact outside Brazil', function () {
    actingAsContactsUser();

    Http::fake();

    Livewire::test(CreatePartner::class)
        ->fillForm([
            'account_type' => AccountType::COMPANY->value,
            'is_foreign'   => true,
            'name'         => 'Foreign Company Without Country',
            'tax_id'       => 'DE123456789',
            'zip'          => '10115000',
        ])
        ->call('create')
        ->assertHasNoFormErrors(['tax_id']);

    Http::assertNothingSent();

    expect(Partner::query()->where('tax_id', 'DE123456789')->first())
        ->is_foreign->toBeTrue();
});

it('still requires a valid CNPJ when the contact is not flagged as foreign', function () {
    actingAsContactsUser();

    Livewire::test(CreatePartner::class)
        ->fillForm([
            'account_type' => AccountType::COMPANY->value,
            'name'         => 'Brazilian Company',
            'tax_id'       => 'DE123456789',
        ])
        ->call('create')
        ->assertHasFormErrors(['tax_id']);
});

it('flags the contact as foreign when a foreign country is chosen', function () {
    actingAsContactsUser();

    $country = Country::query()->where('code', 'US')->firstOrFail();

    Livewire::test(CreatePartner::class)
        ->fillForm(['country_id' => $country->id])
        ->assertSchemaStateSet(['is_foreign' => true]);
});

it('shows country names in the user language', function () {
    app()->setLocale('pt_BR');

    $brazil = Country::query()->where('code', 'BR')->firstOrFail();

    expect(CountryName::for($brazil))->toBe('Brasil')
        ->and(CountryName::options()[$brazil->id])->toBe('Brasil');
});

it('has every Brazilian label translated', function (string $locale) {
    app()->setLocale($locale);

    foreach (['cpf', 'cnpj', 'cep', 'foreign-contact'] as $key) {
        expect(__("partners::brazil/document.{$key}"))->not->toStartWith('partners::');
    }
})->with(['pt_BR', 'en', 'es', 'fr', 'ar']);
