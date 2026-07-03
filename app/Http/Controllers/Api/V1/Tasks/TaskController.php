<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Tasks;

use App\Http\Controllers\Controller;
use App\Models\Organisation;
use App\Models\Task;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TaskController extends Controller
{
    public function index(Request $request, Organisation $organisation): JsonResponse
    {
        $tasks = Task::where('organisation_id', $organisation->id)
            ->when($request->boolean('completed', false), fn ($q) => $q->where('is_completed', true))
            ->when(! $request->boolean('completed', false), fn ($q) => $q->where('is_completed', false))
            ->orderByRaw('is_completed ASC, ISNULL(due_date) ASC, due_date ASC, created_at DESC')
            ->get();

        return response()->json($tasks);
    }

    public function store(Request $request, Organisation $organisation): JsonResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:1000'],
            'priority' => ['nullable', 'in:low,medium,high,urgent'],
            'category' => ['nullable', 'string', 'max:100'],
            'due_date' => ['nullable', 'date'],
            'due_time' => ['nullable', 'date_format:H:i'],
            'linked_type' => ['nullable', 'string'],
            'linked_id' => ['nullable', 'string'],
        ]);

        $task = Task::create(array_merge($data, [
            'organisation_id' => $organisation->id,
            'created_by' => $request->user()->id,
        ]));

        return response()->json($task, 201);
    }

    public function toggle(Organisation $organisation, Task $task): JsonResponse
    {
        $task->update([
            'is_completed' => ! $task->is_completed,
            'completed_at' => ! $task->is_completed ? now() : null,
        ]);

        return response()->json($task->fresh());
    }

    public function update(Request $request, Organisation $organisation, Task $task): JsonResponse
    {
        $data = $request->validate([
            'title' => ['sometimes', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:1000'],
            'priority' => ['nullable', 'in:low,medium,high,urgent'],
            'category' => ['nullable', 'string', 'max:100'],
            'due_date' => ['nullable', 'date'],
            'due_time' => ['nullable', 'date_format:H:i'],
        ]);

        $task->update($data);

        return response()->json($task->fresh());
    }

    public function destroy(Organisation $organisation, Task $task): JsonResponse
    {
        $task->delete();

        return response()->json(['message' => 'Tâche supprimée.']);
    }
}
