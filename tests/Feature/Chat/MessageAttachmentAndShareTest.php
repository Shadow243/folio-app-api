<?php

declare(strict_types=1);

use App\Models\ContributionGroup;
use App\Models\Organisation;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

const TINY_PNG_BASE64 = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=';

it('sends an image attachment and stores it on the public disk', function () {
    Storage::fake('public');

    $sender = User::factory()->create();
    $recipient = User::factory()->create();
    Sanctum::actingAs($sender, ['*']);

    $conversationId = $this->postJson('/api/v1/conversations', [
        'type' => 'direct',
        'participant_ids' => [$recipient->id],
    ])->json('id');

    $response = $this->postJson("/api/v1/conversations/{$conversationId}/messages", [
        'type' => 'attachment',
        'attachment' => [
            'kind' => 'image',
            'data' => 'data:image/png;base64,'.TINY_PNG_BASE64,
            'filename' => 'photo.png',
        ],
    ]);

    $response->assertCreated();
    $response->assertJsonPath('attachment.kind', 'image');
    $response->assertJsonPath('attachment.filename', 'photo.png');
    expect($response->json('attachment.url'))->toContain('chat-attachments');

    $this->assertDatabaseHas('messages', [
        'conversation_id' => $conversationId,
        'type' => 'attachment',
    ]);

    expect(Storage::disk('public')->allFiles("chat-attachments/{$conversationId}"))->toHaveCount(1);
});

it('rejects an attachment from a non participant', function () {
    Storage::fake('public');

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
        'type' => 'attachment',
        'attachment' => [
            'kind' => 'image',
            'data' => 'data:image/png;base64,'.TINY_PNG_BASE64,
            'filename' => 'photo.png',
        ],
    ])->assertStatus(403);
});

it('shares a contribution group as a message with a denormalized snapshot', function () {
    $sender = User::factory()->create();
    $recipient = User::factory()->create();
    Sanctum::actingAs($sender, ['*']);

    $organisation = Organisation::factory()->create(['created_by' => $sender->id]);
    $organisation->users()->attach($sender->id, ['role' => 'admin', 'joined_at' => now()]);
    $group = ContributionGroup::create([
        'organisation_id' => $organisation->id,
        'name' => 'Tontine du mois',
        'type' => 'tontine',
        'amount' => 10000,
        'currency' => 'XAF',
        'period' => 'monthly',
        'created_by' => $sender->id,
    ]);

    $conversationId = $this->postJson('/api/v1/conversations', [
        'type' => 'direct',
        'participant_ids' => [$recipient->id],
    ])->json('id');

    $response = $this->postJson("/api/v1/conversations/{$conversationId}/messages", [
        'type' => 'share',
        'share' => ['shareable_type' => 'contribution_group', 'shareable_id' => $group->id],
    ]);

    $response->assertCreated();
    $response->assertJsonPath('share.shareable_type', 'contribution_group');
    $response->assertJsonPath('share.name', 'Tontine du mois');
    $response->assertJsonPath('share.amount', 10000);
});

it('forbids sharing an entity from an organisation the sender does not belong to', function () {
    $owner = User::factory()->create();
    $sender = User::factory()->create();
    $recipient = User::factory()->create();
    Sanctum::actingAs($owner, ['*']);

    $organisation = Organisation::factory()->create(['created_by' => $owner->id]);
    $organisation->users()->attach($owner->id, ['role' => 'admin', 'joined_at' => now()]);
    $project = Project::create([
        'organisation_id' => $organisation->id,
        'name' => 'Voyage',
        'target_amount' => 500000,
        'currency' => 'XAF',
        'created_by' => $owner->id,
    ]);

    Sanctum::actingAs($sender, ['*']);
    $conversationId = $this->postJson('/api/v1/conversations', [
        'type' => 'direct',
        'participant_ids' => [$recipient->id],
    ])->json('id');

    $this->postJson("/api/v1/conversations/{$conversationId}/messages", [
        'type' => 'share',
        'share' => ['shareable_type' => 'project', 'shareable_id' => $project->id],
    ])->assertStatus(403);
});
