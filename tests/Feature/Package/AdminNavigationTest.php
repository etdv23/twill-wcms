<?php

use Illuminate\Testing\TestResponse;

/**
 * @return array{html: string, xpath: DOMXPath}
 */
function adminNavigationDocument(TestResponse $response): array
{
    $response->assertOk();

    $html = (string) $response->getContent();
    $document = new DOMDocument;
    $document->loadHTML($html, LIBXML_NOERROR | LIBXML_NOWARNING);

    return ['html' => $html, 'xpath' => new DOMXPath($document)];
}

function adminNavigationUrl(string $module): string
{
    return url(route("twill.$module.index", absolute: false));
}

beforeEach(function () {
    $this->actingAsTwillSuperadmin();
});

it('lists Pages, Posts and Menus in order in the primary navigation', function (string $module) {
    ['html' => $html, 'xpath' => $xpath] = adminNavigationDocument($this->twillRequest('GET', $module, json: false));
    $lastPosition = -1;

    foreach (['pages' => 'Pages', 'posts' => 'Posts', 'menus' => 'Menus'] as $linkedModule => $title) {
        $url = adminNavigationUrl($linkedModule);
        $link = $xpath->query('//nav[contains(@class, "header__nav")]//a[@href="'.$url.'"]')->item(0);

        expect($link)->not->toBeNull("The [$module] primary navigation is missing [$linkedModule].")
            ->and(trim($link->textContent))->toBe($title);

        $position = strpos($html, 'href="'.$url.'"');
        expect($position)->not->toBeFalse()
            ->and($position)->toBeGreaterThan($lastPosition, "The [$module] primary navigation has [$linkedModule] out of order.");

        if (in_array($module, ['postCategories', 'postTags'], true) && $linkedModule === 'posts') {
            expect(domElement($link->parentNode)?->getAttribute('class'))->toContain('s--on');
        }

        $lastPosition = $position;
    }
})->with(['pages', 'posts', 'postCategories', 'postTags', 'menus']);

it('shows the Posts secondary navigation only within the Posts section', function (string $module) {
    ['xpath' => $xpath] = adminNavigationDocument($this->twillRequest('GET', $module, json: false));
    $expected = in_array($module, ['posts', 'postCategories', 'postTags'], true);

    foreach (['posts' => 'Posts', 'postCategories' => 'Post categories', 'postTags' => 'Post tags'] as $linkedModule => $title) {
        $url = adminNavigationUrl($linkedModule);
        $link = $xpath->query('//nav[contains(concat(" ", normalize-space(@class), " "), " nav ")]//a[@href="'.$url.'"]')->item(0);

        expect($link !== null)->toBe($expected, "The [$module] secondary navigation is wrong for [$linkedModule].");

        if ($expected) {
            expect(trim($link->textContent))->toBe($title);

            if ($linkedModule === $module) {
                expect(domElement($link->parentNode)?->getAttribute('class'))->toContain('s--on');
            }
        }
    }
})->with(['pages', 'posts', 'postCategories', 'postTags', 'menus']);

it('keeps post taxonomies out of the primary navigation', function (string $module) {
    ['xpath' => $xpath] = adminNavigationDocument($this->twillRequest('GET', $module, json: false));

    foreach (['postCategories', 'postTags'] as $taxonomy) {
        $url = adminNavigationUrl($taxonomy);

        expect($xpath->query('//nav[contains(@class, "header__nav")]//a[@href="'.$url.'"]')->length)->toBe(0);
    }
})->with(['pages', 'posts', 'postCategories', 'postTags', 'menus']);
