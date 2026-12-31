<?php

namespace Etdv\Wcms\Twill\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;

/**
 * @property int $object_id
 * @property string $locale
 * @property string $meta_key
 * @property string|null $meta_value
 */
abstract class Metadata extends Model
{
    /**
     * The locale untranslated keys are stored under; never a configured locale.
     */
    public const UNTRANSLATED_LOCALE = '*';

    public const KEY_MAX_LENGTH = 100;

    protected $fillable = [
        'object_id',
        'locale',
        'meta_key',
        'meta_value',
    ];

    public static function defineTable(Blueprint $table, string $entityTable): void
    {
        $table->id();
        $table->foreignId('object_id');
        $table->foreign('object_id', self::indexName($table, 'object_id_foreign'))->references('id')->on($entityTable)->cascadeOnDelete();
        $table->string('locale', 7)->index(self::indexName($table, 'locale_index'));
        $table->string('meta_key', self::KEY_MAX_LENGTH);
        $table->longText('meta_value')->nullable();
        $table->unique(['object_id', 'locale', 'meta_key'], self::indexName($table, 'object_locale_key_unique'));
        $table->timestamps();
    }

    /**
     * Laravel's `{table}_{suffix}` name, shortened with a hash of the table when it exceeds MySQL's 64 characters.
     */
    private static function indexName(Blueprint $table, string $suffix): string
    {
        $name = $table->getTable().'_'.$suffix;

        return strlen($name) <= 64 ? $name : 'meta_'.substr(md5($table->getTable()), 0, 12).'_'.$suffix;
    }
}
