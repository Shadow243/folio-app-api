<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Budgets;

use App\Http\Controllers\Controller;
use App\Http\Requests\Budgets\CreateBudgetRequest;
use App\Http\Requests\Budgets\UpdateBudgetRequest;
use App\Http\Resources\Budget\BudgetResource;
use App\Models\Budget;
use App\Models\Organisation;
use App\Services\BudgetService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class BudgetController extends Controller
{
    public function __construct(private readonly BudgetService $service) {}

    /** Lister les budgets d'une organisation */
    public function index(Request $request, Organisation $organisation): AnonymousResourceCollection
    {
        $activeOnly = ! $request->boolean('all', false);
        $budgets = $this->service->listForOrganisation($organisation, $activeOnly);

        return BudgetResource::collection($budgets);
    }

    /** Créer un budget */
    public function store(CreateBudgetRequest $request, Organisation $organisation): JsonResponse
    {
        $budget = $this->service->create($organisation, $request->user(), $request->validated());

        return response()->json(new BudgetResource($budget), 201);
    }

    /** Détail d'un budget */
    public function show(Organisation $organisation, Budget $budget): JsonResponse
    {
        $budgets = $this->service->listForOrganisation($organisation);
        $budget = $budgets->firstWhere('id', $budget->id) ?? $budget;

        return response()->json(new BudgetResource($budget));
    }

    /** Modifier un budget */
    public function update(
        UpdateBudgetRequest $request,
        Organisation $organisation,
        Budget $budget,
    ): JsonResponse {
        $budget = $this->service->update($budget, $request->validated());

        return response()->json(new BudgetResource($budget));
    }

    /** Supprimer un budget */
    public function destroy(Organisation $organisation, Budget $budget): JsonResponse
    {
        $this->service->delete($budget);

        return response()->json(['message' => 'Budget supprimé.']);
    }
}
