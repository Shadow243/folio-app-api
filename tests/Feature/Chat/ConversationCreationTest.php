<?php

declare(strict_types=1);

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

it('creates a direct conversation and dedupes it on repeat', function () {
    $creator = User::factory()->create();
    $other = User::factory()->create();
    Sanctum::actingAs($creator, ['*']);

    $first = $this->postJson('/api/v1/conversations', [
        'type' => 'direct',
        'participant_ids' => [$other->id],
    ]);
    $first->assertCreated();

    $second = $this->postJson('/api/v1/conversations', [
        'type' => 'direct',
        'participant_ids' => [$other->id],
    ]);
    $second->assertCreated();

    expect($second->json('id'))->toBe($first->json('id'));
    $this->assertDatabaseCount('conversations', 1);
});

it('requires a title for group conversations', function () {
    $creator = User::factory()->create();
    $member = User::factory()->create();
    Sanctum::actingAs($creator, ['*']);

    $this->postJson('/api/v1/conversations', [
        'type' => 'group',
        'participant_ids' => [$member->id],
    ])->assertStatus(422);
});

it('creates a group conversation with the creator active and invitees pending', function () {
    $creator = User::factory()->create();
    $memberA = User::factory()->create();
    Sanctum::actingAs($creator, ['*']);

    $response = $this->postJson('/api/v1/conversations', [
        'type' => 'group',
        'title' => 'Projet vacances',
        'participant_ids' => [$memberA->id],
    ]);

    $response->assertCreated();
    $response->assertJsonPath('title', 'Projet vacances');

    $conversationId = $response->json('id');

    $this->assertDatabaseHas('conversation_participants', [
        'conversation_id' => $conversationId,
        'user_id' => $creator->id,
        'role' => 'owner',
        'invitation_status' => 'active',
    ]);

    $this->assertDatabaseHas('conversation_participants', [
        'conversation_id' => $conversationId,
        'user_id' => $memberA->id,
        'invitation_status' => 'invited',
    ]);
});

it('denies access to a conversation for a non participant', function () {
    $creator = User::factory()->create();
    $other = User::factory()->create();
    $stranger = User::factory()->create();

    Sanctum::actingAs($creator, ['*']);
    $conversationId = $this->postJson('/api/v1/conversations', [
        'type' => 'direct',
        'participant_ids' => [$other->id],
    ])->json('id');

    Sanctum::actingAs($stranger, ['*']);
    $this->getJson("/api/v1/conversations/{$conversationId}")->assertStatus(403);
});
