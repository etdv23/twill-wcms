<?php

namespace Etdv\Wcms\Twill\Capsules\Posts\Http\Requests;

use A17\Twill\Http\Requests\Admin\Request;
use Etdv\Wcms\Twill\Capsules\Posts\Models\Post;
use Etdv\Wcms\Twill\Metadata\MetadataRegistry;
use Illuminate\Validation\Rule;

class PostRequest extends Request
{
    public function rulesForCreate(): array
    {
        return $this->rulesForUpdate();
    }

    public function rulesForUpdate(): array
    {
        return [
            'title' => ['nullable', 'array'],
            'title.*' => ['nullable', 'string', 'max:200'],
            'slug' => ['nullable', 'array'],
            'slug.*' => ['nullable', 'string', 'max:255', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/'],
            'excerpt' => ['nullable', 'array'],
            'excerpt.*' => ['nullable', 'string'],
            'author' => ['nullable', 'string', 'max:255'],
            'template' => ['sometimes', 'string', Rule::in(Post::templates()->keys())],
            'published' => ['sometimes', 'boolean'],
            'publish_start_date' => ['nullable', 'date'],
            'publish_end_date' => ['nullable', 'date', 'after_or_equal:publish_start_date'],
            'post_tag_selection' => ['sometimes', 'nullable', 'array'],
            ...app(MetadataRegistry::class)->rulesFor(Post::class),
        ];
    }
}
