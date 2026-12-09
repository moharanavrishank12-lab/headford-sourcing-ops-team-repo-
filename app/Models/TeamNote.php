<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TeamNote extends Model
{
    protected $fillable = ['team', 'kind', 'body', 'author', 'sort'];
}
