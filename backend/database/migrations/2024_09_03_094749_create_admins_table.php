<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('admins', function (Blueprint $table) {
            $table->id();
            $table->string('name'); // Admin's full name
            $table->string('username')->unique(); // Unique username
            $table->string('email')->unique(); // Unique email address
            $table->string('password'); // Password (hashed)
            $table->string('phone')->nullable(); // Phone number, nullable
            $table->string('photo')->nullable(); // URL or path to the admin's photo, nullable
            $table->enum('account_type', ['super_admin', 'admin'])->default('admin'); // Account type, with 'admin' as default
            $table->enum('status', ['active', 'inactive'])->default('active'); // Status, with 'active' as default
            $table->softDeletes();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('admin');
    }
};
