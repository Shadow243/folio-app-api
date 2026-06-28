<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Loans;

use App\Http\Controllers\Controller;
use App\Http\Requests\Loans\CreateLoanRequest;
use App\Http\Requests\Loans\RepayLoanRequest;
use App\Http\Resources\Loan\LoanRepaymentResource;
use App\Http\Resources\Loan\LoanResource;
use App\Models\Loan;
use App\Models\Organisation;
use App\Services\LoanService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class LoanController extends Controller
{
    public function __construct(private readonly LoanService $service) {}

    /** Liste des prêts d'une organisation */
    public function index(Request $request, Organisation $organisation): AnonymousResourceCollection
    {
        $loans = $this->service->listForOrganisation(
            $organisation,
            $request->string('direction')->value() ?: null,
            $request->string('status')->value() ?: null,
        );

        return LoanResource::collection($loans);
    }

    /** Créer un prêt */
    public function store(CreateLoanRequest $request, Organisation $organisation): JsonResponse
    {
        $loan = $this->service->create($organisation, $request->user(), $request->validated());

        return response()->json(new LoanResource($loan), 201);
    }

    /** Détails d'un prêt */
    public function show(Organisation $organisation, Loan $loan): JsonResponse
    {
        return response()->json(new LoanResource($this->service->show($loan)));
    }

    /** Effectuer un remboursement */
    public function repay(RepayLoanRequest $request, Organisation $organisation, Loan $loan): JsonResponse
    {
        $repayment = $this->service->repay($loan, $request->user(), $request->validated());

        return response()->json(new LoanRepaymentResource($repayment), 201);
    }
}
