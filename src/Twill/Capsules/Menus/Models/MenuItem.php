<?php

namespace Etdv\Wcms\Twill\Capsules\Menus\Models;

use A17\Twill\Models\Behaviors\HasNesting;
use A17\Twill\Models\Behaviors\HasPosition;
use A17\Twill\Models\Behaviors\HasTranslation;
use A17\Twill\Models\Behaviors\Sortable;
use A17\Twill\Models\Model;
use Etdv\Wcms\Twill\Capsules\Menus\Values\DestinationType;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use LogicException;

/**
 * @property string|null $label
 * @property string|null $url
 * @property-read Collection<int, MenuItemTranslation> $translations
 */
class MenuItem extends Model implements Sortable
{
    use HasNesting;
    use HasPosition;
    use HasTranslation;
    use SoftDeletes;

    protected $fillable = [
        'menu_id',
        'label',
        'url',
        'destination_type',
        'open_in_new_tab',
        'icon_key',
        'position',
        'parent_id',
        'linkable_id',
        'linkable_type',
    ];

    protected $casts = [
        'destination_type' => DestinationType::class,
        'open_in_new_tab' => 'boolean',
    ];

    protected $attributes = [
        'destination_type' => DestinationType::None->value,
        'open_in_new_tab' => false,
    ];

    public $translatedAttributes = [
        'label',
        'url',
    ];

    /**
     * @return BelongsTo<Menu, $this>
     */
    public function menu(): BelongsTo
    {
        return $this->belongsTo(Menu::class);
    }

    /**
     * @return MorphTo<\Illuminate\Database\Eloquent\Model, $this>
     */
    public function linkable(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * @return array<int, string>
     */
    protected function getScopeAttributes(): array
    {
        return ['menu_id'];
    }

    protected function setToLastPosition(): void
    {
        $this->position = (int) static::query()
            ->where('menu_id', $this->menu_id)
            ->where('parent_id', $this->parent_id)
            ->max('position') + 1;
    }

    protected static function booted(): void
    {
        static::updating(function (MenuItem $item): void {
            if ($item->isDirty('menu_id')) {
                throw new LogicException('A Menu item cannot be reassigned to another Menu.');
            }
        });
    }
}
