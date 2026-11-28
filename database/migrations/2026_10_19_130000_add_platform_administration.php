<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('is_active')->default(true);
        });
        Schema::table('products', function (Blueprint $table) {
            $table->string('image_path')->nullable();
        });
        Schema::table('companies', function (Blueprint $table) {
            $table->timestamp('access_granted_until')->nullable();
            $table->boolean('is_suspended')->default(false);
        });
        Schema::create('admin_actions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('action');
            $table->string('subject_type');
            $table->unsignedBigInteger('subject_id');
            $table->string('description');
            $table->json('changes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('admin_actions');
        Schema::table('companies', fn (Blueprint $table) => $table->dropColumn(['access_granted_until', 'is_suspended']));
        Schema::table('products', fn (Blueprint $table) => $table->dropColumn('image_path'));
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('is_active'));
    }
};
