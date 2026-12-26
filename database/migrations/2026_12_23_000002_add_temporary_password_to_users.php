<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Encrypted by the model, and only kept until the customer chooses their own password.
        Schema::table('users', fn (Blueprint $table) => $table->text('temporary_password')->nullable());
    }

    public function down(): void
    {
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('temporary_password'));
    }
};
