<?php

namespace Paymenter\Extensions\Others\BloxentStatus\Models;

use Illuminate\Database\Eloquent\Model;

/** All looks at one part on one day. */
class Day extends Model
{
    public $timestamps = false;

    protected $table = 'ext_bloxent_status_days';

    protected $guarded = [];

    protected $casts = ['checks' => 'integer', 'up' => 'integer', 'ms' => 'integer'];
}
