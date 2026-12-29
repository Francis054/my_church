<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tithes', function (Blueprint $table) {
            // This was text, so totals and sorting were unreliable.
            $table->decimal('amount_paid', 10, 2)->change();
            $table->date('paid_on')->nullable()->index();
        });
        Schema::table('dues_payments', function (Blueprint $table) {
            $table->decimal('amount_paid', 10, 2)->change();
            $table->decimal('balance', 10, 2)->change();
            $table->date('paid_on')->nullable()->index();
        });
        Schema::table('dues', fn (Blueprint $table) => $table->decimal('amount', 10, 2)->change());

        foreach (['tithes', 'dues_payments'] as $name) {
            DB::table($name)->update(['paid_on' => DB::raw('date(created_at)')]);
        }
    }

    public function down(): void
    {
        foreach (['tithes', 'dues_payments'] as $name) {
            Schema::table($name, function (Blueprint $table) {
                $table->dropIndex(['paid_on']);
                $table->dropColumn('paid_on');
            });
        }
        Schema::table('tithes', fn (Blueprint $table) => $table->string('amount_paid')->change());
    }
};
