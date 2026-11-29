<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Serial numbers printed on genuine products, and how often each was checked.
     */
    public function up(): void
    {
        Schema::create('authenticity_codes', function (Blueprint $table) {
            $table->id();
            $table->string('code', 32)->unique();
            // Where the code came from, e.g. the CSV file it was imported from.
            $table->string('batch')->nullable();
            $table->unsignedInteger('scans')->default(0);
            $table->timestamp('first_scanned_at')->nullable();
            $table->timestamp('last_scanned_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('authenticity_codes');
    }
};
