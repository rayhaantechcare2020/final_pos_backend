<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('payments', function (Blueprint $table) {
            // Add split payment fields
            $table->boolean('is_split_payment')->default(false)->after('amount');
            $table->string('split_group_id')->nullable()->after('is_split_payment');
            $table->json('split_components')->nullable()->after('split_group_id');
            
            // Add indexes for better performance
            $table->index('split_group_id');
            $table->index('is_split_payment');
        });
    }

    public function down()
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->dropColumn(['is_split_payment', 'split_group_id', 'split_components']);
        });
    }
};