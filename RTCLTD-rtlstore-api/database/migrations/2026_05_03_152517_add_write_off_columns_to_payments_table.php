
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('payments', function (Blueprint $table) {
            if (!Schema::hasColumn('payments', 'is_write_off')) {
                $table->boolean('is_write_off')->default(false)->after('status');
            }
            if (!Schema::hasColumn('payments', 'write_off_reason')) {
                $table->string('write_off_reason')->nullable()->after('is_write_off');
            }
        });
    }

    public function down()
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->dropColumn(['is_write_off', 'write_off_reason']);
        });
    }
};