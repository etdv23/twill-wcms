<div class="wcms-spacing-settings">
    @foreach ([
        'padding' => ['label' => 'Padding', 'sides' => \Etdv\Wcms\Twill\Components\Support\Spacing::PADDING_SIDES],
        'margin' => ['label' => 'Margin', 'sides' => \Etdv\Wcms\Twill\Components\Support\Spacing::MARGIN_SIDES],
    ] as $family => $settings)
        <section class="wcms-spacing-settings__group" style="padding-top: 1rem">
            <h4 class="wcms-spacing-settings__label">{{ $settings['label'] }}</h4>
            <div class="wcms-spacing-settings__grid">
                @foreach ($settings['sides'] as $side => $utility)
                    <x-twill::select
                        :name="$prefix . '_' . $family . '_' . $side"
                        :label="ucfirst($side)"
                        :render-for-blocks="true"
                        :options="$block->getSpacingOptions($utility)"
                        :default="$family === 'margin' ? \Etdv\Wcms\Twill\Components\Support\Spacing::AUTO : $utility . '-0'"
                    />
                @endforeach
            </div>
        </section>
    @endforeach
</div>
