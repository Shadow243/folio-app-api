<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Chat;

use App\Actions\Chat\CreateConversationAction;
use App\Actions\Chat\DeleteConversationAction;
use App\Actions\Chat\ListConversationsAction;
use App\Actions\Chat\MarkConversationReadAction;
use App\Actions\Chat\ShowConversationAction;
use App\Actions\Chat\UpdateConversationAction;
use App\Enums\ConversationType;
use App\Http\Controllers\Controller;
use App\Http\Resources\Chat\ConversationResource;
use App\Models\Conversation;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ConversationController extends Controller
{
    public function index(Request $request, ListConversationsAction $action): AnonymousResourceCollection
    {
        return ConversationResource::collection($action->execute($request->user()));
    }

    public function store(Request $request, CreateConversationAction $action): JsonResponse
    {
        $data = $request->validate([
            'type' => ['required', 'in:'.implode(',', array_column(ConversationType::cases(), 'value'))],
            'title' => ['required_if:type,group', 'nullable', 'string', 'max:150'],
            'avatar' => ['nullable', 'string'],
            'participant_ids' => ['required', 'array', 'min:1'],
            'participant_ids.*' => ['uuid', 'exists:users,id'],
            'contribution_group_id' => ['nullable', 'uuid', 'exists:contribution_groups,id'],
            'project_id' => ['nullable', 'uuid', 'exists:projects,id'],
        ]);

        $conversation = $action->execute($request->user(), $data);

        return response()->json(new ConversationResource($conversation), 201);
    }

    public function show(Request $request, string $conversation, ShowConversationAction $action): JsonResponse
    {
        return response()->json(new ConversationResource($action->execute($request->user(), $conversation)));
    }

    public function update(Request $request, Conversation $conversation, UpdateConversationAction $action): JsonResponse
    {
        $data = $request->validate([
            'title' => ['sometimes', 'nullable', 'string', 'max:150'],
            'avatar' => ['sometimes', 'nullable', 'string'],
            'contribution_group_id' => ['sometimes', 'nullable', 'uuid', 'exists:contribution_groups,id'],
            'project_id' => ['sometimes', 'nullable', 'uuid', 'exists:projects,id'],
            'unlink' => ['sometimes', 'boolean'],
        ]);

        return response()->json(new ConversationResource($action->execute($request->user(), $conversation, $data)));
    }

    public function destroy(Request $request, Conversation $conversation, DeleteConversationAction $action): JsonResponse
    {
        $action->execute($request->user(), $conversation);

        return response()->json(null, 204);
    }

    public function markRead(Request $request, Conversation $conversation, MarkConversationReadAction $action): JsonResponse
    {
        $action->execute($request->user(), $conversation);

        return response()->json(['message' => 'Conversation marquée comme lue.']);
    }
}
