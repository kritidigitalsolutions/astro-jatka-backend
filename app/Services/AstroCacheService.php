<?php

namespace App\Services;

use App\Models\MstControl;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

/**
 * Persistent disk-backed cache for external astrology API responses.
 *
 * Stored under storage/app/astro_cache so it survives `php artisan cache:clear`
 * calls triggered by web controllers and works across stateless mobile API calls.
 */
class AstroCacheService
{
    /**
     * Read an existing cached payload without triggering a remote fetch.
     */
    public static function getIfValid(
        string $bucket,
        string $rawKey,
        ?int $ttlSeconds = null,
        ?callable $validator = null
    ): mixed {
        $path = self::cachePath($bucket, $rawKey);
        if (!is_file($path)) {
            return null;
        }

        if ($ttlSeconds !== null && (filemtime($path) + $ttlSeconds < time())) {
            return null;
        }

        $decoded = json_decode((string) file_get_contents($path), true);
        if (json_last_error() !== JSON_ERROR_NONE || !self::passesValidation($decoded, $validator)) {
            return null;
        }

        return $decoded;
    }

    /**
     * Retrieve a valid cached payload or execute $fetcher and store the result.
     */
    public static function remember(
        string $bucket,
        string $rawKey,
        callable $fetcher,
        ?int $ttlSeconds = null,
        ?callable $validator = null
    ): mixed {
        $path = self::cachePath($bucket, $rawKey);

        if (is_file($path)) {
            $expired = $ttlSeconds !== null && (filemtime($path) + $ttlSeconds < time());
            if (!$expired) {
                $decoded = json_decode((string) file_get_contents($path), true);
                if (json_last_error() === JSON_ERROR_NONE && self::passesValidation($decoded, $validator)) {
                    return $decoded;
                }
            }
        }

        $fresh = $fetcher();

        if (self::passesValidation($fresh, $validator)) {
            File::ensureDirectoryExists(dirname($path));
            file_put_contents($path, json_encode($fresh, JSON_UNESCAPED_UNICODE), LOCK_EX);
        }

        return $fresh;
    }

    /**
     * Normalized signature of birth parameters so identical charts share one cache entry.
     */
    public static function kundaliSignature($kundali): string
    {
        if (!$kundali) {
            return 'empty';
        }

        $dob = !empty($kundali->birthDate) ? Carbon::parse($kundali->birthDate)->format('Y-m-d') : '';
        $tob = !empty($kundali->birthTime) ? Carbon::parse($kundali->birthTime)->format('H:i') : '';
        $lat = round((float) ($kundali->latitude ?? 0), 4);
        $lon = round((float) ($kundali->longitude ?? 0), 4);
        $tz = (string) ($kundali->timezone ?? '5.5');

        return "{$dob}|{$tob}|{$lat}|{$lon}|{$tz}";
    }

    /**
     * Validate standard VedicAstroAPI / Navamsha single-endpoint payloads.
     */
    public static function isHealthyResponse(mixed $data): bool
    {
        if (empty($data)) {
            return false;
        }

        if (is_string($data)) {
            return stripos($data, 'out of api calls') === false
                && stripos($data, 'Error fetching') === false
                && str_contains($data, '<svg');
        }

        if (!is_array($data)) {
            return false;
        }

        if (isset($data['status']) && (int) $data['status'] !== 200) {
            return false;
        }

        $copy = $data;
        unset($copy['recordList']);
        $encoded = json_encode($copy);
        if (is_string($encoded) && stripos($encoded, 'out of api calls') !== false) {
            return false;
        }

        return true;
    }

