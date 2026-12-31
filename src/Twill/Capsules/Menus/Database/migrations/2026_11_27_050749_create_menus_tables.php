<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('menus', function (Blueprint $table) {
            // Spell out Twill's defaults so Larastan can discover these columns.
            $table->bigIncrements('id');
            $table->softDeletes();
            $table->timestamps();
            $table->boolean('published')->default(false);
            $table->string('slug')->unique();
        });

        Schema::create('menu_translations', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->bigInteger('menu_id')->unsigned();
            $table->softDeletes();
            $table->timestamps();
            $table->string('locale', 7)->index();
            $table->boolean('active')->default(false);
            $table->foreign('menu_id', 'fk_menu_translations_menu_id')->references('id')->on('menus')->onDelete('CASCADE');
            $table->unique(['menu_id', 'locale'], 'menu_id_locale_unique');
            $table->string('title', 200)->nullable();
        });

        Schema::create('menu_items', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->softDeletes();
            $table->timestamps();
            $table->foreignId('menu_id')->constrained()->cascadeOnDelete();
            $table->string('destination_type', 16)->default('none');
            $table->boolean('open_in_new_tab')->default(false);
            $table->string('icon_key')->nullable();
            $table->unsignedInteger('position')->nullable();
            $table->unsignedInteger('_lft')->default(0);
            $table->unsignedInteger('_rgt')->default(0);
            $table->foreignId('parent_id')->nullable()->constrained('menu_items')->nullOnDelete();
            $table->nullableMorphs('linkable');

            $table->index(['menu_id', '_lft']);
            $table->index(['menu_id', 'parent_id', 'position']);
        });

        Schema::create('menu_item_translations', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->bigInteger('menu_item_id')->unsigned();
            $table->softDeletes();
            $table->timestamps();
            $table->string('locale', 7)->index();
            $table->boolean('active')->default(false);
            $table->foreign('menu_item_id', 'fk_menu_item_translations_menu_item_id')->references('id')->on('menu_items')->onDelete('CASCADE');
            $table->unique(['menu_item_id', 'locale'], 'menu_item_id_locale_unique');
            $table->string('label', 200)->nullable();
            $table->text('url')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('menu_item_translations');
        Schema::dropIfExists('menu_items');
        Schema::dropIfExists('menu_translations');
        Schema::dropIfExists('menus');
    }
};
