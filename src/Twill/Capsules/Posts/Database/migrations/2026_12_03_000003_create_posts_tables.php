<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('posts', function (Blueprint $table): void {
            // Spell out Twill's defaults so Larastan can discover these columns.
            $table->bigIncrements('id');
            $table->softDeletes();
            $table->timestamps();
            $table->boolean('published')->default(false);
            $table->timestamp('publish_start_date')->nullable();
            $table->timestamp('publish_end_date')->nullable();
            $table->boolean('featured')->default(false)->index();
            $table->string('author')->nullable();
        });

        Schema::create('post_translations', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->bigInteger('post_id')->unsigned();
            $table->softDeletes();
            $table->timestamps();
            $table->string('locale', 7)->index();
            $table->boolean('active')->default(false);
            $table->foreign('post_id', 'fk_post_translations_post_id')->references('id')->on('posts')->onDelete('CASCADE');
            $table->unique(['post_id', 'locale'], 'post_id_locale_unique');
            $table->string('title', 200)->nullable();
            $table->text('excerpt')->nullable();
            $table->longText('content')->nullable();
        });

        Schema::create('post_slugs', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->bigInteger('post_id')->unsigned();
            $table->softDeletes();
            $table->timestamps();
            $table->string('slug');
            $table->string('locale', 7)->index();
            $table->boolean('active');
            $table->foreign('post_id', 'fk_post_slugs_post_id')->references('id')->on('posts')->onDelete('CASCADE')->onUpdate('NO ACTION');
        });

        Schema::create('post_revisions', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->bigInteger('post_id')->unsigned();
            $table->bigInteger('user_id')->unsigned()->nullable();
            $table->timestamps();
            $table->json('payload');
            $table->foreign('post_id')->references('id')->on('posts')->onDelete('cascade');
            $table->foreign('user_id')->references('id')->on(config('twill.users_table', 'twill_users'))->onDelete('set null');
        });

        Schema::create('post_metadata', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('object_id')->constrained('posts')->cascadeOnDelete();
            $table->string('locale', 7)->index();
            $table->string('meta_key', 100);
            $table->longText('meta_value')->nullable();
            $table->unique(['object_id', 'locale', 'meta_key']);
            $table->timestamps();
        });

        Schema::create('post_post_category', function (Blueprint $table): void {
            $table->foreignId('post_id')->constrained()->cascadeOnDelete();
            $table->foreignId('post_category_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('position');
            $table->primary(['post_id', 'post_category_id']);
            $table->index(['post_id', 'position']);
        });

        Schema::create('post_post_tag', function (Blueprint $table): void {
            $table->foreignId('post_id')->constrained()->cascadeOnDelete();
            $table->foreignId('post_tag_id')->constrained()->cascadeOnDelete();
            $table->primary(['post_id', 'post_tag_id']);
            $table->index(['post_tag_id', 'post_id'], 'post_post_tag_tag_post_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('post_post_tag');
        Schema::dropIfExists('post_post_category');
        Schema::dropIfExists('post_metadata');
        Schema::dropIfExists('post_revisions');
        Schema::dropIfExists('post_slugs');
        Schema::dropIfExists('post_translations');
        Schema::dropIfExists('posts');
    }
};
