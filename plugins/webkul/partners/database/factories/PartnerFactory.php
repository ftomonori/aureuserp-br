<?php

namespace Webkul\Partner\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Webkul\Partner\Enums\AccountType;
use Webkul\Partner\Models\Industry;
use Webkul\Partner\Models\Partner;
use Webkul\Partner\Models\Title;
use Webkul\Partner\Support\BrazilianDocument;
use Webkul\Security\Models\User;
use Webkul\Support\Database\Factories\Concerns\HasCompanyDefault;

/**
 * @extends Factory<Partner>
 */
class PartnerFactory extends Factory
{
    use HasCompanyDefault;

    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = Partner::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'account_type'     => AccountType::INDIVIDUAL,
            'name'             => fake()->name(),
            'email'            => fake()->unique()->safeEmail(),
            'job_title'        => fake()->jobTitle(),
            'website'          => fake()->url(),
            'tax_id'           => fn (array $attributes) => BrazilianDocument::isCompany($attributes['account_type'] ?? null)
                ? static::fakeCnpj()
                : static::fakeCpf(),
            'phone'            => fake()->phoneNumber(),
            'mobile'           => fake()->phoneNumber(),
            'color'            => fake()->hexColor(),
            'company_registry' => fake()->numerify('CR-########'),
            'reference'        => fake()->unique()->word(),
            'creator_id'       => User::query()->value('id') ?? User::factory(),
            'user_id'          => User::query()->value('id') ?? User::factory(),
            'title_id'         => Title::factory(),
            'industry_id'      => Industry::factory(),
        ];
    }

    /**
     * A random CPF with valid check digits.
     */
    public static function fakeCpf(): string
    {
        $digits = array_map(fn () => random_int(0, 9), range(1, 9));

        foreach ([9, 10] as $length) {
            $sum = 0;

            for ($i = 0; $i < $length; $i++) {
                $sum += $digits[$i] * (($length + 1) - $i);
            }

            $digits[] = ((10 * $sum) % 11) % 10;
        }

        return BrazilianDocument::formatCpf(implode('', $digits));
    }

    /**
     * A random numeric CNPJ with valid check digits.
     */
    public static function fakeCnpj(): string
    {
        $digits = array_map(fn () => random_int(0, 9), range(1, 12));

        foreach ([12, 13] as $length) {
            $sum = 0;
            $weight = $length - 7;

            for ($i = 0; $i < $length; $i++) {
                $sum += $digits[$i] * $weight;
                $weight = $weight === 2 ? 9 : $weight - 1;
            }

            $remainder = $sum % 11;
            $digits[] = $remainder < 2 ? 0 : 11 - $remainder;
        }

        return BrazilianDocument::formatCnpj(implode('', $digits));
    }
}
