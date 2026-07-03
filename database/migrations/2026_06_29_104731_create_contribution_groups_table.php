<?php

use App\Enums\BudgetPeriod;
use App\Enums\ContributionType;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('contribution_groups', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('organisation_id')->constrained()->cascadeOnDelete();

            $table->string('name');
            $table->string('type');                    // ContributionType
            $table->unsignedBigInteger('amount');      // montant par membre par cycle (centimes)
            $table->string('currency', 10);
            $table->string('period');                  // BudgetPeriod: monthly, weekly...
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);

            // Compte de dépôt (où vont les cotisations)
            $table->foreignUuid('account_id')->nullable()->constrained()->nullOnDelete();

            $table->foreignUuid('created_by')->constrained('users')->cascadeOnDelete();
            $table->foreignUuid('updated_by')->nullable()->constrained('users')->nullOnDelete();

            $table->timestamps();
            $table->index(['organisation_id', 'is_active']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('contribution_groups');
    }
};
