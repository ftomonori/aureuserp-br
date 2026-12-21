<?php

use Filament\Actions\Testing\TestAction;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\URL;
use Livewire\Livewire;
use Webkul\Partner\Models\Partner;
use Webkul\Support\Enums\TaxRegime;
use Webkul\Support\Filament\Resources\CompanyResource\Pages\CreateCompany;
use Webkul\Support\Filament\Resources\CompanyResource\Pages\EditCompany;
use Webkul\Support\Filament\Resources\CompanyResource\RelationManagers\BranchesRelationManager;
use Webkul\Support\Models\Company;
use Webkul\Support\Models\Country;
use Webkul\Support\Models\Currency;
use Webkul\Support\Models\State;

require_once __DIR__.'/../../Helpers/FilamentHelper.php';
require_once __DIR__.'/../../Helpers/TestBootstrapHelper.php';

beforeEach(function () {
    TestBootstrapHelper::ensureERPInstalled();

    SecurityHelper::disableUserEvents();

    URL::resolveMissingNamedRoutesUsing(fn () => '#');

    Cache::flush();

    config(['services.brasilapi.enabled' => true]);

    FilamentHelper::actingAs([
        'view_any_support_company',
        'view_support_company',
        'create_support_company',
        'update_support_company',
    ]);
});

afterEach(fn () => SecurityHelper::restoreUserEvents());

function companyBrasilApiCnpj(array $overrides = []): array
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
        'cnae_fiscal'                  => 6201501,
        'cnae_fiscal_descricao'        => 'Desenvolvimento de programas de computador sob encomenda',
        'data_inicio_atividade'        => '2015-03-10',
        'opcao_pelo_simples'           => false,
        'opcao_pelo_mei'               => false,
        'regime_tributario'            => [
            ['ano' => 2023, 'forma_de_tributacao' => 'LUCRO REAL'],
            ['ano' => 2024, 'forma_de_tributacao' => 'LUCRO PRESUMIDO'],
        ],
    ], $overrides);
}

function brazilCountry(): Country
{
    return Country::query()->where('code', 'BR')->firstOrFail();
}

it('fills a new company from its CNPJ', function () {
    Http::fake(['brasilapi.com.br/*' => Http::response(companyBrasilApiCnpj())]);

    $brazil = brazilCountry();
    $saoPaulo = State::query()->where('country_id', $brazil->id)->where('code', 'SP')->firstOrFail();

    Livewire::test(CreateCompany::class)
        ->assertSchemaStateSet(['country_id' => $brazil->id])
        ->fillForm(['phone' => '(11) 1111-1111'])
        ->fillForm(['tax_id' => '11.222.333/0001-81'])
        ->assertSchemaStateSet([
            'name'         => 'EMPRESA EXEMPLO LTDA',
            'trade_name'   => 'EXEMPLO',
            'cnae'         => '6201-5/01',
            'tax_regime'   => TaxRegime::LUCRO_PRESUMIDO,
            'founded_date' => '2015-03-10',
            'street1'      => 'RUA DAS FLORES, 100',
            'street2'      => 'SALA 2',
            'neighborhood' => 'CENTRO',
            'city'         => 'SAO PAULO',
            'zip'          => '01001-000',
            'phone'        => '(11) 1111-1111',
            'mobile'       => '(11) 98765-4321',
            'email'        => 'contato@exemplo.com.br',
            'state_id'     => $saoPaulo->id,
        ]);

    Notification::assertNotified(__('partners::brazil/document.lookup.cnpj-filled-title'));
});

it('shows the CNPJ filled alert once when the lookup button follows the automatic lookup', function () {
    Http::fake(['brasilapi.com.br/*' => Http::response(companyBrasilApiCnpj())]);

    Livewire::test(CreateCompany::class)
        ->fillForm(['tax_id' => '11.222.333/0001-81'])
        ->callAction(TestAction::make('lookupCnpj')->schemaComponent('tax_id'))
        ->assertSchemaStateSet(['name' => 'EMPRESA EXEMPLO LTDA']);

    expect(FilamentHelper::visibleNotificationCount(__('partners::brazil/document.lookup.cnpj-filled-title')))->toBe(1);
});

it('starts a new company with the Brazilian real as its currency', function () {
    $real = Currency::query()->where('name', 'BRL')->firstOrFail();

    Livewire::test(CreateCompany::class)
        ->assertSchemaStateSet([
            'country_id'  => brazilCountry()->id,
            'currency_id' => $real->id,
        ]);
});

it('puts a CNPJ mobile number in the mobile field and a landline in the phone field', function () {
    Http::fake(['brasilapi.com.br/*' => Http::response(companyBrasilApiCnpj([
        'ddd_telefone_1' => '11987654321',
        'ddd_telefone_2' => '1123456789',
    ]))]);

    Livewire::test(CreateCompany::class)
        ->fillForm(['tax_id' => '11.222.333/0001-81'])
        ->assertSchemaStateSet([
            'phone'  => '(11) 2345-6789',
            'mobile' => '(11) 98765-4321',
        ]);
});

it('leaves the phone field empty when the CNPJ has only a mobile number', function () {
    Http::fake(['brasilapi.com.br/*' => Http::response(companyBrasilApiCnpj([
        'ddd_telefone_1' => '11987654321',
        'ddd_telefone_2' => '',
    ]))]);

    Livewire::test(CreateCompany::class)
        ->fillForm(['tax_id' => '11.222.333/0001-81'])
        ->assertSchemaStateSet([
            'phone'  => null,
            'mobile' => '(11) 98765-4321',
        ]);
});

