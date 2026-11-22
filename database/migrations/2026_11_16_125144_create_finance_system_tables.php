<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Update categories table if needed
        Schema::table('categories', function (Blueprint $table) {
            if (!Schema::hasColumn('categories', 'code')) {
                $table->string('code', 50)->nullable()->after('id');
            }
            if (!Schema::hasColumn('categories', 'description')) {
                $table->text('description')->nullable()->after('name');
            }
        });

        // 1. assessors table
        if (!Schema::hasTable('assessors')) {
            Schema::create('assessors', function (Blueprint $table) {
                $table->id();
                $table->string('code', 50)->nullable()->unique();
                $table->string('name');
                $table->string('no_registration', 100)->nullable();
                $table->string('competency_field')->nullable();
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        // 2. fund_allocations table
        if (!Schema::hasTable('fund_allocations')) {
            Schema::create('fund_allocations', function (Blueprint $table) {
                $table->id();
                $table->string('code', 50)->nullable();
                $table->integer('year');
                $table->string('name');
                $table->text('description')->nullable();
                $table->decimal('budget_amount', 15, 2)->default(0);
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        // 3. opening_balances table
        if (!Schema::hasTable('opening_balances')) {
            Schema::create('opening_balances', function (Blueprint $table) {
                $table->id();
                $table->integer('year')->nullable();
                $table->date('date');
                $table->decimal('amount', 15, 2)->default(0);
                $table->text('description')->nullable();
                $table->timestamps();
            });
        }

        // 4. assessor_savings table
        if (!Schema::hasTable('assessor_savings')) {
            Schema::create('assessor_savings', function (Blueprint $table) {
                $table->id();
                $table->foreignId('assessor_id')->constrained('assessors')->cascadeOnDelete();
                $table->integer('year');
                $table->decimal('saved_amount', 15, 2)->default(0);
                $table->decimal('used_amount', 15, 2)->default(0);
                $table->unique(['assessor_id', 'year']);
                $table->timestamps();
            });
        }

        // 5. transactions table
        if (!Schema::hasTable('transactions')) {
            Schema::create('transactions', function (Blueprint $table) {
                $table->id();
                $table->string('transaction_code', 50)->unique();
                $table->date('transaction_date');
                $table->string('type', 50); // Penerimaan, Pengeluaran
                $table->text('description');
                $table->decimal('amount', 15, 2);
                $table->foreignId('category_id')->constrained('categories')->restrictOnDelete();
                $table->foreignId('fund_allocation_id')->nullable()->constrained('fund_allocations')->nullOnDelete();
                $table->foreignId('assessor_id')->nullable()->constrained('assessors')->nullOnDelete();
                $table->foreignId('assessor_saving_id')->nullable()->constrained('assessor_savings')->nullOnDelete();
                $table->decimal('saving_used_amount', 15, 2)->default(0);
                $table->string('proof_document', 255)->nullable();
                $table->string('status', 50)->default('pending'); // pending, approved, rejected
                $table->text('rejection_note')->nullable();
                $table->foreignId('created_by')->constrained('users')->cascadeOnDelete();
                $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('approved_at')->nullable();
                $table->timestamps();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('transactions');
        Schema::dropIfExists('assessor_savings');
        Schema::dropIfExists('opening_balances');
        Schema::dropIfExists('fund_allocations');
        Schema::dropIfExists('assessors');
        Schema::table('categories', function (Blueprint $table) {
            $table->dropColumn(['code', 'description']);
        });
    }
};
