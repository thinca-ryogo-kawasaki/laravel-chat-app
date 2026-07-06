<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Message extends Model
{
    protected $fillable = ['conversation_id', 'role', 'content'];

    /**
     * @return BelongsTo<Conversation>
     */
    public function conversation()
    {
        return $this->belongsTo(Conversation::class);
    }
}
