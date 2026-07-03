<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('contribution_payments', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('group_id')->constrained('contribution_groups')->cascadeOnDelete();
            $table->foreignUuid('member_id')->constrained('contribution_members')->cascadeOnDelete();

            $table->unsignedBigInteger('amount');     // centimes
            $table->string('currency', 10);
            $table->string('cycle_label');            // ex: "2026-06" ou "Semaine 27/2026"
            $table->string('payment_method')->default('cash'); // cash | account
            $table->foreignUuid('account_id')->nullable()->constrained()->nullOnDelete();
            $table->text('note')->nullable();

            $table->foreignUuid('created_by')->constrained('users')->cascadeOnDelete();
            $table->timestamp('paid_at');
            $table->timestamps();

            $table->index(['group_id', 'cycle_label']);
            $table->index(['member_id', 'cycle_label']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('contribution_payments');
    }
};
