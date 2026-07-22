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

        Schema::create('tasks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workspace_id')->constrained();
            $table->foreignId('project_id')->nullable()->constrained();
            $table->foreignId('board_column_id')->nullable()->constrained();
            $table->foreignId('creator_id')->constrained('users');
            $table->string('title', 190);
            $table->text('description')->nullable();
            $table->tinyInteger('weight')->default(1);
            $table->enum('priority', ["normal","urgent","very_urgent"])->default('normal');
            $table->date('start_date')->nullable();
            $table->date('due_date')->nullable();
            $table->timestamp('reminder_at')->nullable();
            $table->boolean('reminder_sent')->default(false);
            $table->integer('position')->default(0);
            $table->timestamp('completed_at')->nullable();
            $table->foreignId('completed_by')->nullable()->constrained('users', 'by');
            $table->foreignId('recurrence_id')->nullable()->constrained('task_recurrences');
            $table->index(['project_id', 'board_column_id', 'position']);
            $table->index(['workspace_id', 'due_date']);
            $table->index(['workspace_id', 'completed_at']);
            $table->index('creator_id');
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::enableForeignKeyConstraints();
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tasks');
    }
};
