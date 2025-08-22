<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\User;

class Chat extends Model
{
    use HasFactory;

    protected $fillable = [
        'owner_id',
        'title',
        'icon',
        'type',
        'last_message',
    ];
    /**
     * Get the owner of the chat
     */
    public function owner()
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    /**
     * Get all members as a collection
     */
    public function members()
    {
        return $this->hasMany(ChatMembers::class);
    }

    public function unreadMessages(){
        return $this->hasMany(UnreadMessage::class);
    }
}
