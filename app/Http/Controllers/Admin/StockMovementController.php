<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\StockMovement;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class StockMovementController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate([
            'bucket' => ['nullable', Rule::in(['saleable', 'blocked'])],
            'q' => 'nullable|string|max:80',
        ]);
        $movements = StockMovement::with(['product:id,name,sku', 'location.warehouse:id,code', 'user:id,name', 'reference'])
            ->when($filters['bucket'] ?? null, fn ($q, $bucket) => $q->where('bucket', $bucket))
            ->when(isset($filters['q']) && trim($filters['q']) !== '', fn ($q) => $q->whereHas('product', fn ($p) => $p
                ->where('sku', 'like', '%'.trim($filters['q']).'%')->orWhere('name', 'like', '%'.trim($filters['q']).'%')))
            ->latest('id')->paginate(30)->withQueryString();

        return view('admin.inventory.movements', compact('movements', 'filters'));
    }
}
