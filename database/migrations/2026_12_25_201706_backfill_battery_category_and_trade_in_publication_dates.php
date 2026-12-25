<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /** Публикация 7452302 по времени Уфы. Правки SEO и ссылок не обновили updated_at. */
    private const PUBLISHED_AT = '2026-12-25 17:31:39';

    public function up(): void
    {
        foreach (['categories' => 'akkumulyatori', 'pages' => 'trade-in'] as $table => $slug) {
            DB::table($table)
                ->where('slug', $slug)
                ->where('updated_at', '<', self::PUBLISHED_AT)
                ->update(['updated_at' => self::PUBLISHED_AT]);
        }
    }

    /**
     * Исторические даты до публикации восстановить нельзя.
     */
    public function down(): void {}
};
