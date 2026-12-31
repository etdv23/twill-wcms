<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Kalnoy\Nestedset\NestedSet;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('post_categories', function (Blueprint $table): void {
            // Spell out Twill's defaults so Larastan can discover these columns.
            $table->bigIncrements('id');
            $table->softDeletes();
            $table->timestamps();
            $table->boolean('published')->default(false);
            $table->unsignedInteger('position')->nullable();
            $table->unsignedInteger(NestedSet::LFT)->default(0);
            $table->unsignedInteger(NestedSet::RGT)->default(0);
            $table->unsignedBigInteger(NestedSet::PARENT_ID)->nullable();
            $table->index([NestedSet::LFT, NestedSet::RGT, NestedSet::PARENT_ID]);
            $table->index([NestedSet::PARENT_ID, 'position']);
        });

        Schema::create('post_category_translations', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->bigInteger('post_category_id')->unsigned();
            $table->softDeletes();
            $table->timestamps();
            $table->string('locale', 7)->index();
            $table->boolean('active')->default(false);
            $table->foreign('post_category_id', 'fk_post_category_translations_post_category_id')->references('id')->on('post_categories')->onDelete('CASCADE');
            $table->unique(['post_category_id', 'locale'], 'post_category_id_locale_unique');
            $table->string('title', 200)->nullable();
            $table->text('description')->nullable();
        });

        Schema::create('post_category_slugs', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->bigInteger('post_category_id')->unsigned();
            $table->softDeletes();
            $table->timestamps();
            $table->string('slug');
            $table->string('locale', 7)->index();
            $table->boolean('active');
            $table->foreign('post_category_id', 'fk_post_category_slugs_post_category_id')->references('id')->on('post_categories')->onDelete('CASCADE')->onUpdate('NO ACTION');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('post_category_slugs');
        Schema::dropIfExists('post_category_translations');
        Schema::dropIfExists('post_categories');
    }
};
