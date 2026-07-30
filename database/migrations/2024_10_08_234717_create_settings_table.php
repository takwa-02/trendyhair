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
        Schema::create('settings', function (Blueprint $table) {
            $table->id();

            $table->string('key')->unique();  // Unique key for the setting
            $table->text('value');  // Value of the setting
            $table->boolean('has_translation')->default(false);  // Indicates if the setting has translation
            $table->boolean('is_array')->default(false);  // Indicates if the setting value is an array
            $table->enum('field_type', ['text', 'number', 'boolean', 'json'])->default('text');  // Type of the setting
            $table->boolean('is_active')->default(true);  // Indicates if the setting is active

            $table->softDeletes();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('settings');
    }
};
