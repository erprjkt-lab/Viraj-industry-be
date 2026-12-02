<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('job_card_acceptances', function (Blueprint $table) {
            $table->index('movement_id');
        });

        Schema::table('job_card_acceptances', function (Blueprint $table) {
            $table->dropUnique(['movement_id']);
        });
    }

    public function down(): void
    {
        Schema::table('job_card_acceptances', function (Blueprint $table) {
            $table->unique('movement_id');
        });

        Schema::table('job_card_acceptances', function (Blueprint $table) {
            $table->dropIndex(['movement_id']);
        });
    }
};
