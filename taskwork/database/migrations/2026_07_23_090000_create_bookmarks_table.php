<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // «نشان‌شده‌ها»: any content anywhere can be starred per-user; a title
        // and url snapshot keep the list page trivial to render.
        Schema::create('bookmarks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workspace_id')->constrained();
            $table->foreignId('user_id')->constrained();
            $table->string('kind', 30);
            $table->unsignedBigInteger('item_id');
            $table->string('title', 190);
            $table->string('url', 500);
            $table->timestamps();

            $table->unique(['user_id', 'kind', 'item_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bookmarks');
    }
};
