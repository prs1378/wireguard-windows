<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Constraints Blueprint's YAML syntax cannot express: unique keys on generated
// pivots, the hot-path index for dashboard counters, and the circular FK from
// conversations.pinned_message_id to messages (messages is created later).
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('task_user', function (Blueprint $table) {
            $table->unique(['task_id', 'user_id']);
            $table->index('user_id');
        });

        Schema::table('label_task', function (Blueprint $table) {
            $table->unique(['label_id', 'task_id']);
        });

        Schema::table('customer_user', function (Blueprint $table) {
            $table->unique(['customer_id', 'user_id']);
        });

        Schema::table('conversations', function (Blueprint $table) {
            $table->foreign('pinned_message_id')->references('id')->on('messages')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('conversations', function (Blueprint $table) {
            $table->dropForeign(['pinned_message_id']);
        });

        Schema::table('customer_user', function (Blueprint $table) {
            $table->dropUnique(['customer_id', 'user_id']);
        });

        Schema::table('label_task', function (Blueprint $table) {
            $table->dropUnique(['label_id', 'task_id']);
        });

        Schema::table('task_user', function (Blueprint $table) {
            $table->dropIndex(['user_id']);
            $table->dropUnique(['task_id', 'user_id']);
        });
    }
};
