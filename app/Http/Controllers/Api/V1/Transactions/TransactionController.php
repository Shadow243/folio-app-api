<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Transactions;

use App\Actions\Transaction\ApproveTransactionAction;
use App\Actions\Transaction\ListTransactionsAction;
use App\Actions\Transaction\RejectTransactionAction;
use App\Actions\Transaction\SubmitTransactionAction;
use App\Enums\TransactionStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Transactions\CreateTransactionRequest;
use App\Http\Requests\Transactions\RejectTransactionRequest;
use App\Http\Resources\Transaction\TransactionResource;
use App\Models\Organisation;
use App\Models\Transaction;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class TransactionController extends Controller
{
    /**
     * Lister les transactions d'une organisation
     */
    public function index(Request $request, Organisation $organisation, ListTransactionsAction $action): AnonymousResourceCollection
    {
        $this->authorize('viewAny', [Transaction::class, $organisation]);

        $status = $request->enum('status', TransactionStatus::class);
        $accountId = $request->string('account_id')->value() ?: null;
        $projectId = $request->string('project_id')->value() ?: null;

        $transactions = $action->execute($organisation, $accountId, $status, $projectId);

        return TransactionResource::collection($transactions);
    }

    /**
     * Transactions en attente d'approbation
     */
    public function pending(Organisation $organisation, ListTransactionsAction $action): AnonymousResourceCollection
    {
        $this->authorize('approve', [Transaction::class, $organisation]);

        return TransactionResource::collection($action->pending($organisation));
    }

    /**
     * Soumettre une transaction
     */
    public function store(
        CreateTransactionRequest $request,
        Organisation $organisation,
        SubmitTransactionAction $action,
    ): JsonResponse {
        $this->authorize('create', [Transaction::class, $organisation]);

        $transaction = $action->execute($organisation, $request->user(), $request->validated());

        return response()->json(new TransactionResource($transaction), 201);
    }

    /**
     * Détails d'une transaction
     */
    public function show(Organisation $organisation, Transaction $transaction): JsonResponse
    {
        $this->authorize('view', $transaction);

        return response()->json(new TransactionResource($transaction->load(['account', 'toAccount', 'submittedBy', 'approvedBy'])));
    }

    /**
     * Approuver une transaction
     */
    public function approve(
        Organisation $organisation,
        Transaction $transaction,
        ApproveTransactionAction $action,
    ): JsonResponse {
        $this->authorize('approve', $transaction);

        $transaction = $action->execute($transaction, request()->user());

        return response()->json(new TransactionResource($transaction));
    }

    /**
     * Rejeter une transaction
     */
    public function reject(
        RejectTransactionRequest $request,
        Organisation $organisation,
        Transaction $transaction,
        RejectTransactionAction $action,
    ): JsonResponse {
        $this->authorize('approve', $transaction);

        $transaction = $action->execute($transaction, $request->user(), $request->validated('reason'));

        return response()->json(new TransactionResource($transaction));
    }
}
