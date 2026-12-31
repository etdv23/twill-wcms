<?php

namespace Etdv\Wcms\Twill\Capsules\Pages\Http\Requests;

use A17\Twill\Http\Requests\Admin\Request;
use Etdv\Wcms\Twill\Capsules\Pages\Models\Page;
use Etdv\Wcms\Twill\Metadata\MetadataRegistry;
use Illuminate\Validation\Rule;

class PageRequest extends Request
{
    public function rulesForCreate(): array
    {
        return $this->rulesForUpdate();
    }

    public function rulesForUpdate(): array
    {
        return [
            'template' => ['sometimes', 'string', Rule::in(Page::templates()->keys())],
            ...app(MetadataRegistry::class)->rulesFor(Page::class),
        ];
    }
}
