<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('loan_repayments', function (Blueprint $table) {
            $table->uuid('id')->primary();

            $table->foreignUuid('loan_id')->constrained()->cascadeOnDelete();

            $table->unsignedBigInteger('amount'); // montant remboursé (centimes)
            $table->string('currency', 10);

            // D'où vient / où va l'argent
            $table->string('payment_method');                                   // 'account' | 'cash'
            $table->foreignUuid('account_id')->nullable()->constrained()->nullOnDelete();

            $table->text('description')->nullable();

            $table->foreignUuid('created_by')->constrained('users')->cascadeOnDelete();

            $table->timestamp('repaid_at');
            $table->timestamps();

            $table->index('loan_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('loan_repayments');
    }
};
