<?php

namespace Etdv\Wcms\Twill\Components\Support;

final class IframePolicy
{
    public const STYLE = 'max-width: 100%; border: 0; display: inline-block;';

    public static function source(string $value): ?string
    {
        if (! preg_match('~\A(https?)://(\[[0-9a-f:.]+\]|[^:/?#@\[\]]+)(?::([0-9]+))?([/?#].*)?\z~i', $value, $parts, PREG_UNMATCHED_AS_NULL)
            || preg_match('/[\x00-\x20\x7f]/', $value)
            || strcspn($value, '\\<>"`') !== strlen($value)) {
            return null;
        }

        $scheme = strtolower($parts[1]);
        $host = strtolower($parts[2]);
        if (preg_match('/[^\x00-\x7f]/', $host)) {
            $host = function_exists('idn_to_ascii')
                ? idn_to_ascii($host, IDNA_USE_STD3_RULES | IDNA_NONTRANSITIONAL_TO_ASCII, INTL_IDNA_VARIANT_UTS46)
                : false;
            if ($host === false) {
                return null;
            }
        }

        $defaultPort = $scheme === 'https' ? 443 : 80;
        $port = $parts[3] === null ? $defaultPort : (int) $parts[3];
        $authority = $port === $defaultPort ? $host : $host.':'.$port;
        $source = $scheme.'://'.$authority.($parts[4] ?? '');

        return filter_var($source, FILTER_VALIDATE_URL) === false ? null : $source;
    }

    public static function title(string $value): ?string
    {
        return trim($value) !== '' ? trim($value) : null;
    }

    public static function dimension(string $value): ?string
    {
        return preg_match('/^[1-9][0-9]{0,4}$/D', $value) === 1 ? $value : null;
    }

    public static function sandbox(string $source): string
    {
        $sandbox = 'allow-scripts allow-presentation';

        if (preg_match('~^https://www\.(?:youtube\.com|youtube-nocookie\.com)/embed/[A-Za-z0-9_-]{11}(?:[?#]|$)~D', $source)) {
            $sandbox .= ' allow-same-origin';
        }

        return $sandbox;
    }

    /** @return array<string, string> */
    public static function presentation(): array
    {
        return [
            'loading' => 'lazy',
            'referrerpolicy' => 'strict-origin-when-cross-origin',
            'allowfullscreen' => '',
            'style' => self::STYLE,
        ];
    }
}
