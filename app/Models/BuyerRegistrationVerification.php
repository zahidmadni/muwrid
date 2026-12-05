<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BuyerRegistrationVerification extends Model
{
    protected $primaryKey = 'user_id';

    public $incrementing = false;

    public $timestamps = false;

    protected $guarded = [];

    protected $hidden = ['nonce', 'code_digest', 'local_code'];

    protected function casts(): array
    {
        return [
            'local_code' => 'encrypted', 'expires_at' => 'immutable_datetime', 'sent_at' => 'immutable_datetime',
            'send_window_at' => 'immutable_datetime', 'attempt_window_at' => 'immutable_datetime',
        ];
    }
}
