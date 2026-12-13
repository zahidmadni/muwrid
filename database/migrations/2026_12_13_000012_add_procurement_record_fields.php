<?php

use App\Models\Procurement;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('procurements', function (Blueprint $table) {
            $table->string('number', 16)->nullable()->unique();
            $table->string('status', 24)->default('requested')->index();
            $table->date('requested_fulfillment_date')->nullable();
            $table->json('vendor_snapshot')->nullable();
        });

        // Existing requests: give them a number, a derived status, a due date and today's vendor details.
        Procurement::with(['vendor', 'order:id,status', 'changes:id,procurement_id,status'])->orderBy('id')->chunkById(200, function ($tasks) {
            foreach ($tasks as $task) {
                $task->number = Procurement::formatNumber($task->id);
                $task->requested_fulfillment_date ??= Procurement::defaultDueDate($task->vendor, $task->created_at);
                $task->vendor_snapshot ??= $task->vendor ? Procurement::snapshotOf($task->vendor) : null;
                $task->status = $task->deriveStatus();
                $task->saveQuietly();
            }
        });
    }

    public function down(): void
    {
        Schema::table('procurements', function (Blueprint $table) {
            $table->dropUnique(['number']);
            $table->dropIndex(['status']);
            $table->dropColumn(['number', 'status', 'requested_fulfillment_date', 'vendor_snapshot']);
        });
    }
};
