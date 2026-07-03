<?php

declare(strict_types=1);

use App\Events\Chat\MessageSent;
use App\Models\Conversation;
use App\Models\User;
use App\Services\ExpoPushService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

it('sends a text message, updates last_message_at, and dispatches MessageSent', function () {
    Event::fake([MessageSent::class]);

    $sender = User::factory()->create();
    $recipient = User::factory()->create();
    Sanctum::actingAs($sender, ['*']);

    $conversationId = $this->postJson('/api/v1/conversations', [
        'type' => 'direct',
        'participant_ids' => [$recipient->id],
    ])->json('id');

    $response = $this->postJson("/api/v1/conversations/{$conversationId}/messages", [
        'body' => 'Salut !',
    ]);

    $response->assertCreated();
    $response->assertJsonPath('body', 'Salut !');

    $this->assertDatabaseHas('messages', [
        'conversation_id' => $conversationId,
        'sender_id' => $sender->id,
        'body' => 'Salut !',
    ]);

    expect(Conversation::find($conversationId)->last_message_at)->not->toBeNull();

    Event::assertDispatched(MessageSent::class, fn (MessageSent $event) => $event->message->body === 'Salut !');
});

it('notifies active participants except the sender via push', function () {
    $sender = User::factory()->create();
    $recipient = User::factory()->create();
    Sanctum::actingAs($sender, ['*']);

    $conversationId = $this->postJson('/api/v1/conversations', [
        'type' => 'direct',
        'participant_ids' => [$recipient->id],
    ])->json('id');

    $this->mock(ExpoPushService::class, function ($mock) use ($recipient, $sender) {
        $mock->shouldReceive('sendToUsers')
            ->once()
            ->withArgs(function ($recipients) use ($recipient, $sender) {
                return $recipients->pluck('id')->all() === [$recipient->id]
                    && ! $recipients->contains('id', $sender->id);
            });
    });

    $this->postJson("/api/v1/conversations/{$conversationId}/messages", [
        'body' => 'Salut !',
    ])->assertCreated();
});

it('rejects a message from a non participant', function () {
    $sender = User::factory()->create();
    $recipient = User::factory()->create();
    $stranger = User::factory()->create();
    Sanctum::actingAs($sender, ['*']);

    $conversationId = $this->postJson('/api/v1/conversations', [
        'type' => 'direct',
        'participant_ids' => [$recipient->id],
    ])->json('id');

    Sanctum::actingAs($stranger, ['*']);
    $this->postJson("/api/v1/conversations/{$conversationId}/messages", [
        'body' => 'Intrus',
    ])->assertStatus(403);
});
