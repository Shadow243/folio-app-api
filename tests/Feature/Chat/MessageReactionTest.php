<?php

declare(strict_types=1);

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

function sendChatMessage(User $sender, string $conversationId, string $body = 'Salut'): string
{
    Sanctum::actingAs($sender, ['*']);

    return test()->postJson("/api/v1/conversations/{$conversationId}/messages", ['body' => $body])
        ->json('id');
}

it('reacts to a message and replaces a previous reaction from the same user', function () {
    $sender = User::factory()->create();
    $recipient = User::factory()->create();
    Sanctum::actingAs($sender, ['*']);

    $conversationId = $this->postJson('/api/v1/conversations', [
        'type' => 'direct',
        'participant_ids' => [$recipient->id],
    ])->json('id');

    $messageId = sendChatMessage($sender, $conversationId);

    Sanctum::actingAs($recipient, ['*']);
    $this->postJson("/api/v1/conversations/{$conversationId}/messages/{$messageId}/react", ['emoji' => '👍'])
        ->assertCreated();

    $this->assertDatabaseCount('message_reactions', 1);
    $this->assertDatabaseHas('message_reactions', ['message_id' => $messageId, 'emoji' => '👍']);

    // Réagir à nouveau avec un autre emoji remplace la réaction précédente
    $this->postJson("/api/v1/conversations/{$conversationId}/messages/{$messageId}/react", ['emoji' => '❤️'])
        ->assertCreated();

    $this->assertDatabaseCount('message_reactions', 1);
    $this->assertDatabaseHas('message_reactions', ['message_id' => $messageId, 'emoji' => '❤️']);
});

it('removes a reaction on unreact', function () {
    $sender = User::factory()->create();
    $recipient = User::factory()->create();
    Sanctum::actingAs($sender, ['*']);

    $conversationId = $this->postJson('/api/v1/conversations', [
        'type' => 'direct',
        'participant_ids' => [$recipient->id],
    ])->json('id');

    $messageId = sendChatMessage($sender, $conversationId);

    Sanctum::actingAs($recipient, ['*']);
    $this->postJson("/api/v1/conversations/{$conversationId}/messages/{$messageId}/react", ['emoji' => '👍'])
        ->assertCreated();

    $this->deleteJson("/api/v1/conversations/{$conversationId}/messages/{$messageId}/react")
        ->assertStatus(204);

    $this->assertDatabaseCount('message_reactions', 0);
});

it('rejects an emoji outside the allowed whitelist', function () {
    $sender = User::factory()->create();
    $recipient = User::factory()->create();
    Sanctum::actingAs($sender, ['*']);

    $conversationId = $this->postJson('/api/v1/conversations', [
        'type' => 'direct',
        'participant_ids' => [$recipient->id],
    ])->json('id');

    $messageId = sendChatMessage($sender, $conversationId);

    $this->postJson("/api/v1/conversations/{$conversationId}/messages/{$messageId}/react", ['emoji' => '🐙'])
        ->assertStatus(422);
});
