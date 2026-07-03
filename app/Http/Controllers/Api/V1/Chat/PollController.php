<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Chat;

use App\Actions\Chat\CastPollVoteAction;
use App\Actions\Chat\ClosePollAction;
use App\Actions\Chat\RetractPollVoteAction;
use App\Http\Controllers\Controller;
use App\Http\Resources\Chat\PollResource;
use App\Models\Conversation;
use App\Models\Message;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PollController extends Controller
{
    public function vote(Request $request, Conversation $conversation, Message $message, CastPollVoteAction $action): JsonResponse
    {
        $data = $request->validate([
            'option_ids' => ['required', 'array', 'min:1'],
            'option_ids.*' => ['uuid'],
        ]);

        $message->loadMissing('poll');
        abort_if($message->poll === null, 404, 'Ce message ne contient pas de sondage.');

        $poll = $action->execute($request->user(), $message->poll, $data['option_ids']);

        return response()->json(new PollResource($poll));
    }

    public function retractVote(Request $request, Conversation $conversation, Message $message, RetractPollVoteAction $action): JsonResponse
    {
        $message->loadMissing('poll');
        abort_if($message->poll === null, 404, 'Ce message ne contient pas de sondage.');

        $poll = $action->execute($request->user(), $message->poll);

        return response()->json(new PollResource($poll));
    }

    public function close(Request $request, Conversation $conversation, Message $message, ClosePollAction $action): JsonResponse
    {
        $message->loadMissing('poll');
        abort_if($message->poll === null, 404, 'Ce message ne contient pas de sondage.');

        $poll = $action->execute($request->user(), $message->poll);

        return response()->json(new PollResource($poll));
    }
}
