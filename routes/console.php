<?php

use App\Models\Product;
use App\Models\User;
use App\Services\WorkspaceService;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

Artisan::command('lawazem:demo {--email=admin@lawazem.test} {--generate-password : Generate a temporary demo password}', function (WorkspaceService $workspaces) {
    if (! app()->environment('local', 'testing')) {
        $this->error('Demo accounts can only be created in local or testing environments.');

        return 1;
    }
    $email = $this->option('email');
    if (User::where('email', $email)->exists()) {
        $this->error('That account already exists. Use another email.');

        return 1;
    }
    $password = $this->option('generate-password') ? Str::password(18) : $this->secret('Choose a password (8+ characters, mixed case and a number)');
    if (! is_string($password) || strlen($password) < 8 || ! preg_match('/[a-z]/', $password) || ! preg_match('/[A-Z]/', $password) || ! preg_match('/[0-9]/', $password)) {
        $this->error('A password with 8+ characters, mixed case and a number is required.');

        return 1;
    }
    $this->call('db:seed', ['--force' => true]);
    $user = DB::transaction(function () use ($workspaces, $email, $password) {
        $user = $workspaces->create(['name' => 'Alex Morgan', 'company' => 'Acme Studio · Demo', 'email' => $email, 'password' => $password]);
        $products = Product::all();
        foreach (range(0, 11) as $i) {
            $product = $products[$i % $products->count()];
            $qty = 3 + ($i % 5);
            $subtotal = $product->price * $qty;
            $tax = (int) round($subtotal * .15);
            $date = now()->subDays($i * 13);
            $status = ['pending', 'approved', 'approved', 'rejected'][$i % 4];
            $order = $user->company->orders()->create(['user_id' => $user->id, 'number' => 'DEMO-'.str_pad((string) ($i + 1), 4, '0', STR_PAD_LEFT), 'status' => $status, 'department' => ['Operations', 'Marketing', 'Office management'][$i % 3], 'delivery_address' => 'Demo office, King Fahd Road, Riyadh', 'notes' => 'Sample order for local demonstration. No supplier fulfillment.', 'subtotal' => $subtotal, 'tax' => $tax, 'total' => $subtotal + $tax, 'created_at' => $date, 'updated_at' => $date]);
            $order->items()->create(['product_id' => $product->id, 'name' => $product->name, 'quantity' => $qty, 'price' => $product->price]);
        }

        return $user;
    });
    setPermissionsTeamId(null);
    $this->info('Demo workspace created with sample orders and a fresh 14-day trial.');
    $this->line('Email: '.$email);
    if ($this->option('generate-password')) {
        $this->line('Temporary password: '.$password);
    }
    $this->line('URL: '.config('app.url').'/login');
})->purpose('Create a local demonstration workspace with a secure password and sample orders');

Artisan::command('catalogue:prune-imports', function () {
    $cutoff = now()->subDays(config('product_catalogue.retention_days'));
    \App\Models\ProductImportBatch::whereNotIn('status', ['uploaded', 'validating', 'queued', 'processing'])
        ->where('updated_at', '<', $cutoff)
        ->whereNotNull('file_path')
        ->chunkById(100, function ($batches) {
            foreach ($batches as $batch) {
                if (! \Illuminate\Support\Facades\Storage::disk('local')->delete($batch->file_path)) {
                    continue;
                }
                DB::transaction(function () use ($batch) {
                    $batch->rows()->delete();
                    $batch->update(['file_path' => null]);
                });
            }
        });
})->purpose('Expire private catalogue workbook files and row previews while retaining import summaries');

\Illuminate\Support\Facades\Schedule::command('catalogue:prune-imports')->daily()->withoutOverlapping();

Artisan::command('procurement:tick', function (\App\Services\ProcurementReminders $reminders) {
    $reminders->tick();
})->purpose('Process vendor notifications and pending WhatsApp retries');

\Illuminate\Support\Facades\Schedule::command('procurement:tick')->everyMinute()->withoutOverlapping(15);

Artisan::command('payments:reconcile', function (\App\Services\SubscriptionCheckoutService $checkout) {
    $this->info($checkout->reconcile().' pending payments checked.');
})->purpose('Confirm payments whose customer or gateway notification never came back');

\Illuminate\Support\Facades\Schedule::command('payments:reconcile')->everyFiveMinutes()->withoutOverlapping(15);
