<?php

use App\Models\Order;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Orders imported or created by an admin before creators were tracked: take the admin from the audit log. */
return new class extends Migration
{
    public function up(): void
    {
        $entries = DB::table('admin_actions')
            ->where('subject_type', (new Order)->getMorphClass())
            ->whereIn('action', ['order.imported', 'order.created'])
            ->whereNotNull('actor_id')
            ->orderBy('id')
            ->get(['subject_id', 'action', 'actor_id', 'changes']);

        foreach ($entries as $entry) {
            $changes = json_decode($entry->changes ?? '[]', true) ?: [];
            $values = ['created_by' => $entry->actor_id];
            $values['source'] = DB::raw("COALESCE(source, '".($entry->action === 'order.imported' ? 'admin_import' : 'admin_manual')."')");
            if (! empty($changes['import_file'])) {
                $values['import_file'] = DB::raw('COALESCE(import_file, '.DB::getPdo()->quote(basename((string) $changes['import_file'])).')');
            }
            DB::table('orders')->where('id', $entry->subject_id)->whereNull('created_by')->update($values);
        }
    }

    public function down(): void
    {
        // Backfilled values are correct history; nothing to undo.
    }
};
