// database/migrations/xxxx_create_bank_transactions_table.php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('bank_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->onDelete('cascade');
            $table->string('external_id')->nullable()->unique();
            $table->string('transaction_reference')->index();
            $table->enum('payment_type', ['sale_payment', 'credit_payment'])->default('credit_payment');
            $table->foreignId('customer_id')->nullable()->constrained();
            $table->foreignId('bank_id')->nullable()->constrained();
            $table->decimal('amount', 12, 2);
            $table->string('currency', 3)->default('NGN');
            $table->text('description')->nullable();
            $table->timestamp('transaction_date');
            $table->enum('status', ['pending', 'completed', 'failed'])->default('completed');
            $table->json('raw_data')->nullable();
            $table->timestamps();
            
            $table->index(['company_id', 'transaction_date']);
            $table->index(['company_id', 'payment_type']);
           
        });
    }
    
    public function down()
    {
        Schema::dropIfExists('bank_transactions');
    }
};