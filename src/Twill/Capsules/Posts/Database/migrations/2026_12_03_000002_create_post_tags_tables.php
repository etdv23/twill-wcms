<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('post_tags', function (Blueprint $table): void {
            // Spell out Twill's defaults so Larastan can discover these columns.
            $table->bigIncrements('id');
            $table->softDeletes();
            $table->timestamps();
        });

        Schema::create('post_tag_translations', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->bigInteger('post_tag_id')->unsigned();
            $table->softDeletes();
            $table->timestamps();
            $table->string('locale', 7)->index();
            $table->boolean('active')->default(false);
            $table->foreign('post_tag_id', 'fk_post_tag_translations_post_tag_id')->references('id')->on('post_tags')->onDelete('CASCADE');
            $table->unique(['post_tag_id', 'locale'], 'post_tag_id_locale_unique');
            $table->string('title', 200)->nullable();
            // Slug form of the title, kept in sync by PostTagTranslation for indexed name lookups.
            $table->string('title_key', 255)->nullable();
            $table->index(['locale', 'title_key'], 'post_tag_translations_locale_title_key_index');
        });

        Schema::create('post_tag_slugs', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->bigInteger('post_tag_id')->unsigned();
            $table->softDeletes();
            $table->timestamps();
            $table->string('slug');
            $table->string('locale', 7)->index();
            $table->boolean('active');
            $table->foreign('post_tag_id', 'fk_post_tag_slugs_post_tag_id')->references('id')->on('post_tags')->onDelete('CASCADE')->onUpdate('NO ACTION');
            $table->index(['locale', 'slug', 'active', 'deleted_at'], 'post_tag_slugs_locale_slug_active_deleted_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('post_tag_slugs');
        Schema::dropIfExists('post_tag_translations');
        Schema::dropIfExists('post_tags');
    }
};
