<?php

use App\Enums\LoanDirection;
use App\Enums\LoanStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('loans', function (Blueprint $table) {
            $table->uuid('id')->primary();

            $table->foreignUuid('organisation_id')->constrained()->cascadeOnDelete();

            // Qui doit à qui
            $table->string('direction');                 // LoanDirection enum
            $table->string('contact_name');              // nom du prêteur ou emprunteur
            $table->string('contact_phone')->nullable(); // téléphone optionnel

            // Montants
            $table->unsignedBigInteger('amount');           // montant initial (centimes)
            $table->unsignedBigInteger('amount_remaining'); // montant restant dû (centimes)
            $table->string('currency', 10);

            // Compte de référence (d'où vient/part l'argent au départ)
            $table->foreignUuid('account_id')->nullable()->constrained()->nullOnDelete();

            $table->string('status')->default(LoanStatus::Active->value);
            $table->date('due_date')->nullable();       // date d'échéance
            $table->text('description')->nullable();

            // Auditable
            $table->foreignUuid('created_by')->constrained('users')->cascadeOnDelete();
            $table->foreignUuid('updated_by')->nullable()->constrained('users')->nullOnDelete();

            $table->timestamp('loaned_at');             // date du prêt
            $table->timestamp('paid_at')->nullable();   // date du remboursement complet
            $table->timestamps();

            $table->index(['organisation_id', 'status']);
            $table->index(['organisation_id', 'direction']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('loans');
    }
};
