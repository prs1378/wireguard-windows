<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::disableForeignKeyConstraints();

        Schema::create('conversations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workspace_id')->constrained();
            $table->enum('type', ["direct","group","project"]);
            $table->string('name', 150)->nullable();
            $table->string('avatar')->nullable();
            $table->string('color', 7)->nullable();
            $table->foreignId('project_id')->nullable()->constrained()->unique();
            $table->string('direct_key', 80)->nullable()->unique();
            $table->unsignedBigInteger('pinned_message_id')->nullable();
            $table->foreignId('created_by')->constrained('users', 'by');
            $table->timestamps();
        });

        Schema::enableForeignKeyConstraints();
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('conversations');
    }
};
