<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AdvisorMessage extends Model
{
    protected $attributes = ['status' => 'completed'];

    protected $fillable = ['request_id', 'role', 'content', 'status'];
}
