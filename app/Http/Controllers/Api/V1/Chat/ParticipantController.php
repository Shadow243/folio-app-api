<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Chat;

use App\Actions\Chat\AcceptInvitationAction;
use App\Actions\Chat\DeclineInvitationAction;
use App\Actions\Chat\InviteParticipantsAction;
use App\Actions\Chat\LeaveConversationAction;
use App\Actions\Chat\ListMyInvitationsAction;
use App\Actions\Chat\ListParticipantsAction;
use App\Actions\Chat\RemoveParticipantAction;
use App\Http\Controllers\Controller;
use App\Http\Resources\Chat\ParticipantResource;
use App\Models\Conversation;
use App\Models\ConversationParticipant;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ParticipantController extends Controller
{
    public function index(Conversation $conversation, ListParticipantsAction $action): AnonymousResourceCollection
    {
        return ParticipantResource::collection($action->execute($conversation));
    }

    public function store(Request $request, Conversation $conversation, InviteParticipantsAction $action): AnonymousResourceCollection
    {
        $data = $request->validate([
            'user_ids' => ['required', 'array', 'min:1'],
            'user_ids.*' => ['uuid', 'exists:users,id'],
        ]);

        $participants = $action->execute($request->user(), $conversation, $data['user_ids']);

        return ParticipantResource::collection($participants);
    }

    public function destroy(Request $request, Conversation $conversation, User $user, RemoveParticipantAction $action): JsonResponse
    {
        $action->execute($request->user(), $conversation, $user);

        return response()->json(null, 204);
    }

    public function leave(Request $request, Conversation $conversation, LeaveConversationAction $action): JsonResponse
    {
        $action->execute($request->user(), $conversation);

        return response()->json(null, 204);
    }

    public function myInvitations(Request $request, ListMyInvitationsAction $action): AnonymousResourceCollection
    {
        return ParticipantResource::collection($action->execute($request->user()));
    }

    public function accept(Request $request, ConversationParticipant $participant, AcceptInvitationAction $action): JsonResponse
    {
        return response()->json(new ParticipantResource($action->execute($request->user(), $participant)));
    }

    public function decline(Request $request, ConversationParticipant $participant, DeclineInvitationAction $action): JsonResponse
    {
        return response()->json(new ParticipantResource($action->execute($request->user(), $participant)));
    }
}
