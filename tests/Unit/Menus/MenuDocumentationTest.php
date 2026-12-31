<?php

use Etdv\Wcms\Twill\Capsules\Menus\Linkables\LinkableModule;
use Etdv\Wcms\Twill\Capsules\Menus\Resolution\ResolvedMenu;
use Etdv\Wcms\Twill\Capsules\Menus\Resolution\ResolvedMenuItem;

beforeEach(function () {
    $this->documentation = (string) file_get_contents(__DIR__.'/../../../.agents/skills/twill-wcms-menus/references/rendering.md');
});

it('keeps the expected code examples in the Menu rendering reference', function () {
    preg_match_all('/```(php|blade)\n(.*?)```/s', $this->documentation, $blocks, PREG_SET_ORDER);

    expect($blocks)->toHaveCount(4);
});

it('documents the LinkableModule interface methods', function () {
    preg_match_all('/^- `(\w+)\(/m', $this->documentation, $documentedMethods);
    $interfaceMethods = array_map(
        static fn (ReflectionMethod $method): string => $method->getName(),
        (new ReflectionClass(LinkableModule::class))->getMethods(),
    );

    expect($documentedMethods[1])->toBe($interfaceMethods);
});

it('documents the read model fields', function (string $heading, string $class) {
    preg_match('/`'.$heading."`:\n\n\\| Field.*?\n\n/s", $this->documentation, $table);
    preg_match_all('/^\| `(\w+)` \|/m', $table[0] ?? '', $documentedFields);
    $publicFields = array_map(
        static fn (ReflectionProperty $property): string => $property->getName(),
        (new ReflectionClass($class))->getProperties(ReflectionProperty::IS_PUBLIC),
    );

    sort($publicFields);
    $fields = $documentedFields[1];
    sort($fields);

    expect($fields)->toBe($publicFields);
})->with([
    'ResolvedMenu' => ['ResolvedMenu', ResolvedMenu::class],
    'ResolvedMenuItem' => ['ResolvedMenuItem', ResolvedMenuItem::class],
]);
