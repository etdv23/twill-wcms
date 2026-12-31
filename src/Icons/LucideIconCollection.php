<?php

namespace Etdv\Wcms\Icons;

use Composer\InstalledVersions;
use Illuminate\Support\Str;
use RuntimeException;

final class LucideIconCollection implements IconCollection
{
    /**
     * @var array<string, IconDefinition>|null
     */
    private ?array $catalog = null;

    public function __construct(
        private readonly ?string $iconPath = null,
    ) {}

    public function namespace(): string
    {
        return 'lucide';
    }

    public function label(): string
    {
        return 'Lucide';
    }

    public function icons(): array
    {
        return array_values($this->catalog());
    }

    public function find(string $name): ?IconDefinition
    {
        return $this->catalog()[$name] ?? null;
    }

    /**
     * @return array<string, IconDefinition>
     */
    private function catalog(): array
    {
        if ($this->catalog !== null) {
            return $this->catalog;
        }

        $files = glob($this->resolveIconPath().'/*.svg');

        if ($files === false) {
            throw new RuntimeException('Unable to read the Lucide icon catalog.');
        }

        $catalog = [];

        foreach ($files as $file) {
            $name = pathinfo($file, PATHINFO_FILENAME);
            $label = Str::of($name)->replace('-', ' ')->title()->toString();
            $catalog[$name] = new IconDefinition(
                key: $this->namespace().':'.$name,
                name: $name,
                label: $label,
                bladeIcon: 'lucide-'.$name,
                searchTerms: explode('-', $name),
            );
        }

        ksort($catalog);

        return $this->catalog = $catalog;
    }

    private function resolveIconPath(): string
    {
        $path = $this->iconPath
            ?? InstalledVersions::getInstallPath('mallardduck/blade-lucide-icons').'/resources/svg/icons';

        if (! is_dir($path)) {
            throw new RuntimeException("Lucide icon directory [$path] does not exist.");
        }

        return $path;
    }
}
