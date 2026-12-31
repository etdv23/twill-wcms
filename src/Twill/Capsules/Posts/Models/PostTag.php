<?php

namespace Etdv\Wcms\Twill\Capsules\Posts\Models;

use A17\Twill\Models\Behaviors\HasSlug;
use A17\Twill\Models\Behaviors\HasTranslation;
use A17\Twill\Models\Model;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Facades\DB;

/**
 * @property string|null $title
 * @property-read Collection<int, PostTagTranslation> $translations
 */
class PostTag extends Model
{
    use HasSlug, HasTranslation;

    protected $fillable = ['title'];

    public $translatedAttributes = ['title'];

    public $slugAttributes = ['title'];

    /**
     * @return BelongsToMany<Post, $this>
     */
    public function posts(): BelongsToMany
    {
        return $this->belongsToMany(Post::class, 'post_post_tag');
    }

    public function delete(): ?bool
    {
        return DB::transaction(function (): ?bool {
            $deleted = parent::delete();
            if ($deleted) {
                DB::table('post_post_tag')->where('post_tag_id', $this->getKey())->delete();
            }

            return $deleted;
        }, 3);
    }
}
