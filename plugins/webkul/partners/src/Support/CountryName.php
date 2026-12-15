<?php

namespace Webkul\Partner\Support;

use Locale;
use Webkul\Support\Models\Country;

/**
 * Country names in the user's language (e.g. "Brasil" instead of the
 * seeded English "Brazil"), using the ICU data from the intl extension.
 */
class CountryName
{
    public static function for(?Country $country): ?string
    {
        if (! $country) {
            return null;
        }

        if (blank($country->code) || ! class_exists(Locale::class)) {
            return $country->name;
        }

        $name = Locale::getDisplayRegion('-'.$country->code, app()->getLocale());

        return filled($name) && $name !== $country->code ? $name : $country->name;
    }

    /**
     * @return array<int, string>
     */
    public static function options(): array
    {
        return Country::query()
            ->get(['id', 'code', 'name'])
            ->mapWithKeys(fn (Country $country): array => [$country->id => static::for($country)])
            ->sort(fn (string $a, string $b): int => strcoll($a, $b) ?: strcmp($a, $b))
            ->all();
    }
}
