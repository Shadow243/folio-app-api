<?php

declare(strict_types=1);

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

it('paginates messages by cursor without duplicates or gaps', function () {
    $sender = User::factory()->create();
    $recipient = User::factory()->create();
    Sanctum::actingAs($sender, ['*']);

    $conversationId = $this->postJson('/api/v1/conversations', [
        'type' => 'direct',
        'participant_ids' => [$recipient->id],
    ])->json('id');

    foreach (range(1, 7) as $i) {
        $this->postJson("/api/v1/conversations/{$conversationId}/messages", ['body' => "Message {$i}"])
            ->assertCreated();
    }

    $firstPage = $this->getJson("/api/v1/conversations/{$conversationId}/messages?limit=3")->assertOk();
    $firstBodies = collect($firstPage->json('data'))->pluck('body')->all();

    expect($firstBodies)->toBe(['Message 5', 'Message 6', 'Message 7']);

    $oldestIdOnFirstPage = $firstPage->json('data.0.id');

    $secondPage = $this->getJson("/api/v1/conversations/{$conversationId}/messages?limit=3&before={$oldestIdOnFirstPage}")->assertOk();
    $secondBodies = collect($secondPage->json('data'))->pluck('body')->all();

    expect($secondBodies)->toBe(['Message 2', 'Message 3', 'Message 4']);
    expect(array_intersect($firstBodies, $secondBodies))->toBe([]);
});
