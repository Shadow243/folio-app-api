<?php

use App\Enums\BudgetPeriod;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('budgets', function (Blueprint $table) {
            $table->uuid('id')->primary();

            $table->foreignUuid('organisation_id')->constrained()->cascadeOnDelete();

            $table->string('name');
            $table->string('category');                // même catégorie que les transactions
            $table->unsignedBigInteger('amount');      // limite en centimes
            $table->string('currency', 10);
            $table->string('period')->default(BudgetPeriod::Monthly->value);

            // Pour les budgets personnalisés
            $table->date('start_date')->nullable();
            $table->date('end_date')->nullable();

            $table->boolean('is_active')->default(true);
            $table->text('description')->nullable();

            // Seuil d'alerte (ex: 80 = alerte à 80% du budget)
            $table->unsignedTinyInteger('alert_threshold')->default(80);

            $table->foreignUuid('created_by')->constrained('users')->cascadeOnDelete();
            $table->foreignUuid('updated_by')->nullable()->constrained('users')->nullOnDelete();

            $table->timestamps();

            $table->index(['organisation_id', 'is_active']);
            $table->index(['organisation_id', 'category']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('budgets');
    }
};
