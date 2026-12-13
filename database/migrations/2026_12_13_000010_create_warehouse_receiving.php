<?php

use App\Services\PlatformAccess;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('receiving_notes', function (Blueprint $table) {
            $table->id();
            $table->string('number', 40)->unique();
            $table->foreignId('pickup_task_id')->nullable()->unique()->constrained()->nullOnDelete();
            $table->foreignId('procurement_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('vendor_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('warehouse_id')->nullable()->constrained()->nullOnDelete();
            $table->string('status', 16)->default('draft')->index();
            $table->foreignId('received_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('completed_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });
        Schema::create('receiving_note_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('receiving_note_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->restrictOnDelete();
            $table->unsignedBigInteger('order_item_id')->nullable();
            foreach (['expected', 'accepted', 'damaged', 'incorrect', 'missing', 'excess'] as $column) {
                $table->unsignedInteger($column)->default(0);
            }
            $table->boolean('accept_excess')->default(false);
            $table->foreignId('warehouse_location_id')->nullable()->constrained()->nullOnDelete();
            $table->text('notes')->nullable();
            $table->string('photo_path')->nullable();
            $table->timestamps();
        });
        Schema::create('stock_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->restrictOnDelete();
            $table->foreignId('warehouse_location_id')->nullable()->constrained()->nullOnDelete();
            $table->string('bucket', 16);
            $table->integer('quantity');
            $table->string('type', 24);
            $table->nullableMorphs('reference');
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('note')->nullable();
            $table->timestamp('created_at')->nullable();
            $table->index(['product_id', 'id']);
        });
        Schema::table('products', function (Blueprint $table) {
            $table->unsignedInteger('blocked_quantity')->default(0);
        });

        $previous = getPermissionsTeamId();
        setPermissionsTeamId(PlatformAccess::TEAM_ID);
        try {
            app(PermissionRegistrar::class)->forgetCachedPermissions();
            Permission::findOrCreate('warehouse.receive', 'web');
        } finally {
            setPermissionsTeamId($previous);
            app(PermissionRegistrar::class)->forgetCachedPermissions();
        }
    }

    public function down(): void
    {
        Schema::table('products', fn (Blueprint $table) => $table->dropColumn('blocked_quantity'));
        Schema::dropIfExists('stock_movements');
        Schema::dropIfExists('receiving_note_lines');
        Schema::dropIfExists('receiving_notes');
        Permission::where(['name' => 'warehouse.receive', 'guard_name' => 'web'])->delete();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
