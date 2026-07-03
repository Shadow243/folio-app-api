<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\InvitationStatus;
use App\Enums\ParticipantRole;
use App\Traits\HasUuid;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'conversation_id', 'user_id', 'role', 'invitation_status',
    'invited_by', 'invited_at', 'joined_at', 'left_at', 'last_read_at',
])]
class ConversationParticipant extends Model
{
    use HasUuid;

    protected function casts(): array
    {
        return [
            'role' => ParticipantRole::class,
            'invitation_status' => InvitationStatus::class,
            'invited_at' => 'datetime',
            'joined_at' => 'datetime',
            'left_at' => 'datetime',
            'last_read_at' => 'datetime',
        ];
    }

    public function conversation(): BelongsTo
    {
        return $this->belongsTo(Conversation::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function invitedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'invited_by');
    }
}
