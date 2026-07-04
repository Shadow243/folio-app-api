<?php

declare(strict_types=1);

use App\Events\Chat\MessageUpdated;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

function startDirectConversation(User $a, User $b): string
{
    Sanctum::actingAs($a, ['*']);

    return test()->postJson('/api/v1/conversations', [
        'type' => 'direct',
        'participant_ids' => [$b->id],
    ])->json('id');
}

it('replies to a message and exposes a reply preview', function () {
    $sender = User::factory()->create();
    $recipient = User::factory()->create();

    $conversationId = startDirectConversation($sender, $recipient);

    $original = $this->postJson("/api/v1/conversations/{$conversationId}/messages", [
        'body' => 'Message original',
    ])->json();

    $reply = $this->postJson("/api/v1/conversations/{$conversationId}/messages", [
        'body' => 'Ma réponse',
        'reply_to_message_id' => $original['id'],
    ]);

    $reply->assertCreated();
    $reply->assertJsonPath('reply_to.id', $original['id']);
    $reply->assertJsonPath('reply_to.preview', 'Message original');
    $reply->assertJsonPath('reply_to.sender_name', $sender->full_name);
});

it('rejects a reply to a message from another conversation', function () {
    $sender = User::factory()->create();
    $recipient = User::factory()->create();
    $other = User::factory()->create();

    $conversationId = startDirectConversation($sender, $recipient);
    $otherConversationId = startDirectConversation($sender, $other);

    $foreignMessage = $this->postJson("/api/v1/conversations/{$otherConversationId}/messages", [
        'body' => 'Ailleurs',
    ])->json();

    $this->postJson("/api/v1/conversations/{$conversationId}/messages", [
        'body' => 'Réponse invalide',
        'reply_to_message_id' => $foreignMessage['id'],
    ])->assertStatus(422);
});

it('lets the sender edit their own text message and dispatches MessageUpdated', function () {
    Event::fake([MessageUpdated::class]);

    $sender = User::factory()->create();
    $recipient = User::factory()->create();
    $conversationId = startDirectConversation($sender, $recipient);

    $message = $this->postJson("/api/v1/conversations/{$conversationId}/messages", [
        'body' => 'Avant modification',
    ])->json();

    $response = $this->patchJson("/api/v1/conversations/{$conversationId}/messages/{$message['id']}", [
        'body' => 'Après modification',
    ]);

    $response->assertOk();
    $response->assertJsonPath('body', 'Après modification');
    expect($response->json('edited_at'))->not->toBeNull();

    $this->assertDatabaseHas('messages', ['id' => $message['id'], 'body' => 'Après modification']);
    Event::assertDispatched(MessageUpdated::class);
});

it('forbids editing a message sent by someone else', function () {
    $sender = User::factory()->create();
    $recipient = User::factory()->create();
    $conversationId = startDirectConversation($sender, $recipient);

    $message = $this->postJson("/api/v1/conversations/{$conversationId}/messages", [
        'body' => 'Message de sender',
    ])->json();

    Sanctum::actingAs($recipient, ['*']);
    $this->patchJson("/api/v1/conversations/{$conversationId}/messages/{$message['id']}", [
        'body' => 'Piraté',
    ])->assertStatus(403);
});

it('deletes a message for everyone, turning it into a tombstone for all participants', function () {
    $sender = User::factory()->create();
    $recipient = User::factory()->create();
    $conversationId = startDirectConversation($sender, $recipient);

    $message = $this->postJson("/api/v1/conversations/{$conversationId}/messages", [
        'body' => 'À supprimer',
    ])->json();

    $this->deleteJson("/api/v1/conversations/{$conversationId}/messages/{$message['id']}")->assertNoContent();

    Sanctum::actingAs($recipient, ['*']);
    $list = $this->getJson("/api/v1/conversations/{$conversationId}/messages")->json('data');

    $tombstone = collect($list)->firstWhere('id', $message['id']);
    expect($tombstone)->not->toBeNull();
    expect($tombstone['is_deleted'])->toBeTrue();
    expect($tombstone['body'])->toBeNull();
});

it('forbids deleting for everyone a message sent by someone else', function () {
    $sender = User::factory()->create();
    $recipient = User::factory()->create();
    $conversationId = startDirectConversation($sender, $recipient);

    $message = $this->postJson("/api/v1/conversations/{$conversationId}/messages", [
        'body' => 'Protégé',
    ])->json();

    Sanctum::actingAs($recipient, ['*']);
    $this->deleteJson("/api/v1/conversations/{$conversationId}/messages/{$message['id']}")->assertStatus(403);
});

it('deletes a message for me only, without hiding it from the other participant', function () {
    $sender = User::factory()->create();
    $recipient = User::factory()->create();
    $conversationId = startDirectConversation($sender, $recipient);

    $message = $this->postJson("/api/v1/conversations/{$conversationId}/messages", [
        'body' => 'Visible pour un seul',
    ])->json();

    $this->deleteJson("/api/v1/conversations/{$conversationId}/messages/{$message['id']}/mine")->assertNoContent();

    $mineList = $this->getJson("/api/v1/conversations/{$conversationId}/messages")->json('data');
    expect(collect($mineList)->firstWhere('id', $message['id']))->toBeNull();

    Sanctum::actingAs($recipient, ['*']);
    $theirList = $this->getJson("/api/v1/conversations/{$conversationId}/messages")->json('data');
    expect(collect($theirList)->firstWhere('id', $message['id']))->not->toBeNull();
});
