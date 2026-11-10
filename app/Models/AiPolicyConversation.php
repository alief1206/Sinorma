<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AiPolicyConversation extends Model
{
    use HasFactory;

    protected $table = 'ai_policy_conversations';
    protected $guarded = ['id'];

    protected $casts = [
        'intent' => 'array',
        'response_data' => 'array',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
