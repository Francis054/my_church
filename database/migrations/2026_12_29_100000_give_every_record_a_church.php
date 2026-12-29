<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    private const OWNED_TABLES = ['users', 'members', 'dues', 'tithes', 'dues_payments'];

    public function up(): void
    {
        Schema::table('churches', function (Blueprint $table) {
            $table->string('slug')->nullable()->unique();
        });

        foreach (DB::table('churches')->get(['id', 'name']) as $church) {
            DB::table('churches')->where('id', $church->id)->update([
                'slug' => (Str::slug($church->name) ?: 'church').'-'.$church->id,
            ]);
        }

        foreach (self::OWNED_TABLES as $name) {
            Schema::table($name, function (Blueprint $table) {
                $table->foreignId('church_id')->nullable()->constrained();
            });
        }

        Schema::table('users', function (Blueprint $table) {
            $table->string('role', 20)->default('secretary');
            $table->rememberToken();
            $table->softDeletes();
        });

        // Older installs held one church's records without saying whose they were.
        // With exactly one church the owner is certain. With more, records stay
        // unassigned (and hidden) until someone who knows assigns them.
        $churches = DB::table('churches')->whereNull('deleted_at')->pluck('id');
        if ($churches->count() === 1) {
            foreach (self::OWNED_TABLES as $name) {
                DB::table($name)->update(['church_id' => $churches->first()]);
            }

            $firstUser = DB::table('users')->min('id');
            DB::table('users')->where('id', $firstUser)->update(['role' => 'admin']);
        }
    }

    public function down(): void
    {
        foreach (self::OWNED_TABLES as $name) {
            Schema::table($name, function (Blueprint $table) {
                $table->dropConstrainedForeignId('church_id');
            });
        }

        Schema::table('users', fn (Blueprint $table) => $table->dropColumn(['role', 'remember_token', 'deleted_at']));
        Schema::table('churches', function (Blueprint $table) {
            $table->dropUnique(['slug']);
            $table->dropColumn('slug');
        });
    }
};
