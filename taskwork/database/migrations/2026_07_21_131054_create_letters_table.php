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

        Schema::create('letters', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workspace_id')->constrained();
            $table->string('number', 30);
            $table->smallInteger('year_jalali');
            $table->integer('seq');
            $table->string('subject', 190);
            $table->longText('body');
            $table->foreignId('from_user_id')->constrained('users');
            $table->foreignId('reply_to_id')->nullable()->constrained('letters');
            $table->foreignId('forwarded_from_id')->nullable()->constrained('letters');
            $table->enum('status', ["draft","sent","archived"])->default('sent');
            $table->unique(['workspace_id', 'number']);
            $table->unique(['workspace_id', 'year_jalali', 'seq']);
            $table->timestamps();
        });

        Schema::enableForeignKeyConstraints();
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('letters');
    }
};
