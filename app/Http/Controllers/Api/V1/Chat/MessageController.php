<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Chat;

use App\Actions\Chat\DeleteMessageAction;
use App\Actions\Chat\DeleteMessageForMeAction;
use App\Actions\Chat\EditMessageAction;
use App\Actions\Chat\ListMessagesAction;
use App\Actions\Chat\ReactToMessageAction;
use App\Actions\Chat\SendMessageAction;
use App\Actions\Chat\UnreactToMessageAction;
use App\Http\Controllers\Controller;
use App\Http\Resources\Chat\MessageResource;
use App\Models\Conversation;
use App\Models\Message;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class MessageController extends Controller
{
    public function index(Request $request, Conversation $conversation, ListMessagesAction $action): AnonymousResourceCollection
    {
        $limit = (int) $request->integer('limit', 30);
        $beforeId = $request->string('before')->value() ?: null;

        $messages = $action->execute($request->user(), $conversation, $beforeId, $limit);

        return MessageResource::collection($messages);
    }

    public function store(Request $request, Conversation $conversation, SendMessageAction $action): JsonResponse
    {
        $data = $request->validate([
            'type' => ['sometimes', 'in:text,poll,attachment,share'],
            'body' => ['required_if:type,text', 'nullable', 'string', 'max:4000'],
            'reply_to_message_id' => ['sometimes', 'nullable', 'uuid'],

            'poll' => ['required_if:type,poll', 'array'],
            'poll.question' => ['required_if:type,poll', 'string', 'max:255'],
            'poll.options' => ['required_if:type,poll', 'array', 'min:2'],
            'poll.options.*' => ['string', 'max:150'],
            'poll.allow_multiple' => ['sometimes', 'boolean'],

            'attachment' => ['required_if:type,attachment', 'array'],
            'attachment.kind' => ['required_if:type,attachment', 'in:image,document'],
            'attachment.data' => ['required_if:type,attachment', 'string'],
            'attachment.filename' => ['required_if:type,attachment', 'string', 'max:255'],

            'share' => ['required_if:type,share', 'array'],
            'share.shareable_type' => ['required_if:type,share', 'in:contribution_group,project'],
            'share.shareable_id' => ['required_if:type,share', 'uuid'],
        ]);

        $message = $action->execute($request->user(), $conversation, $data);

        return response()->json(new MessageResource($message), 201);
    }

    public function update(Request $request, Conversation $conversation, Message $message, EditMessageAction $action): JsonResponse
    {
        $data = $request->validate(['body' => ['required', 'string', 'max:4000']]);

        $message = $action->execute($request->user(), $message, $data['body']);

        return response()->json(new MessageResource($message));
    }

    public function destroy(Request $request, Conversation $conversation, Message $message, DeleteMessageAction $action): JsonResponse
    {
        $action->execute($request->user(), $message);

        return response()->json(null, 204);
    }

    public function destroyForMe(Request $request, Conversation $conversation, Message $message, DeleteMessageForMeAction $action): JsonResponse
    {
        $action->execute($request->user(), $message);

        return response()->json(null, 204);
    }

    public function react(Request $request, Conversation $conversation, Message $message, ReactToMessageAction $action): JsonResponse
    {
        $data = $request->validate(['emoji' => ['required', 'string']]);

        $reaction = $action->execute($request->user(), $message, $data['emoji']);

        return response()->json($reaction, 201);
    }

    public function unreact(Request $request, Conversation $conversation, Message $message, UnreactToMessageAction $action): JsonResponse
    {
        $action->execute($request->user(), $message);

        return response()->json(null, 204);
    }
}
