<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * About-page feedback no longer asks for an e-mail (owner, 2026-12-05): contact_messages.email becomes nullable.
 * The Contact page and the portal Help forms still require one (their own validation is unchanged).
 */
return new class extends Migration
{
    /** Lets a feedback row be saved without an e-mail. */
    public function up(): void
    {
        Schema::table('contact_messages', function (Blueprint $table) {
            $table->string('email', 120)->nullable()->change();
        });
    }

    /** Back to required: rows without an e-mail get an empty string first. */
    public function down(): void
    {
        DB::table('contact_messages')->whereNull('email')->update(['email' => '']);

        Schema::table('contact_messages', function (Blueprint $table) {
            $table->string('email', 120)->nullable(false)->change();
        });
    }
};
