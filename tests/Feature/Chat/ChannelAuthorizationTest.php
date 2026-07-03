<?php

declare(strict_types=1);

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

/**
 * Le driver "null" (utilisé par défaut en test) n'exécute pas la logique d'autorisation
 * des canaux privés : basculer sur le driver "reverb" (protocole Pusher) juste avant
 * l'appel à /broadcasting/auth pour exercer réellement la closure de routes/channels.php,
 * sans affecter la création de la conversation elle-même (qui déclenche un broadcast
 * ConversationCreated en file d'attente et tenterait sinon une vraie requête réseau).
 *
 * routes/channels.php est chargé une seule fois au boot, sur la connexion par défaut
 * de CE moment-là (le driver "null" en test) : changer `broadcasting.default` après coup
 * fait résoudre une toute nouvelle instance de broadcaster ("reverb"), vierge de tout
 * canal enregistré. Il faut donc recharger routes/channels.php pour enregistrer les
 * canaux sur cette nouvelle instance.
 */
function useRealBroadcastAuth(): void
{
    config(['broadcasting.default' => 'reverb']);
    require base_path('routes/channels.php');
}

it('authorizes an active participant to subscribe to the conversation channel', function () {
    $owner = User::factory()->create();
    $member = User::factory()->create();
    Sanctum::actingAs($owner, ['*']);

    $conversationId = $this->postJson('/api/v1/conversations', [
        'type' => 'direct',
        'participant_ids' => [$member->id],
    ])->json('id');

    Sanctum::actingAs($owner, ['*']);
    useRealBroadcastAuth();
    $response = $this->postJson('/api/broadcasting/auth', [
        'channel_name' => "private-conversation.{$conversationId}",
        'socket_id' => '123.456',
    ]);

    $response->assertOk();
});

it('denies a non participant from subscribing to the conversation channel', function () {
    $owner = User::factory()->create();
    $member = User::factory()->create();
    $stranger = User::factory()->create();
    Sanctum::actingAs($owner, ['*']);

    $conversationId = $this->postJson('/api/v1/conversations', [
        'type' => 'direct',
        'participant_ids' => [$member->id],
    ])->json('id');

    Sanctum::actingAs($stranger, ['*']);
    useRealBroadcastAuth();
    $response = $this->postJson('/api/broadcasting/auth', [
        'channel_name' => "private-conversation.{$conversationId}",
        'socket_id' => '123.456',
    ]);

    $response->assertStatus(403);
});

it('denies an invited-but-not-active participant from subscribing', function () {
    $owner = User::factory()->create();
    $invitee = User::factory()->create();
    Sanctum::actingAs($owner, ['*']);

    $conversationId = $this->postJson('/api/v1/conversations', [
        'type' => 'group',
        'title' => 'Groupe',
        'participant_ids' => [$invitee->id],
    ])->json('id');

    Sanctum::actingAs($invitee, ['*']);
    useRealBroadcastAuth();
    $response = $this->postJson('/api/broadcasting/auth', [
        'channel_name' => "private-conversation.{$conversationId}",
        'socket_id' => '123.456',
    ]);

    $response->assertStatus(403);
});
