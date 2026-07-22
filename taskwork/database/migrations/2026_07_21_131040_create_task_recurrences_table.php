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

        Schema::create('task_recurrences', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workspace_id')->constrained();
            $table->foreignId('project_id')->nullable()->constrained();
            $table->foreignId('board_column_id')->nullable()->constrained();
            $table->string('title', 190);
            $table->text('description')->nullable();
            $table->tinyInteger('weight')->default(1);
            $table->json('assignee_ids');
            $table->enum('frequency', ["daily","weekly","monthly"]);
            $table->time('time');
            $table->json('days_of_week')->nullable();
            $table->tinyInteger('day_of_month')->nullable();
            $table->date('next_run_at');
            $table->boolean('is_active')->default(true);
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
        Schema::dropIfExists('task_recurrences');
    }
};
