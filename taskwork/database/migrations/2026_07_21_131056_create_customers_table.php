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

        Schema::create('customers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workspace_id')->constrained();
            $table->string('name', 190);
            $table->string('avatar_text', 3);
            $table->string('color', 7);
            $table->string('contact_name', 150)->nullable();
            $table->string('phone', 30)->nullable();
            $table->string('mobile', 30)->nullable();
            $table->string('website', 190)->nullable();
            $table->string('email', 190)->nullable();
            $table->string('address')->nullable();
            $table->enum('status', ["active","pending","inactive"])->default('pending');
            $table->foreignId('owner_id')->constrained('users');
            $table->json('tags')->nullable();
            $table->unsignedBigInteger('contracts_value')->default(0);
            $table->unsignedBigInteger('debt')->default(0);
            $table->timestamp('last_contact_at')->nullable();
            $table->timestamps();
        });

        Schema::enableForeignKeyConstraints();
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('customers');
    }
};
