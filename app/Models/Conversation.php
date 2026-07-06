<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Conversation extends Model
{
    protected $fillable = ['title'];

    /**
     * @return HasMany<Message>
     */
    public function messages()
    {
        return $this->hasMany(Message::class);
    }
}
