<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('projects', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('organisation_id')->constrained()->cascadeOnDelete();

            $table->string('name');
            $table->text('description')->nullable();
            $table->unsignedBigInteger('target_amount');  // objectif en centimes
            $table->string('currency', 10);

            // Couleur et icône pour la personnalisation
            $table->string('color')->nullable();
            $table->string('icon')->nullable();           // nom d'icône Ionicons

            $table->date('target_date')->nullable();       // date limite
            $table->boolean('is_active')->default(true);
            $table->boolean('is_completed')->default(false);
            $table->timestamp('completed_at')->nullable();

            $table->foreignUuid('created_by')->constrained('users')->cascadeOnDelete();
            $table->foreignUuid('updated_by')->nullable()->constrained('users')->nullOnDelete();

            $table->timestamps();
            $table->index(['organisation_id', 'is_active']);
        });

        // Lier les transactions à un projet (colonne optionnelle)
        Schema::table('transactions', function (Blueprint $table) {
            $table->foreignUuid('project_id')->nullable()->constrained('projects')->nullOnDelete()->after('account_id');
        });
    }

    public function down(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            $table->dropForeign(['project_id']);
            $table->dropColumn('project_id');
        });
        Schema::dropIfExists('projects');
    }
};