    /**
     * Validate composite Kundali report payloads (checks status, planet, and D1 chart).
     */
    public static function isHealthyKundaliReport(mixed $data): bool
    {
        if (!is_array($data) || (int) ($data['status'] ?? 0) !== 200) {
            return false;
        }

        if ((int) ($data['planet']['status'] ?? 0) !== 200) {
            return false;
        }

        if (empty($data['planetReport']['Sun']['response'])) {
            return false;
        }

        if (array_sum($data['ashtakvarga']['response']['ashtakvarga_total'] ?? []) <= 0) {
            return false;
        }

        $type = (int) (MstControl::query()->value('astro_api_call_type') ?? 3);
        if ($type !== 4 && AstrologyApiService::isActive()) {
            if (empty($data['planet']['response']['avakhada']) || empty($data['kpPlanets']['response'])) {
                return false;
            }
            $sunFirst = $data['planetReport']['Sun']['response'][0] ?? [];
            if ((int) ($sunFirst['planet_location'] ?? 0) < 1 || !isset($sunFirst['planet_strength'])) {
                return false;
            }
            $firstHousePred = (string) ($data['personal']['response'][0]['personalised_prediction'] ?? '');
            if (
                $firstHousePred === ''
                || !str_contains($firstHousePred, 'House 1 (')
                || str_starts_with($firstHousePred, 'Planets in House 1:')
                || str_starts_with($firstHousePred, 'House 1 has no')
            ) {
                return false;
            }
        }

        $charts = $data['charts'] ?? [];
        $d1 = $charts['D1'] ?? '';
        if (!is_string($d1) || !str_contains($d1, '<svg')) {
            return false;
        }

        foreach (['D9', 'chalit', 'sun', 'moon', 'kp_chalit'] as $requiredDiv) {
            if (array_key_exists($requiredDiv, $charts)) {
                $svg = $charts[$requiredDiv];
                if (!is_string($svg) || !str_contains($svg, '<svg')) {
                    return false;
                }
            }
        }

        return self::isHealthyResponse($data);
    }

    /**
     * Validate a cached single-planet report payload so transient fallback stubs aren't persisted.
     */
    public static function isHealthyPlanetReport(mixed $data): bool
    {
        if (!self::isHealthyResponse($data)) {
            return false;
        }
        $first = $data['response'][0] ?? null;
        if (!is_array($first) || empty($first['general_prediction'])) {
            return false;
        }
        if (AstrologyApiService::isActive() && (!is_int($first['planet_location'] ?? null) || !isset($first['planet_strength']))) {
            return false;
        }
        $planet = strtolower((string) ($first['planet_considered'] ?? ''));
        $isNode = in_array($planet, ['rahu', 'ketu'], true);
        if (!$isNode && strlen((string) $first['general_prediction']) < 120 && !str_contains((string) $first['general_prediction'], ' ')) {
            return false;
        }
        if (!$isNode && preg_match('/^(Sun|Moon|Mercury|Venus|Mars|Jupiter|Saturn) is placed in /i', (string) $first['general_prediction'])) {
            return false;
        }

        return true;
    }

    private static function passesValidation(mixed $data, ?callable $validator): bool
    {
        if ($validator !== null) {
            return (bool) $validator($data);
        }

        return self::isHealthyResponse($data);
    }

    private static function cachePath(string $bucket, string $rawKey): string
    {
        $safeBucket = preg_replace('/[^a-zA-Z0-9_-]/', '_', $bucket);
        $hash = sha1(self::providerContext($safeBucket) . '|' . $rawKey);

        return storage_path("app/astro_cache/{$safeBucket}/{$hash}.json");
    }

    private static function providerContext(string $bucket): string
    {
        $type = (int) (MstControl::query()->value('astro_api_call_type') ?? 3);
        $isKundaliBucket = str_starts_with($bucket, 'kundali');

        if ($type !== 4 && $isKundaliBucket && AstrologyApiService::isActive()) {
            $keyPrefix = substr((string) DB::table('systemflag')->where('name', 'AstrologyApiKey')->value('value'), 0, 8);
            return "astrologyapi:{$keyPrefix}";
        }

        $keyName = $type === 4 ? 'navamshaApiKey' : 'vedicAstroAPI';
        $keyPrefix = substr((string) DB::table('systemflag')->where('name', $keyName)->value('value'), 0, 8);

        return "{$type}:{$keyPrefix}";
    }
}
