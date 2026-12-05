<?php

declare(strict_types=1);

namespace Dopic\PassportSpecs;

use RuntimeException;

/**
 * Official passport, visa, and ID photo specifications for 121 countries.
 *
 * Data maintained by Dopic.app (https://dopic.app/).
 */
final class PassportSpecs
{
    /** @var array<string, mixed>|null */
    private static ?array $cache = null;

    /**
     * Load the full dataset from specs.json.
     *
     * @return array<string, mixed>
     */
    public static function all(): array
    {
        if (self::$cache !== null) {
            return self::$cache;
        }

        $path = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'specs.json';
        if (!is_file($path)) {
            throw new RuntimeException('Unable to locate specs.json dataset.');
        }

        $raw = file_get_contents($path);
        if ($raw === false) {
            throw new RuntimeException('Unable to read specs.json dataset.');
        }

        $decoded = json_decode($raw, true);
        if (!is_array($decoded)) {
            throw new RuntimeException('Invalid JSON in specs.json dataset.');
        }

        self::$cache = $decoded;
        return self::$cache;
    }

    /**
     * Return the list of all 121 country entries.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function countries(): array
    {
        $data = self::all();
        return isset($data['countries']) && is_array($data['countries'])
            ? $data['countries']
            : [];
    }

    /**
     * Look up a country entry by ISO-2 code (e.g. "US", "FR", "BR").
     *
     * @return array<string, mixed>|null
     */
    public static function getCountry(string $countryCode): ?array
    {
        $needle = strtoupper(trim($countryCode));
        foreach (self::countries() as $country) {
            if (isset($country['country_code']) && strtoupper((string) $country['country_code']) === $needle) {
                return $country;
            }
        }
        return null;
    }

    /**
     * Return the primary official passport photo specification for a country.
     *
     * @return array<string, mixed>|null
     */
    public static function getPrimarySpec(string $countryCode): ?array
    {
        $country = self::getCountry($countryCode);
        if ($country === null || !isset($country['primary_spec']) || !is_array($country['primary_spec'])) {
            return null;
        }
        return $country['primary_spec'];
    }

    /**
     * Search countries by ISO code, country name, or primary specification name.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function search(string $query): array
    {
        $q = strtolower(trim($query));
        if ($q === '') {
            return self::countries();
        }

        $results = [];
        foreach (self::countries() as $country) {
            $code = strtolower((string) ($country['country_code'] ?? ''));
            $name = strtolower((string) ($country['country_name'] ?? ''));
            $specName = strtolower((string) ($country['primary_spec']['name'] ?? ''));

            if (strpos($code, $q) !== false || strpos($name, $q) !== false || strpos($specName, $q) !== false) {
                $results[] = $country;
            }
        }
        return $results;
    }
}
