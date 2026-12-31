<?php

namespace Etdv\Wcms\View\Components;

use BladeUI\Icons\Factory;
use Closure;
use Etdv\Wcms\Icons\IconRegistry;
use Illuminate\Support\Arr;
use Illuminate\View\Component;
use Illuminate\View\ComponentAttributeBag;
use Psr\Log\LoggerInterface;
use Throwable;

final class Icon extends Component
{
    private const PRESENTATION_ATTRIBUTES = [
        'class',
        'color',
        'fill',
        'height',
        'stroke',
        'stroke-linecap',
        'stroke-linejoin',
        'stroke-width',
        'width',
    ];

    public function __construct(
        public readonly string $key,
        private readonly IconRegistry $icons,
        private readonly Factory $bladeIcons,
        private readonly LoggerInterface $logger,
        public readonly ?string $label = null,
    ) {}

    public function render(): Closure
    {
        return function (array $data): string {
            $icon = $this->icons->find($this->key);

            if ($icon === null) {
                $this->logger->warning('Unable to render an unknown WCMS icon.', [
                    'icon_key' => $this->key,
                ]);

                return '';
            }

            $attributes = $data['attributes'] ?? new ComponentAttributeBag;
            $allowedAttributes = Arr::only($attributes->getAttributes(), self::PRESENTATION_ATTRIBUTES);
            $class = (string) ($allowedAttributes['class'] ?? '');
            unset($allowedAttributes['class']);

            if (is_string($this->label) && trim($this->label) !== '') {
                $allowedAttributes['role'] = 'img';
                $allowedAttributes['aria-label'] = e(trim($this->label));
            } else {
                $allowedAttributes['aria-hidden'] = 'true';
                $allowedAttributes['focusable'] = 'false';
            }

            try {
                return $this->bladeIcons
                    ->svg($icon->bladeIcon, $class, $allowedAttributes)
                    ->toHtml();
            } catch (Throwable $exception) {
                $this->logger->warning('Unable to render a registered WCMS icon.', [
                    'icon_key' => $this->key,
                    'blade_icon' => $icon->bladeIcon,
                    'exception' => $exception,
                ]);

                return '';
            }
        };
    }
}
