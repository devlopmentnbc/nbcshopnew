<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('newsletter_subscriptions', function (Blueprint $table) {
            $table->id();
            $table->string('email')->unique();
            $table->timestamps();
        });

        // Registration was previously the only recorded newsletter opt-in.
        DB::table('newsletter_subscriptions')->insertUsing(
            ['email', 'created_at', 'updated_at'],
            DB::table('users')->where('newsletter', true)
                ->selectRaw('LOWER(TRIM(email)), MIN(created_at), MIN(created_at)')
                ->groupByRaw('LOWER(TRIM(email))')
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('newsletter_subscriptions');
    }
};
