<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Customers sign up with their mobile number; email becomes optional.
 * Store staff log in through Lunar's own staff table, so users are customers only.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // Stored as +947XXXXXXXX (see App\Support\Phone).
            $table->string('phone', 20)->nullable()->unique()->after('name');
            $table->timestamp('phone_verified_at')->nullable()->after('phone');
            $table->string('email')->nullable()->change();
        });
    }

    /**
     * Email stays nullable on rollback, because customers registered without
     * one would otherwise block it.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['phone']);
            $table->dropColumn(['phone', 'phone_verified_at']);
        });
    }
};
