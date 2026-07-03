<?php

declare(strict_types=1);

use App\Models\ConversationParticipant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

/** @return array{message_id: string, options: array<string, string>} */
function createPollMessage(User $sender, string $conversationId, bool $allowMultiple = false): array
{
    Sanctum::actingAs($sender, ['*']);

    $response = test()->postJson("/api/v1/conversations/{$conversationId}/messages", [
        'type' => 'poll',
        'poll' => [
            'question' => 'On mange où ?',
            'options' => ['Pizza', 'Sushi', 'Burger'],
            'allow_multiple' => $allowMultiple,
        ],
    ]);

    return [
        'message_id' => $response->json('id'),
        'options' => collect($response->json('poll.options'))->pluck('id', 'label')->all(),
    ];
}

it('lets a single choice poll voter swap their vote to another option', function () {
    $owner = User::factory()->create();
    $voter = User::factory()->create();
    Sanctum::actingAs($owner, ['*']);

    $conversationId = $this->postJson('/api/v1/conversations', [
        'type' => 'direct',
        'participant_ids' => [$voter->id],
    ])->json('id');

    $poll = createPollMessage($owner, $conversationId);

    Sanctum::actingAs($voter, ['*']);
    $this->postJson("/api/v1/conversations/{$conversationId}/messages/{$poll['message_id']}/poll/vote", [
        'option_ids' => [$poll['options']['Pizza']],
    ])->assertOk();

    $this->assertDatabaseCount('poll_votes', 1);

    // Changer d'avis : voter pour Sushi supprime le vote précédent
    $this->postJson("/api/v1/conversations/{$conversationId}/messages/{$poll['message_id']}/poll/vote", [
        'option_ids' => [$poll['options']['Sushi']],
    ])->assertOk();

    $this->assertDatabaseCount('poll_votes', 1);
    $this->assertDatabaseHas('poll_votes', ['poll_option_id' => $poll['options']['Sushi'], 'user_id' => $voter->id]);
});

it('allows multiple selections for a multi-choice poll', function () {
    $owner = User::factory()->create();
    $voter = User::factory()->create();
    Sanctum::actingAs($owner, ['*']);

    $conversationId = $this->postJson('/api/v1/conversations', [
        'type' => 'direct',
        'participant_ids' => [$voter->id],
    ])->json('id');

    $poll = createPollMessage($owner, $conversationId, allowMultiple: true);

    Sanctum::actingAs($voter, ['*']);
    $this->postJson("/api/v1/conversations/{$conversationId}/messages/{$poll['message_id']}/poll/vote", [
        'option_ids' => [$poll['options']['Pizza'], $poll['options']['Sushi']],
    ])->assertOk();

    $this->assertDatabaseCount('poll_votes', 2);
});

it('is idempotent when voting twice for the same option', function () {
    $owner = User::factory()->create();
    $voter = User::factory()->create();
    Sanctum::actingAs($owner, ['*']);

    $conversationId = $this->postJson('/api/v1/conversations', [
        'type' => 'direct',
        'participant_ids' => [$voter->id],
    ])->json('id');

    $poll = createPollMessage($owner, $conversationId);

    Sanctum::actingAs($voter, ['*']);
    $this->postJson("/api/v1/conversations/{$conversationId}/messages/{$poll['message_id']}/poll/vote", [
        'option_ids' => [$poll['options']['Pizza']],
    ])->assertOk();

    $this->postJson("/api/v1/conversations/{$conversationId}/messages/{$poll['message_id']}/poll/vote", [
        'option_ids' => [$poll['options']['Pizza']],
    ])->assertOk();

    $this->assertDatabaseCount('poll_votes', 1);
});

it('rejects votes once the poll is closed and lets only the creator close it', function () {
    $owner = User::factory()->create();
    $voter = User::factory()->create();
    Sanctum::actingAs($owner, ['*']);

    $conversationId = $this->postJson('/api/v1/conversations', [
        'type' => 'direct',
        'participant_ids' => [$voter->id],
    ])->json('id');

    $poll = createPollMessage($owner, $conversationId);

    Sanctum::actingAs($voter, ['*']);
    $this->postJson("/api/v1/conversations/{$conversationId}/messages/{$poll['message_id']}/poll/close")
        ->assertStatus(403);

    Sanctum::actingAs($owner, ['*']);
    $this->postJson("/api/v1/conversations/{$conversationId}/messages/{$poll['message_id']}/poll/close")
        ->assertOk()
        ->assertJsonPath('is_closed', true);

    Sanctum::actingAs($voter, ['*']);
    $this->postJson("/api/v1/conversations/{$conversationId}/messages/{$poll['message_id']}/poll/vote", [
        'option_ids' => [$poll['options']['Pizza']],
    ])->assertStatus(422);
});

it('tallies votes matching the poll_votes rows exactly', function () {
    $owner = User::factory()->create();
    $voterA = User::factory()->create();
    $voterB = User::factory()->create();
    Sanctum::actingAs($owner, ['*']);

    $conversationId = $this->postJson('/api/v1/conversations', [
        'type' => 'group',
        'title' => 'Sortie',
        'participant_ids' => [$voterA->id, $voterB->id],
    ])->json('id');

    $poll = createPollMessage($owner, $conversationId);

    foreach ([$voterA, $voterB] as $voter) {
        $participant = ConversationParticipant::where('conversation_id', $conversationId)
            ->where('user_id', $voter->id)
            ->first();
        Sanctum::actingAs($voter, ['*']);
        test()->postJson("/api/v1/conversation-participants/{$participant->id}/accept")->assertOk();
        test()->postJson("/api/v1/conversations/{$conversationId}/messages/{$poll['message_id']}/poll/vote", [
            'option_ids' => [$poll['options']['Pizza']],
        ])->assertOk();
    }

    Sanctum::actingAs($owner, ['*']);
    $response = test()->getJson("/api/v1/conversations/{$conversationId}/messages")->assertOk();
    $pollPayload = collect($response->json('data'))->firstWhere('id', $poll['message_id'])['poll'];
    $pizzaOption = collect($pollPayload['options'])->firstWhere('label', 'Pizza');

    expect($pizzaOption['votes_count'])->toBe(2);
    expect($pollPayload['total_votes'])->toBe(2);
});
