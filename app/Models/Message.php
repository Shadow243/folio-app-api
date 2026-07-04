<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\MessageType;
use App\Traits\HasUuid;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'conversation_id', 'sender_id', 'type', 'body',
    'poll_id', 'reply_to_message_id', 'metadata', 'edited_at',
])]
class Message extends Model
{
    use HasUuid, SoftDeletes;

    /**
     * Précision microseconde : plusieurs messages peuvent partager la même seconde
     * (rafale dans un groupe) ; la pagination par curseur a besoin de les départager.
     */
    protected $dateFormat = 'Y-m-d H:i:s.u';

    protected function casts(): array
    {
        return [
            'type' => MessageType::class,
            'metadata' => 'array',
            'edited_at' => 'datetime',
        ];
    }

    public function conversation(): BelongsTo
    {
        return $this->belongsTo(Conversation::class);
    }

    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sender_id');
    }

    public function poll(): BelongsTo
    {
        return $this->belongsTo(Poll::class);
    }

    public function reactions(): HasMany
    {
        return $this->hasMany(MessageReaction::class);
    }

    public function replyTo(): BelongsTo
    {
        return $this->belongsTo(Message::class, 'reply_to_message_id');
    }

    public function deletions(): HasMany
    {
        return $this->hasMany(MessageDeletion::class);
    }
}
