<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ChatSession extends Model
{
    use HasFactory;

    protected $fillable = [
        'session_uuid',
        'current_state',
        'meta',
    ];

    protected $casts = [
        'meta' => 'array',
    ];
    

    public function updateState(string $state, array $meta = []): void
    {
        $this->current_state = $state;
        $this->meta = array_merge($this->meta ?? [], $meta);
        $this->save();
    }
}
