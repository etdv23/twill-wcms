<?php

namespace Etdv\Wcms\Twill\Capsules\Menus\Support;

use InvalidArgumentException;

final class MenuUrlPolicy
{
    public function accepts(?string $value): bool
    {
        try {
            $this->normalize($value);

            return true;
        } catch (InvalidArgumentException) {
            return false;
        }
    }

    public function normalize(?string $value): string
    {
        $url = trim((string) $value);

        if ($url === ''
            || preg_match('/[\x00-\x20\x7F]/', $url) === 1
            || str_contains($url, '\\')
            || str_starts_with($url, '//')) {
            throw new InvalidArgumentException('The custom URL is malformed or unsafe.');
        }

        if (str_starts_with($url, '#')) {
            if (mb_strlen($url) === 1) {
                throw new InvalidArgumentException('A fragment URL must name a target.');
            }

            return $url;
        }

        if (preg_match('/^([a-z][a-z0-9+.-]*):/i', $url, $matches) === 1) {
            return $this->normalizeAbsolute($url, strtolower($matches[1]));
        }

        if (preg_match('/^(?:\/(?!\/)|\.{0,2}\/|[a-z0-9~_%@+-])/i', $url) !== 1) {
            throw new InvalidArgumentException('The relative custom URL is malformed.');
        }

        return $url;
    }

    private function normalizeAbsolute(string $url, string $scheme): string
    {
        if (in_array($scheme, ['http', 'https'], true)) {
            if (filter_var($url, FILTER_VALIDATE_URL) === false
                || ! is_string(parse_url($url, PHP_URL_HOST))
                || parse_url($url, PHP_URL_HOST) === '') {
                throw new InvalidArgumentException('The HTTP custom URL is malformed.');
            }

            return $url;
        }

        if ($scheme === 'mailto') {
            $address = strtok(substr($url, 7), '?');

            if (! is_string($address) || filter_var($address, FILTER_VALIDATE_EMAIL) === false) {
                throw new InvalidArgumentException('The mail custom URL is malformed.');
            }

            return $url;
        }

        if ($scheme === 'tel' && preg_match('/^tel:\+?[0-9().-]+(?:;[a-z0-9-]+=[a-z0-9-]+)*$/i', $url) === 1) {
            return $url;
        }

        throw new InvalidArgumentException("The custom URL scheme [$scheme] is not allowed.");
    }
}