it('saves the Brazilian company data and copies the neighborhood to its partner', function () {
    Http::fake();

    $currency = Currency::query()->where('active', true)->firstOrFail();

    Livewire::test(CreateCompany::class)
        ->fillForm([
            'tax_id'                 => '11222333000181',
            'name'                   => 'Empresa Brasileira '.uniqid(),
            'trade_name'             => 'Brasileira',
            'state_registration'     => 'isento',
            'municipal_registration' => '1234567',
            'tax_regime'             => TaxRegime::SIMPLES_NACIONAL->value,
            'cnae'                   => '6201-5/01',
            'neighborhood'           => 'Centro',
            'currency_id'            => $currency->id,
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $company = Company::query()->where('tax_id', '11.222.333/0001-81')->firstOrFail();

    expect($company)
        ->trade_name->toBe('Brasileira')
        ->state_registration->toBe('ISENTO')
        ->municipal_registration->toBe('1234567')
        ->tax_regime->toBe(TaxRegime::SIMPLES_NACIONAL)
        ->cnae->toBe('6201-5/01')
        ->and(Partner::withoutGlobalScopes()->find($company->partner_id))
        ->neighborhood->toBe('Centro')
        ->tax_id->toBe('11.222.333/0001-81');
});

it('rejects an invalid CNPJ for a Brazilian company', function () {
    Livewire::test(CreateCompany::class)
        ->fillForm(['name' => 'Empresa Invalida', 'tax_id' => '11.222.333/0001-82'])
        ->call('create')
        ->assertHasFormErrors(['tax_id']);
});

it('keeps a free-form tax ID and skips lookups for a foreign company', function () {
    Http::fake();

    $country = Country::query()->where('code', 'US')->firstOrFail();

    Livewire::test(CreateCompany::class)
        ->fillForm(['country_id' => $country->id])
        ->fillForm(['name' => 'Foreign Company '.uniqid(), 'tax_id' => 'US-12-3456789', 'zip' => '10001000'])
        ->call('create')
        ->assertHasNoFormErrors(['tax_id']);

    Http::assertNothingSent();
});

it('fills the address from the CEP without replacing typed fields', function () {
    Http::fake(['brasilapi.com.br/*' => Http::response([
        'cep'          => '01001000',
        'state'        => 'SP',
        'city'         => 'São Paulo',
        'neighborhood' => 'Sé',
        'street'       => 'Praça da Sé',
    ])]);

    Livewire::test(CreateCompany::class)
        ->fillForm(['city' => 'Minha cidade'])
        ->fillForm(['zip' => '01001000'])
        ->assertSchemaStateSet([
            'zip'          => '01001-000',
            'street1'      => 'Praça da Sé',
            'neighborhood' => 'Sé',
            'city'         => 'Minha cidade',
        ]);
});

it('fills a new branch from its CNPJ', function () {
    Http::fake(['brasilapi.com.br/*' => Http::response(companyBrasilApiCnpj([
        'cnpj'           => '11222333000262',
        'opcao_pelo_mei' => true,
    ]))]);

    $company = Company::query()->whereNull('parent_id')->firstOrFail();

    Livewire::test(BranchesRelationManager::class, ['ownerRecord' => $company, 'pageClass' => EditCompany::class])
        ->mountAction(TestAction::make('create')->table())
        ->fillForm(['country_id' => brazilCountry()->id])
        ->fillForm(['tax_id' => '11.222.333/0002-62'])
        ->assertSchemaStateSet([
            'name'         => 'EMPRESA EXEMPLO LTDA',
            'trade_name'   => 'EXEMPLO',
            'tax_regime'   => TaxRegime::MEI,
            'neighborhood' => 'CENTRO',
        ]);
});

it('derives the tax regime from Receita Federal data', function (?bool $isMei, ?bool $isSimples, ?string $taxation, ?TaxRegime $expected) {
    expect(TaxRegime::fromRegistry($isMei, $isSimples, $taxation))->toBe($expected);
})->with([
    'MEI'              => [true, true, null, TaxRegime::MEI],
    'Simples Nacional' => [false, true, 'LUCRO PRESUMIDO', TaxRegime::SIMPLES_NACIONAL],
    'Lucro Real'       => [false, false, 'LUCRO REAL', TaxRegime::LUCRO_REAL],
    'Lucro Presumido'  => [null, null, 'LUCRO PRESUMIDO', TaxRegime::LUCRO_PRESUMIDO],
    'Unknown'          => [false, false, 'LUCRO ARBITRADO', null],
]);

it('has every Brazilian company label translated', function (string $locale) {
    app()->setLocale($locale);

    foreach (['cnpj', 'trade-name', 'state-registration', 'municipal-registration', 'tax-regime', 'cnae', 'neighborhood', 'cnpj-filled-body'] as $key) {
        expect(__("support::brazil/company.{$key}"))->not->toStartWith('support::');
    }

    foreach (TaxRegime::cases() as $regime) {
        expect($regime->getLabel())->not->toStartWith('support::');
    }
})->with(['pt_BR', 'en', 'es', 'fr', 'ar']);
