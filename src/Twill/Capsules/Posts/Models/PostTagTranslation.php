<?php

namespace Etdv\Wcms\Twill\Capsules\Posts\Models;

use A17\Twill\Models\Model;
use Illuminate\Support\Str;

class PostTagTranslation extends Model
{
    protected $baseModuleModel = PostTag::class;

    /**
     * Keeps `title_key`, the slug form of the title, in sync for indexed name lookups.
     */
    protected static function booted(): void
    {
        static::saving(function (PostTagTranslation $translation): void {
            $key = self::titleKey($translation->title);
            $translation->title_key = $key === '' ? null : $key;
        });
    }

    public static function titleKey(mixed $title): string
    {
        return Str::slug(trim((string) $title));
    }
}
