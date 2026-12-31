<x-twill::input
    :name="$titleFormKey ?? 'label'"
    :label="$titleFormLabel ?? 'Label'"
    :translated="$translateTitle ?? true"
    :required="true"
/>

@if (! ($item?->exists ?? false) && request()->route('menu'))
    <div class="wcms-menu-item-create-cancel">
        <a17-button
            el="a"
            variant="secondary"
            href="{{ route('twill.menus.menuItems.index', ['menu' => request()->route('menu')]) }}"
        >Cancel</a17-button>
    </div>

    @once
        @push('extra_css')
            <style>
                {{-- Twill renders its Done button after this partial, so the modal form is laid out to place Cancel beside it. --}}
                .titleEditor form:has(> .wcms-menu-item-create-cancel) {
                    display: flex;
                    flex-wrap: wrap;
                    align-items: center;
                }

                .titleEditor form:has(> .wcms-menu-item-create-cancel) > * {
                    flex: 0 0 100%;
                }

                .titleEditor form:has(> .wcms-menu-item-create-cancel) > .modalValidation {
                    flex: 0 0 auto;
                }

                {{-- Twill shows a placeholder permalink during full-page creation even when permalinks are disabled. --}}
                .titleEditor__preview:has(.wcms-menu-item-create-cancel) > .titleEditor__permalink {
                    display: none;
                }

                .titleEditor form > .wcms-menu-item-create-cancel {
                    flex: 0 0 auto;
                    order: 1;
                    margin-top: 40px;
                    margin-left: 10px;
                }
            </style>
        @endpush
    @endonce
@endif
