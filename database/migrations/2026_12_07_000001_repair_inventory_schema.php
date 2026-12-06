<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // MySQL DDL is not atomic. Check all duplicates before changing the schema.
    private const UNIQUE_KEYS = [
        'carts' => ['user_id', 'product_id'],
        'transactions' => ['invoice'],
    ];

    public function up(): void
    {
        foreach (self::UNIQUE_KEYS as $table => $columns) {
            $duplicate = DB::table($table)->select($columns)
                ->groupBy($columns)->havingRaw('COUNT(*) > 1')->exists();
            if ($duplicate) {
                throw new RuntimeException('Duplicate rows in ' . $table . ' (' . implode(', ', $columns) . '). Back up and reconcile them before migration.');
            }
        }

        // Original migration created `transaction`, while Eloquent expects `transaction_id`.
        // Preserve existing values and the foreign key by renaming the column.
        if (Schema::hasColumn('transaction_details', 'transaction') && !Schema::hasColumn('transaction_details', 'transaction_id')) {
            Schema::table('transaction_details', function (Blueprint $table) {
                $table->renameColumn('transaction', 'transaction_id');
            });
        }

        if (!Schema::hasColumn('transaction_details', 'transaction_id')) {
            throw new RuntimeException('Column transaction_id is missing. Inspect the existing database schema.');
        }

        foreach (self::UNIQUE_KEYS as $table => $columns) {
            if (!Schema::hasIndex($table, $columns, 'unique')) {
                Schema::table($table, fn (Blueprint $blueprint) => $blueprint->unique($columns));
            }
        }

        // Existing rows may have used the old lowercase database default.
        DB::table('orders')->where('status', 'menunggu konfirmasi')->update(['status' => 'Menunggu Konfirmasi']);
    }

    public function down(): void
    {
        // Rollback intentionally keeps the corrected schema and indexes. Dropping them
        // or renaming the live FK could reintroduce corruption/incompatibility.
        throw new RuntimeException('Forward-only repair. Restore the pre-migration database backup to revert.');
    }
};
