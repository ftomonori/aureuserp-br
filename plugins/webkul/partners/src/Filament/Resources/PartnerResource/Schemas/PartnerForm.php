<?php

namespace Webkul\Partner\Filament\Resources\PartnerResource\Schemas;

use Filament\Actions\Action;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Fieldset;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\RawJs;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Webkul\Partner\Enums\AccountType;
use Webkul\Partner\Filament\Resources\PartnerResource;
use Webkul\Partner\Filament\Resources\PartnerResource\Support\PartnerSchemaRegistry as Registry;
use Webkul\Partner\Models\Partner;
use Webkul\Partner\Rules\BrazilianTaxId;
use Webkul\Partner\Support\BrazilianDocument;
use Webkul\Partner\Support\BrazilianRegistryLookup;
use Webkul\Partner\Support\CountryName;

class PartnerForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components(array_merge(
                [static::generalSection()],
                Registry::renderForm('general.after'),
                [static::tabs()],
            ))
            ->columns(2);
    }

    public static function generalSection(): Section
    {
        return Section::make(__('partners::filament/resources/partner.form.sections.general.title'))
            ->schema([
                Group::make()
                    ->schema([
                        Group::make()
                            ->schema([
                                Radio::make('account_type')
                                    ->hiddenLabel()
                                    ->inline()
                                    ->columnSpan(2)
                                    ->options(AccountType::class)
                                    ->default(AccountType::INDIVIDUAL->value)
                                    ->options(function () {
                                        $options = AccountType::options();

                                        unset($options[AccountType::ADDRESS->value]);

                                        return $options;
                                    })
                                    ->live(),
                                TextInput::make('name')
                                    ->hiddenLabel()
                                    ->required()
                                    ->maxLength(255)
                                    ->columnSpan(2)
                                    ->placeholder(fn (Get $get): string => $get('account_type') === AccountType::INDIVIDUAL ? 'John Doe' : 'ACME Corp')
                                    ->extraInputAttributes(['style' => 'font-size: 1.25rem;height: 2.5rem;']),
                                Select::make('parent_id')
                                    ->label(__('partners::filament/resources/partner.form.sections.general.fields.company'))
                                    ->relationship(
                                        name: 'parent',
                                        titleAttribute: 'name',
                                        modifyQueryUsing: fn ($query) => $query->where(function ($q) {
                                            $q->where('account_type', 'company')
                                                ->orWhere('sub_type', 'company');
                                        })
                                    )
                                    ->visible(fn (Get $get): bool => $get('account_type') === AccountType::INDIVIDUAL)
                                    ->searchable()
                                    ->preload()
                                    ->columnSpan(2)
                                    ->createOptionForm(fn (Schema $schema): Schema => PartnerResource::form($schema))
                                    ->editOptionForm(fn (Schema $schema): Schema => PartnerResource::form($schema))
                                    ->createOptionAction(function (Action $action) {
                                        $action
                                            ->fillForm(function (array $arguments): array {
                                                return [
                                                    'account_type' => AccountType::COMPANY->value,
                                                ];
                                            })
                                            ->mutateDataUsing(function (array $data) {
                                                $data['account_type'] = AccountType::COMPANY->value;

                                                return $data;
                                            });
                                    })
                                    ->afterStateHydrated(function (Select $component, $state) {
                                        if (empty($state)) {
                                            $component->state(null);

                                            return;
                                        }

                                        $parent = Partner::find($state);

                                        if (! $parent) {
                                            $component->state(null);
                                        }
                                    }),
                            ]),
                        Group::make()
                            ->schema([
                                FileUpload::make('avatar')
                                    ->image()
                                    ->acceptedFileTypes([
                                        'image/jpeg',
                                        'image/png',
                                        'image/gif',
                                        'image/bmp',
                                        'image/webp',
                                    ])
                                    ->hiddenLabel()
                                    ->automaticallyResizeImagesMode('cover')
                                    ->imageEditor()
                                    ->avatar()
                                    ->directory('partners/avatar')
                                    ->visibility('public'),
                            ]),
                    ])->columns(2),
                Group::make()
                    ->schema([
                        TextInput::make('tax_id')
                            ->label(fn (Get $get): string => static::usesBrazilianDocument($get)
                                ? BrazilianDocument::label($get('account_type'))
                                : __('partners::filament/resources/partner.form.sections.general.fields.tax-id'))
                            ->placeholder(fn (Get $get): string => static::usesBrazilianDocument($get)
                                ? (BrazilianDocument::isCompany($get('account_type')) ? '00.000.000/0000-00' : '000.000.000-00')
                                : 'e.g. 29ABCDE1234F1Z5')
                            ->mask(fn (Get $get): ?string => static::usesBrazilianDocument($get)
                                ? BrazilianDocument::mask($get('account_type'))
                                : null)
                            ->extraInputAttributes(['style' => 'text-transform: uppercase;'])
                            ->required(fn (Get $get): bool => static::usesBrazilianDocument($get))
                            ->rule(fn (Get $get, ?Model $record): BrazilianTaxId => new BrazilianTaxId(
                                $get('account_type'),
                                static::countryId($get),
                                $record instanceof Partner ? $record->getKey() : null,
                                (bool) $get('is_foreign'),
                            ))
                            ->dehydrateStateUsing(fn (?string $state, Get $get): ?string => filled($state) && static::usesBrazilianDocument($get)
                                ? BrazilianDocument::format($state, $get('account_type'))
                                : $state)
                            ->live(onBlur: true)
                            ->afterStateUpdated(function (?string $state, Get $get, Set $set): void {
                                if (static::canLookupCnpj($get) && BrazilianDocument::isValidCnpj($state)) {
                                    static::fillFromCnpj($state, $get, $set, overwrite: false);
                                }
                            })
                            ->suffixAction(
                                Action::make('lookupCnpj')
                                    ->icon('heroicon-m-magnifying-glass')
                                    ->tooltip(__('partners::brazil/document.lookup.action'))
                                    ->visible(fn (Get $get): bool => static::canLookupCnpj($get))
                                    ->action(fn (?string $state, Get $get, Set $set) => static::fillFromCnpj($state, $get, $set, overwrite: true))
                            )
                            ->maxLength(255),
                        Checkbox::make('is_foreign')
                            ->label(__('partners::brazil/document.foreign-contact'))
                            ->inline(false)
                            ->live()
                            ->afterStateHydrated(function (Checkbox $component, ?bool $state, Get $get): void {
                                if (! $state && filled($get('country_id')) && ! BrazilianDocument::appliesToCountry(static::countryId($get))) {
                                    $component->state(true);
                                }
                            })
                            ->afterStateUpdated(function (?bool $state, Get $get, Set $set): void {
                                $isBrazil = BrazilianDocument::appliesToCountry(static::countryId($get));

                                if (filled($get('country_id')) && ($state ? $isBrazil : ! $isBrazil)) {
                                    $set('country_id', null);
                                    $set('state_id', null);
                                }
                            }),
                        TextInput::make('job_title')
                            ->label(__('partners::filament/resources/partner.form.sections.general.fields.job-title'))
                            ->placeholder('e.g. CEO')
                            ->maxLength(255)
                            ->visible(fn (Get $get): bool => in_array($get('account_type'), [AccountType::INDIVIDUAL, AccountType::INDIVIDUAL->value], true)),
                        TextInput::make('phone')
                            ->label(__('partners::filament/resources/partner.form.sections.general.fields.phone'))
                            ->mask(fn (Get $get): ?RawJs => static::isBrazilian($get) ? static::phoneMask() : null)
                            ->placeholder(fn (Get $get): ?string => static::isBrazilian($get) ? '(11) 3456-7890' : null)
                            ->tel()
                            ->maxLength(255),
                        TextInput::make('mobile')
                            ->label(__('partners::filament/resources/partner.form.sections.general.fields.mobile'))
                            ->mask(fn (Get $get): ?RawJs => static::isBrazilian($get) ? static::phoneMask() : null)
                            ->placeholder(fn (Get $get): ?string => static::isBrazilian($get) ? '(11) 91234-5678' : null)
                            ->maxLength(255)
                            ->tel(),
                        TextInput::make('email')
                            ->label(__('partners::filament/resources/partner.form.sections.general.fields.email'))
                            ->email()
                            ->maxLength(255),
                        TextInput::make('website')
                            ->label(__('partners::filament/resources/partner.form.sections.general.fields.website'))
                            ->maxLength(255)
                            ->url(),
                        Select::make('title_id')
                            ->label(__('partners::filament/resources/partner.form.sections.general.fields.title'))
                            ->relationship('title', 'name')
                            ->createOptionForm([
                                TextInput::make('name')
                                    ->label(__('partners::filament/resources/partner.form.sections.general.fields.name'))
                                    ->required()
                                    ->maxLength(255)
                                    ->unique('partners_titles'),
                                TextInput::make('short_name')
                                    ->label(__('partners::filament/resources/partner.form.sections.general.fields.short-name'))
                                    ->required()
                                    ->maxLength(255)
                                    ->unique('partners_titles'),
                            ])
                            ->visible(fn (Get $get): bool => in_array($get('account_type'), [AccountType::INDIVIDUAL, AccountType::INDIVIDUAL->value], true)),
                        Select::make('tags')
                            ->label(__('partners::filament/resources/partner.form.sections.general.fields.tags'))
                            ->relationship(name: 'tags', titleAttribute: 'name')
                            ->multiple()
                            ->searchable()
                            ->preload()
                            ->createOptionForm([
                                Group::make()
                                    ->schema([
                                        TextInput::make('name')
                                            ->label(__('partners::filament/resources/partner.form.sections.general.fields.name'))
                                            ->required()
                                            ->maxLength(255)
                                            ->unique('partners_tags'),
                                        ColorPicker::make('color')
                                            ->label(__('partners::filament/resources/partner.form.sections.general.fields.color'))
                                            ->hexColor(),
                                    ])
                                    ->columns(2),
                            ]),

                        Fieldset::make(__('partners::filament/resources/partner.form.sections.general.address.title'))
                            ->schema([
                                TextInput::make('zip')
                                    ->label(fn (Get $get): string => static::isBrazilian($get)
                                        ? __('partners::brazil/document.cep')
                                        : __('partners::filament/resources/partner.form.sections.general.address.fields.zip'))
                                    ->mask(fn (Get $get): ?string => static::isBrazilian($get) ? '99999-999' : null)
                                    ->placeholder(fn (Get $get): ?string => static::isBrazilian($get) ? '00000-000' : null)
                                    ->live(onBlur: true)
                                    ->afterStateUpdated(fn (?string $state, Get $get, Set $set) => static::fillFromCep($state, $get, $set))
                                    ->maxLength(255),
                                TextInput::make('street1')
                                    ->label(__('partners::filament/resources/partner.form.sections.general.address.fields.street1'))
                                    ->placeholder(fn (Get $get): ?string => static::isBrazilian($get) ? 'Rua Exemplo, 123' : null)
                                    ->maxLength(255),
                                TextInput::make('street2')
                                    ->label(__('partners::filament/resources/partner.form.sections.general.address.fields.street2'))
                                    ->maxLength(255),
                                TextInput::make('neighborhood')
                                    ->label(__('partners::filament/resources/partner.form.sections.general.address.fields.neighborhood'))
                                    ->maxLength(255),
                                TextInput::make('city')
                                    ->label(__('partners::filament/resources/partner.form.sections.general.address.fields.city'))
                                    ->maxLength(255),
                                Select::make('country_id')
                                    ->label(__('partners::filament/resources/partner.form.sections.general.address.fields.country'))
                                    ->options(fn (): array => CountryName::options())
                                    ->searchable()
                                    ->preload()
                                    ->afterStateUpdated(function (Set $set, Get $get): void {
                                        $set('state_id', null);

                                        if (filled($get('country_id'))) {
                                            $set('is_foreign', ! BrazilianDocument::appliesToCountry(static::countryId($get)));
                                        }
                                    })
                                    ->live(),
                                Select::make('state_id')
                                    ->label(__('partners::filament/resources/partner.form.sections.general.address.fields.state'))
                                    ->relationship(
                                        name: 'state',
                                        titleAttribute: 'name',
                                        modifyQueryUsing: fn (Get $get, Builder $query) => $query->where('country_id', $get('country_id') ?: (static::isBrazilian($get) ? BrazilianRegistryLookup::brazilId() : null)),
                                    )
                                    ->createOptionForm(function (Schema $schema, Get $get, Set $set) {
                                        return $schema
                                            ->components([
                                                TextInput::make('name')
                                                    ->label(__('partners::filament/resources/partner.form.sections.general.address.fields.name'))
                                                    ->required()
                                                    ->maxLength(255),
                                                TextInput::make('code')
                                                    ->label(__('partners::filament/resources/partner.form.sections.general.address.fields.code'))
                                                    ->required()
                                                    ->unique('states')
                                                    ->maxLength(255),
                                                Select::make('country_id')
                                                    ->label(__('partners::filament/resources/partner.form.sections.general.address.fields.country'))
                                                    ->relationship('country', 'name')
                                                    ->searchable()
                                                    ->preload()
                                                    ->live()
                                                    ->default($get('country_id'))
                                                    ->afterStateUpdated(function (Get $get) use ($set) {
                                                        $set('country_id', $get('country_id'));
                                                    }),
                                            ]);
                                    })
                                    ->searchable()
                                    ->preload(),
                            ])
                            ->columnSpanFull(),
                    ])
                    ->columns(2),
            ])->columnSpanFull();
    }

    protected static function countryId(Get $get): ?int
    {
        $countryId = $get('country_id');

        return filled($countryId) ? (int) $countryId : null;
    }

    /**
     * Brazilian formats (CPF/CNPJ, phone, CEP) apply unless the contact is
     * flagged as outside Brazil or has a foreign country.
     */
    protected static function isBrazilian(Get $get): bool
    {
        return ! $get('is_foreign') && BrazilianDocument::appliesToCountry(static::countryId($get));
    }

    protected static function usesBrazilianDocument(Get $get): bool
    {
        return BrazilianDocument::applies($get('account_type'), static::countryId($get), (bool) $get('is_foreign'));
    }

    /**
     * (99) 9999-9999 for landlines, (99) 99999-9999 for mobiles.
     */
    protected static function phoneMask(): RawJs
    {
        return RawJs::make(<<<'JS'
            $input.replace(/\D/g, '').length > 10 ? '(99) 99999-9999' : '(99) 9999-99999'
        JS);
    }

    protected static function canLookupCnpj(Get $get): bool
    {
        return BrazilianRegistryLookup::enabled()
            && BrazilianDocument::isCompany($get('account_type'))
            && static::isBrazilian($get);
    }

    /**
     * Fill the form with Receita Federal data for the CNPJ. When $overwrite is
     * false (automatic lookup on blur) only empty fields are filled, so data
     * typed by the user is never replaced.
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

        $values = [
            'name'         => $data['name'],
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

        $filled = static::fillEmpty($values, $get, $set, $overwrite);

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
                ->body(__('partners::brazil/document.lookup.cnpj-filled-body'))
                ->send();
        }
    }

    /**
     * Fill the empty address fields from a Brazilian CEP.
     */
    public static function fillFromCep(?string $zip, Get $get, Set $set): void
    {
        if (! static::isBrazilian($get)) {
            return;
        }

        $digits = preg_replace('/\D/', '', (string) $zip);

        if (strlen($digits) !== 8 || ! BrazilianRegistryLookup::enabled()) {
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

        $filled = static::fillEmpty([
            'street1'      => $data['street1'],
            'neighborhood' => $data['neighborhood'],
            'city'         => $data['city'],
            'country_id'   => BrazilianRegistryLookup::brazilId(),
            'state_id'     => BrazilianRegistryLookup::stateId($data['state_code']),
        ], $get, $set, overwrite: false);

        if ($filled) {
            Notification::make()
                ->success()
                ->title(__('partners::brazil/document.lookup.cep-filled-title'))
                ->send();
        }
    }

    /**
     * @param  array<string, mixed>  $values
     */
    protected static function fillEmpty(array $values, Get $get, Set $set, bool $overwrite): bool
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

    public static function tabs(): Tabs
    {
        return Tabs::make('tabs')
            ->tabs(array_merge(
                [static::salesPurchaseTab()],
                Registry::renderForm('tabs.append'),
            ))
            ->columnSpan(2);
    }

    public static function salesPurchaseTab(): Tab
    {
        return Tab::make(__('partners::filament/resources/partner.form.tabs.sales-purchase.title'))
            ->icon('heroicon-o-currency-dollar')
            ->schema(array_merge([
                Fieldset::make('Sales')
                    ->schema(array_merge([
                        Select::make('user_id')
                            ->label(__('partners::filament/resources/partner.form.tabs.sales-purchase.fields.responsible'))
                            ->relationship('user', 'name')
                            ->searchable()
                            ->preload()
                            ->hintIcon('heroicon-m-question-mark-circle', tooltip: __('partners::filament/resources/partner.form.tabs.sales-purchase.fields.responsible-hint-text')),
                    ], Registry::renderForm('sales.fields')))
                    ->columns(1),

                Fieldset::make('Others')
                    ->schema([
                        TextInput::make('company_registry')
                            ->label(__('partners::filament/resources/partner.form.tabs.sales-purchase.fields.company-id'))
                            ->maxLength(255)
                            ->hintIcon('heroicon-m-question-mark-circle', tooltip: __('partners::filament/resources/partner.form.tabs.sales-purchase.fields.company-id-hint-text')),
                        TextInput::make('reference')
                            ->label(__('partners::filament/resources/partner.form.tabs.sales-purchase.fields.reference'))
                            ->maxLength(255),
                        Select::make('industry_id')
                            ->label(__('partners::filament/resources/partner.form.tabs.sales-purchase.fields.industry'))
                            ->relationship('industry', 'name'),
                    ])
                    ->columns(2),
            ], Registry::renderForm('salesPurchase.append')))
            ->columns(2);
    }
}
