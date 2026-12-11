<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('company_departments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('contact_name')->nullable();
            $table->string('contact_position')->nullable();
            $table->string('email')->nullable();
            $table->string('cc_emails')->nullable();
            $table->string('phone')->nullable();
            $table->string('address')->nullable();
            $table->unsignedSmallInteger('payment_terms_days')->nullable();
            $table->text('notes')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::table('invoices', function (Blueprint $table) {
            $table->foreignId('department_id')->nullable()->after('company_id')->constrained('company_departments')->nullOnDelete();
            $table->string('order_number', 100)->nullable()->after('number')->index();
            $table->boolean('is_advance')->default(false)->after('type');
        });

        Schema::create('statements', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('number')->unique();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('department_id')->nullable()->constrained('company_departments')->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->date('statement_date');
            $table->string('currency', 3);
            $table->json('lines');
            $table->decimal('total_invoices', 14, 2)->default(0);
            $table->decimal('total_advances', 14, 2)->default(0);
            $table->decimal('total', 14, 2)->default(0);
            $table->text('intro')->nullable();
            $table->text('closing')->nullable();
            $table->string('signatory')->nullable();
            $table->timestamps();
        });

        Schema::table('email_logs', function (Blueprint $table) {
            $table->foreignId('statement_id')->nullable()->after('invoice_id')->constrained()->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('email_logs', fn (Blueprint $table) => $table->dropConstrainedForeignId('statement_id'));
        Schema::dropIfExists('statements');
        Schema::table('invoices', function (Blueprint $table) {
            $table->dropConstrainedForeignId('department_id');
            $table->dropColumn(['order_number', 'is_advance']);
        });
        Schema::dropIfExists('company_departments');
    }
};
