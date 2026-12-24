<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Allow rating-only reviews (no written comment).
     */
    public function up(): void
    {
        Schema::table('reviews', function (Blueprint $table) {
            $table->text('comment')->nullable()->change();
        });
    }

    public function down(): void
    {
        \Illuminate\Support\Facades\DB::table('reviews')->whereNull('comment')->update(['comment' => '']);

        Schema::table('reviews', function (Blueprint $table) {
            $table->text('comment')->nullable(false)->change();
        });
    }
};
