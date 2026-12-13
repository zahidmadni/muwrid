<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Admin\FulfilmentController;
use App\Models\Order;
use Illuminate\Http\Request;

/** The buyer's own copy of the proforma invoice. */
class BuyerOrderDocumentController extends Controller
{
    public function proforma(Request $request, Order $order)
    {
        abort_unless($order->company_id === $request->user()->company_id, 404);
        abort_unless(in_array($order->status, ['approved', 'processing', 'shipped', 'delivered'], true), 404);

        return FulfilmentController::document($order, 'proforma');
    }
}
