<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Projects;

use App\Http\Controllers\Controller;
use App\Http\Resources\Project\ProjectResource;
use App\Models\Organisation;
use App\Models\Project;
use App\Services\ProjectService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ProjectController extends Controller
{
    public function __construct(private readonly ProjectService $service) {}

    public function index(Organisation $organisation): AnonymousResourceCollection
    {
        return ProjectResource::collection($this->service->listForOrganisation($organisation));
    }

    public function store(Request $request, Organisation $organisation): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:500'],
            'target_amount' => ['required', 'integer', 'min:1'],
            'currency' => ['required', 'string', 'max:10'],
            'color' => ['nullable', 'string', 'max:20'],
            'icon' => ['nullable', 'string', 'max:60'],
            'target_date' => ['nullable', 'date'],
        ]);

        $project = $this->service->create($organisation, $request->user(), $data);

        return response()->json(new ProjectResource($project), 201);
    }

    public function update(Request $request, Organisation $organisation, Project $project): JsonResponse
    {
        $data = $request->validate([
            'name' => ['sometimes', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:500'],
            'target_amount' => ['sometimes', 'integer', 'min:1'],
            'color' => ['nullable', 'string', 'max:20'],
            'icon' => ['nullable', 'string', 'max:60'],
            'target_date' => ['nullable', 'date'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $project = $this->service->update($project, $data);

        return response()->json(new ProjectResource($project));
    }

    public function complete(Request $request, Organisation $organisation, Project $project): JsonResponse
    {
        $project = $this->service->markCompleted($project, $request->user());

        return response()->json(new ProjectResource($project));
    }

    public function destroy(Organisation $organisation, Project $project): JsonResponse
    {
        $this->service->delete($project);

        return response()->json(['message' => 'Projet supprimé.']);
    }
}
