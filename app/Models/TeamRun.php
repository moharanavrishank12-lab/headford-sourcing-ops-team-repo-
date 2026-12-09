<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TeamRun extends Model
{
    protected $fillable = ['team', 'summary', 'needs_jiten', 'numbers'];
    protected $casts = ['numbers' => 'array'];
}
