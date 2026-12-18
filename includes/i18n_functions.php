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

/** Count-aware t(): uses "<key>_one" when $n is 1 and that key exists, otherwise <key>; {n} is filled in. */
function t_count(string $key, int $n, array $vars = []): string
{
    return t($n === 1 && is_string(trans_raw($key . '_one')) ? $key . '_one' : $key, ['n' => $n] + $vars);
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
    $symbols = ['NGN' => '₦', 'GHS' => 'GH₵', 'KES' => 'KSh ', 'GBP' => '£', 'USD' => '$', 'EUR' => '€', 'CAD' => 'C$', 'EGP' => 'E£'];
    $major = $amountMinor / 100;
    $decimals = ($amountMinor % 100 === 0) ? 0 : 2;
    return ($symbols[$currency] ?? $currency . ' ') . number_format($major, $decimals);
}

function format_date(string $utc, string $format = 'j M Y'): string
{
    $dt = new DateTimeImmutable($utc, new DateTimeZone('UTC'));
    return $dt->setTimezone(new DateTimeZone((string) config('app.timezone'))) ->format($format);
}

/**
 * A naira amount that follows the visitor's currency menu (public/assets/js/currency.js). Without JavaScript, or with
 * naira chosen, it reads as naira. $keepNaira: the naira stays and "(≈ $12)" is added after it — for checkout,
 * receipts-to-be and anything that states what will actually be charged. PL-064 · PL-066
 */
function money_html(int $minor, bool $keepNaira = false): string
{
    return '<span data-money="' . $minor . '"' . ($keepNaira ? ' data-money-keep' : '') . '>' . e(format_money($minor)) . '</span>';
}

/**
 * t() for a sentence that contains amounts: the sentence is escaped and each amount in $money (kobo) becomes a
 * money_html() span, so it follows the currency menu. Example: t_money('billing.from', ['amount' => 1350000]).
 */
function t_money(string $key, array $money, array $vars = [], bool $keepNaira = false): string
{
    $tokens = [];
    foreach ($money as $name => $minor) {
        $tokens["\u{E000}{$name}\u{E000}"] = money_html((int) $minor, $keepNaira);
        $vars[$name] = "\u{E000}{$name}\u{E000}";
    }
    return strtr(e(t($key, $vars)), $tokens);
}

/**
 * Escapes copy that states prices in naira ("Pro (₦4,500) …") and wraps each amount in a money_html() span, so
 * fixed sentences in lang files follow the currency menu too. Only "₦" followed by digits is touched.
 */
function money_text(string $text, bool $keepNaira = false): string
{
    return (string) preg_replace_callback('/₦(\d{1,3}(?:,\d{3})*|\d+)(?:\.(\d{2}))?/u',
        fn ($m) => money_html((int) str_replace(',', '', $m[1]) * 100 + (int) ($m[2] ?? 0), $keepNaira), e($text));
}

/** Currencies for the currency menu: code => [label, naira per unit, locale] (config/currency.php). */
function display_currencies(): array
{
    return (array) config('currency.currencies', []);
}

/** The menu's rates as JSON for a data attribute: {"USD": [1397, "en-US"], …}. */
function currency_rates_json(): string
{
    return (string) json_encode(array_map(fn ($c) => [(float) $c[1], (string) $c[2]], display_currencies()));
}
