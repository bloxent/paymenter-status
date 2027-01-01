<?php

namespace Paymenter\Extensions\Others\BloxentStatus\Models;

use Illuminate\Database\Eloquent\Model;

/** All looks at one part in one hour. */
class Hour extends Model
{
    public $timestamps = false;

    protected $table = 'ext_bloxent_status_hours';

    protected $guarded = [];

    protected $casts = ['hour' => 'datetime', 'checks' => 'integer', 'up' => 'integer', 'ms' => 'integer', 'top' => 'integer'];
}
