<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AdvisorConversation extends Model
{
    protected $fillable = ['user_id'];

    public function messages(): HasMany
    {
        return $this->hasMany(AdvisorMessage::class, 'conversation_id');
    }
}
