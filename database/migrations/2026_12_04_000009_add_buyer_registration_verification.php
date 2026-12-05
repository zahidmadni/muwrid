<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', fn (Blueprint $table) => $table->boolean('registration_verification_required')->default(false));

        Schema::create('buyer_registration_verifications', function (Blueprint $table) {
            $table->foreignId('user_id')->primary()->constrained()->cascadeOnDelete();
            $table->string('nonce', 32);
            $table->string('code_digest', 64);
            $table->text('local_code')->nullable();
            $table->timestamp('expires_at');
            $table->timestamp('sent_at');
            $table->timestamp('send_window_at');
            $table->timestamp('attempt_window_at');
            $table->unsignedTinyInteger('sends')->default(0);
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->unsignedTinyInteger('total_attempts')->default(0);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('buyer_registration_verifications');
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('registration_verification_required'));
    }
};
