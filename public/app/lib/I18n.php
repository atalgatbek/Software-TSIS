<?php
declare(strict_types=1);

/**
 * Server-side translations (design decision D1).
 *
 * Texts live in app/lang/{kk,ru,en}.php as nested arrays and are read with
 * dot keys, for example t('nav.home'). English is the fallback language.
 */
final class I18n
{
    public const SUPPORTED = ['kk', 'ru', 'en'];
    public const DEFAULT = 'en';
    public const COOKIE = 'lang';

    /** @var array<string, mixed> */
    private array $strings;
    /** @var array<string, mixed> */
    private array $fallback;

    public function __construct(private string $lang, string $langDir)
    {
        if (!self::isSupported($lang)) {
            $this->lang = self::DEFAULT;
        }
        $this->fallback = require $langDir . '/' . self::DEFAULT . '.php';
        $this->strings = $this->lang === self::DEFAULT
            ? $this->fallback
            : require $langDir . '/' . $this->lang . '.php';
    }

    public static function isSupported(?string $lang): bool
    {
        return is_string($lang) && in_array($lang, self::SUPPORTED, true);
    }

    /**
     * Resolution order: ?lang= query parameter, then cookie, then the
     * browser Accept-Language header, then the default (English).
     */
    public static function resolve(?string $query, ?string $cookie, ?string $acceptLanguage): string
    {
        if (self::isSupported($query)) {
            return $query;
        }
        if (self::isSupported($cookie)) {
            return $cookie;
        }
        if (is_string($acceptLanguage) && $acceptLanguage !== '') {
            $best = null;
            $bestQ = 0.0;
            foreach (explode(',', $acceptLanguage) as $part) {
                $pieces = explode(';', trim($part));
                $code = strtolower(substr(trim($pieces[0]), 0, 2));
                $q = 1.0;
                if (isset($pieces[1]) && str_starts_with(trim($pieces[1]), 'q=')) {
                    $q = (float) substr(trim($pieces[1]), 2);
                }
                if (self::isSupported($code) && $q > $bestQ) {
                    $best = $code;
                    $bestQ = $q;
                }
            }
            if ($best !== null) {
                return $best;
            }
        }
        return self::DEFAULT;
    }

    public function lang(): string
    {
        return $this->lang;
    }

    /** Value for a dot key (string or array). Falls back to English, then to the key. */
    public function get(string $key): mixed
    {
        $value = self::lookup($this->strings, $key);
        if ($value === null) {
            $value = self::lookup($this->fallback, $key);
        }
        return $value ?? $key;
    }

    /** Translated plain-text string with {placeholder} replacement. */
    public function t(string $key, array $params = []): string
    {
        $value = $this->get($key);
        if (!is_string($value)) {
            return $key;
        }
        foreach ($params as $name => $param) {
            $value = str_replace('{' . $name . '}', (string) $param, $value);
        }
        return $value;
    }

    /** Translated list (array) or an empty array. */
    public function list(string $key): array
    {
        $value = $this->get($key);
        return is_array($value) ? $value : [];
    }

    /** Root-relative URL to a page in the given language (current one by default). */
    public function url(string $path, ?string $lang = null): string
    {
        $lang = self::isSupported($lang) ? $lang : $this->lang;
        $separator = str_contains($path, '?') ? '&' : '?';
        return $path . $separator . 'lang=' . $lang;
    }

    /** @param array<string, mixed> $data */
    private static function lookup(array $data, string $key): mixed
    {
        foreach (explode('.', $key) as $segment) {
            if (!is_array($data) || !array_key_exists($segment, $data)) {
                return null;
            }
            $data = $data[$segment];
        }
        return $data;
    }

    /**
     * Flatten a language array to "a.b.c" => value pairs. Used by the tests
     * that check that all three language files have the same keys.
     *
     * @return array<string, mixed>
     */
    public static function flatten(array $data, string $prefix = ''): array
    {
        $out = [];
        foreach ($data as $key => $value) {
            $full = $prefix === '' ? (string) $key : $prefix . '.' . $key;
            if (is_array($value)) {
                $out += self::flatten($value, $full);
            } else {
                $out[$full] = $value;
            }
        }
        return $out;
    }
}
