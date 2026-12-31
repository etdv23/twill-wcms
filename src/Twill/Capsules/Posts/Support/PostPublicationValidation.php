<?php

namespace Etdv\Wcms\Twill\Capsules\Posts\Support;

use Etdv\Wcms\Twill\Capsules\Posts\Models\Post;
use Etdv\Wcms\Twill\Components\Support\AccordionValidation;
use Etdv\Wcms\Twill\Components\Support\ButtonsGroupValidation;
use Etdv\Wcms\Twill\Components\Support\PostsArchiveValidation;
use Illuminate\Validation\ValidationException;

final class PostPublicationValidation
{
    public static function validate(Post $post, array $submittedSlugs = []): void
    {
        $errors = [];
        foreach ($post->translations->where('active', true) as $translation) {
            $locale = $translation->locale;
            if (trim((string) $translation->title) === '') {
                $errors["title.$locale"] = "Enter a title for $locale before publishing.";
            }

            $slug = $post->getActiveSlug($locale)?->slug;
            if (trim((string) $slug) === ''
                || (array_key_exists($locale, $submittedSlugs) && trim((string) $submittedSlugs[$locale]) === '')) {
                $errors["slug.$locale"] = "Enter a slug for $locale before publishing.";
            }
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        AccordionValidation::validatePublication($post);
        PostsArchiveValidation::validatePublication($post);
        ButtonsGroupValidation::validatePublication($post);
    }
}
