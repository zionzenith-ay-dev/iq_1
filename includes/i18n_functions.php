<?php
/**
 * IQSkool — translations and formatting. No user-facing text in code: use t('area.key').
 * Files: lang/<locale>/<area>.php return nested arrays. Missing keys fall back to English.
 * Spec: docs/localisation.md
 */
declare(strict_types=1);

function current_locale(): string
{
    return (string) config('app.locale', 'en');
}

/** Raw translation value (string or array) for a dotted key, or null. */
function trans_raw(string $key, ?string $locale = null): mixed
{
    static $loaded = [];
    $locale ??= current_locale();
    [$area, $path] = array_pad(explode('.', $key, 2), 2, null);
    foreach (array_unique([$locale, 'en']) as $loc) {
        $cacheKey = "$loc/$area";
        if (!array_key_exists($cacheKey, $loaded)) {
            $file = IQS_ROOT . "/lang/$loc/$area.php";
            $loaded[$cacheKey] = is_file($file) ? (array) (require $file) : [];
        }
        $value = $loaded[$cacheKey];
        foreach ($path === null ? [] : explode('.', $path) as $part) {
            $value = is_array($value) && array_key_exists($part, $value) ? $value[$part] : null;
        }
        if ($value !== null) {
            return $value;
        }
    }
    return null;
}

/** Translated string with {placeholders} replaced. Returns the key when missing (and logs it). */
function t(string $key, array $vars = []): string
{
    $value = trans_raw($key);
    if (!is_string($value)) {
        app_log('warning', 'missing_translation', ['key' => $key]);
        return $key;
    }
    foreach ($vars as $k => $v) {
        $value = str_replace('{' . $k . '}', (string) $v, $value);
    }
    return $value;
}

/** Translated list/array (e.g. feature bullets). Returns [] when missing. */
function t_list(string $key): array
{
    $value = trans_raw($key);
    return is_array($value) ? $value : [];
}

/** ₦4,500 style formatting from minor units. */
function format_money(int $amountMinor, string $currency = 'NGN'): string
{
    $symbols = ['NGN' => '₦', 'GHS' => 'GH₵', 'KES' => 'KSh ', 'GBP' => '£', 'USD' => '$', 'EUR' => '€'];
    $major = $amountMinor / 100;
    $decimals = ($amountMinor % 100 === 0) ? 0 : 2;
    return ($symbols[$currency] ?? $currency . ' ') . number_format($major, $decimals);
}

function format_date(string $utc, string $format = 'j M Y'): string
{
    $dt = new DateTimeImmutable($utc, new DateTimeZone('UTC'));
    return $dt->setTimezone(new DateTimeZone((string) config('app.timezone'))) ->format($format);
}
