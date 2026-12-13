<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PickingLine extends Model
{
    protected $guarded = ['id'];

    public function task()
    {
        return $this->belongsTo(PickingTask::class, 'picking_task_id');
    }

    public function item()
    {
        return $this->belongsTo(OrderItem::class, 'order_item_id');
    }

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function location()
    {
        return $this->belongsTo(WarehouseLocation::class, 'warehouse_location_id');
    }
}
