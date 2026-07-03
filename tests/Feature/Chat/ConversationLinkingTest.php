<?php

declare(strict_types=1);

use App\Models\ContributionGroup;
use App\Models\ConversationParticipant;
use App\Models\Organisation;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

function createGroupConversation(User $owner, User $member): string
{
    Sanctum::actingAs($owner, ['*']);

    return test()->postJson('/api/v1/conversations', [
        'type' => 'group',
        'title' => 'Coordination',
        'participant_ids' => [$member->id],
    ])->json('id');
}

it('lets the owner link a conversation to a contribution group', function () {
    $owner = User::factory()->create();
    $member = User::factory()->create();
    Sanctum::actingAs($owner, ['*']);
    $organisation = Organisation::factory()->create(['created_by' => $owner->id]);
    $group = ContributionGroup::create([
        'organisation_id' => $organisation->id,
        'name' => 'Tontine du mois',
        'type' => 'tontine',
        'amount' => 10000,
        'currency' => 'XAF',
        'period' => 'monthly',
        'created_by' => $owner->id,
    ]);

    $conversationId = createGroupConversation($owner, $member);

    Sanctum::actingAs($owner, ['*']);
    $response = test()->patchJson("/api/v1/conversations/{$conversationId}", [
        'contribution_group_id' => $group->id,
    ]);

    $response->assertOk();
    $response->assertJsonPath('contribution_group.id', $group->id);
});

it('lets the owner link a conversation to a project and later unlink it', function () {
    $owner = User::factory()->create();
    $member = User::factory()->create();
    Sanctum::actingAs($owner, ['*']);
    $organisation = Organisation::factory()->create(['created_by' => $owner->id]);
    $project = Project::create([
        'organisation_id' => $organisation->id,
        'name' => 'Voyage',
        'target_amount' => 500000,
        'currency' => 'XAF',
        'created_by' => $owner->id,
    ]);

    $conversationId = createGroupConversation($owner, $member);

    Sanctum::actingAs($owner, ['*']);
    test()->patchJson("/api/v1/conversations/{$conversationId}", ['project_id' => $project->id])
        ->assertJsonPath('project.id', $project->id);

    $unlinked = test()->patchJson("/api/v1/conversations/{$conversationId}", ['unlink' => true]);
    $unlinked->assertJsonPath('project', null);
    $unlinked->assertJsonPath('contribution_group', null);
});

it('forbids a non owner participant from linking the conversation', function () {
    $owner = User::factory()->create();
    $member = User::factory()->create();
    Sanctum::actingAs($owner, ['*']);
    $organisation = Organisation::factory()->create(['created_by' => $owner->id]);
    $project = Project::create([
        'organisation_id' => $organisation->id,
        'name' => 'Voyage',
        'target_amount' => 500000,
        'currency' => 'XAF',
        'created_by' => $owner->id,
    ]);

    $conversationId = createGroupConversation($owner, $member);

    // Le membre invité doit accepter avant de pouvoir agir sur la conversation
    $participantId = ConversationParticipant::where('conversation_id', $conversationId)
        ->where('user_id', $member->id)
        ->value('id');

    Sanctum::actingAs($member, ['*']);
    test()->postJson("/api/v1/conversation-participants/{$participantId}/accept")->assertOk();

    test()->patchJson("/api/v1/conversations/{$conversationId}", ['project_id' => $project->id])
        ->assertStatus(403);
});
