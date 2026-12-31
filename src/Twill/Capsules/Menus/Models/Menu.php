<?php

namespace Etdv\Wcms\Twill\Capsules\Menus\Models;

use A17\Twill\Models\Behaviors\HasTranslation;
use A17\Twill\Models\Model;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @property string|null $title
 * @property-read Collection<int, MenuTranslation> $translations
 */
class Menu extends Model
{
    use HasTranslation;
    use SoftDeletes;

    protected $fillable = [
        'published',
        'title',
        'slug',
    ];

    protected $casts = [
        'published' => 'boolean',
    ];

    public $translatedAttributes = [
        'title',
    ];

    /**
     * @return HasMany<MenuItem, $this>
     */
    public function menuItems(): HasMany
    {
        return $this->hasMany(MenuItem::class);
    }
}
