<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Kalnoy\Nestedset\NestedSet;

return new class extends Migration
{
    public function up()
    {
        Schema::create('pages', function (Blueprint $table) {
            // Spell out Twill's defaults so Larastan can discover these columns.
            $table->bigIncrements('id');
            $table->softDeletes();
            $table->timestamps();
            $table->boolean('published')->default(false);
            $table->boolean('public')->default(true);
            $table->string('template', 100)->default('default')->nullable();
            $table->integer('position')->unsigned()->nullable();
            $table->timestamp('publish_start_date')->nullable();
            $table->timestamp('publish_end_date')->nullable();

            $table->unsignedInteger(NestedSet::LFT)->default(0);
            $table->unsignedInteger(NestedSet::RGT)->default(0);
            $table->unsignedBigInteger(NestedSet::PARENT_ID)->nullable();

            $table->index([NestedSet::LFT, NestedSet::RGT, NestedSet::PARENT_ID], 'pages_nested_set_index');
            $table->index([NestedSet::PARENT_ID, 'position'], 'pages_parent_position_index');
        });

        Schema::create('page_translations', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->bigInteger('page_id')->unsigned();
            $table->softDeletes();
            $table->timestamps();
            $table->string('locale', 7)->index();
            $table->boolean('active')->default(false);
            $table->foreign('page_id', 'fk_page_translations_page_id')->references('id')->on('pages')->onDelete('CASCADE');
            $table->unique(['page_id', 'locale'], 'page_id_locale_unique');
            $table->string('title', 200)->nullable();
            $table->mediumText('excerpt')->nullable();
        });

        Schema::create('page_slugs', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->bigInteger('page_id')->unsigned();
            $table->softDeletes();
            $table->timestamps();
            $table->string('slug');
            $table->string('locale', 7)->index();
            $table->boolean('active');
            $table->foreign('page_id', 'fk_page_slugs_page_id')->references('id')->on('pages')->onDelete('CASCADE')->onUpdate('NO ACTION');
        });

        Schema::create('page_revisions', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->bigInteger('page_id')->unsigned();
            $table->bigInteger('user_id')->unsigned()->nullable();
            $table->timestamps();
            $table->json('payload');
            $table->foreign('page_id')->references('id')->on('pages')->onDelete('cascade');
            $table->foreign('user_id')->references('id')->on(config('twill.users_table', 'twill_users'))->onDelete('set null');
        });

        Schema::create('page_metadata', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('object_id');
            $table->string('locale', 7)->index();
            $table->string('meta_key', 100);
            $table->longText('meta_value')->nullable();

            $table->foreign('object_id', 'fk_page_parent_object_id')->references('id')->on('pages')->onDelete('CASCADE');
            $table->unique(['object_id', 'locale', 'meta_key'], 'object_id_locale_meta_key_unique');

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('page_metadata');
        Schema::dropIfExists('page_revisions');
        Schema::dropIfExists('page_translations');
        Schema::dropIfExists('page_slugs');
        Schema::dropIfExists('pages');
    }
};
