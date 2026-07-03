<?php

declare(strict_types=1);

use App\Models\ConversationParticipant;
use App\Models\User;
use App\Notifications\ConversationInvitedNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

it('marks an invitation as invited and notifies the invitee', function () {
    Notification::fake();

    $owner = User::factory()->create();
    $invitee = User::factory()->create();
    Sanctum::actingAs($owner, ['*']);

    $conversationId = $this->postJson('/api/v1/conversations', [
        'type' => 'group',
        'title' => 'Groupe',
        'participant_ids' => [$invitee->id],
    ])->json('id');

    $this->assertDatabaseHas('conversation_participants', [
        'conversation_id' => $conversationId,
        'user_id' => $invitee->id,
        'invitation_status' => 'invited',
    ]);

    Notification::assertSentTo($invitee, ConversationInvitedNotification::class);
});

it('lets the invitee accept their own invitation', function () {
    $owner = User::factory()->create();
    $invitee = User::factory()->create();
    Sanctum::actingAs($owner, ['*']);

    $conversationId = $this->postJson('/api/v1/conversations', [
        'type' => 'group',
        'title' => 'Groupe',
        'participant_ids' => [$invitee->id],
    ])->json('id');

    $participant = ConversationParticipant::where('conversation_id', $conversationId)
        ->where('user_id', $invitee->id)
        ->first();

    Sanctum::actingAs($invitee, ['*']);
    $response = $this->postJson("/api/v1/conversation-participants/{$participant->id}/accept");

    $response->assertOk();
    $response->assertJsonPath('invitation_status', 'active');

    $this->assertDatabaseHas('conversation_participants', [
        'id' => $participant->id,
        'invitation_status' => 'active',
    ]);
});

it('lets the invitee decline their own invitation and forbids others from accepting it', function () {
    $owner = User::factory()->create();
    $invitee = User::factory()->create();
    $stranger = User::factory()->create();
    Sanctum::actingAs($owner, ['*']);

    $conversationId = $this->postJson('/api/v1/conversations', [
        'type' => 'group',
        'title' => 'Groupe',
        'participant_ids' => [$invitee->id],
    ])->json('id');

    $participant = ConversationParticipant::where('conversation_id', $conversationId)
        ->where('user_id', $invitee->id)
        ->first();

    Sanctum::actingAs($stranger, ['*']);
    $this->postJson("/api/v1/conversation-participants/{$participant->id}/accept")->assertStatus(403);

    Sanctum::actingAs($invitee, ['*']);
    $this->postJson("/api/v1/conversation-participants/{$participant->id}/decline")
        ->assertJsonPath('invitation_status', 'left');
});
