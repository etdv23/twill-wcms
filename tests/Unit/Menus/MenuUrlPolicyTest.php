<?php

use Etdv\Wcms\Twill\Capsules\Menus\Support\MenuUrlPolicy;
use Etdv\Wcms\Twill\Capsules\Menus\Values\DestinationType;

it('accepts allowed custom URLs', function (string $url) {
    expect((new MenuUrlPolicy)->accepts($url))->toBeTrue();
})->with([
    '/about',
    '/search?q=menu&page=2',
    'about/team',
    './about',
    '../about',
    '#main-navigation',
    'http://example.com/path?query=value',
    'https://example.com',
    'mailto:editor@example.com',
    'mailto:editor@example.com?subject=Hello',
    'tel:+15551234567',
    'tel:+1-555-123-4567',
]);

it('trims whitespace when normalizing a custom URL', function () {
    expect((new MenuUrlPolicy)->normalize('  /trimmed?yes=1  '))->toBe('/trimmed?yes=1');
});

it('rejects unsafe or malformed custom URLs', function (string $url) {
    expect((new MenuUrlPolicy)->accepts($url))->toBeFalse();
})->with([
    'empty' => '',
    'bare fragment' => '#',
    'protocol-relative' => '//example.com/path',
    'newline' => "https://example.com/\nunsafe",
    'missing host' => 'http://',
    'invalid mailto' => 'mailto:not-an-email',
    'invalid tel' => 'tel:call-me',
    'javascript' => 'javascript:alert(1)',
    'data' => 'data:text/html;base64,PHNjcmlwdD4=',
    'vbscript' => 'vbscript:msgbox(1)',
    'file' => 'file:///etc/passwd',
    'ftp' => 'ftp://example.com/file',
    'UNC path' => '\\\\example.com\\path',
]);

it('defines exactly the none, url and entity destination states', function () {
    expect(array_column(DestinationType::cases(), 'value'))->toBe(['none', 'url', 'entity']);
});

it('rejects obfuscated script and protocol-relative URLs', function (string $url) {
    expect((new MenuUrlPolicy)->accepts($url))->toBeFalse();
})->with([
    'mixed-case javascript' => 'JaVaScRiPt:alert(1)',
    'upper-case data' => 'DATA:text/html,<script>alert(1)</script>',
    'leading control character' => "\x01javascript:alert(1)",
    'leading escape character' => "\x1Bjavascript:alert(1)",
    'leading byte order mark' => "\u{FEFF}javascript:alert(1)",
    'leading non-breaking space' => "\u{00A0}javascript:alert(1)",
    'tab inside protocol-relative' => "/\t/evil.example",
    'newline inside protocol-relative' => "/\n/evil.example",
    'backslash protocol-relative' => '/\\evil.example',
]);
