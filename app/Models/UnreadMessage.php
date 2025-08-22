<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class UnreadMessage extends Model
{
    use HasFactory;

    protected $fillable = [
        'chat_id',
        'message_id',
        'user_id',
    ];
}
