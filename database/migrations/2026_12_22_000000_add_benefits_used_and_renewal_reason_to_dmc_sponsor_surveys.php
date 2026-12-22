<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Sponsor survey 2026: store the two new questions.
 * - benefits_used: Q4 multi-select, JSON array of option labels (stored as text)
 * - renewal_reason: Q7 free text
 * Both nullable: rows submitted before this migration did not have these questions.
 */
return new class extends Migration {
    public function up()
    {
        Schema::table('dmc_sponsor_surveys', function (Blueprint $table) {
            $table->text('benefits_used')->nullable()->after('brand_visibility');
            $table->text('renewal_reason')->nullable()->after('renewal_interest');
        });
    }

    public function down()
    {
        Schema::table('dmc_sponsor_surveys', function (Blueprint $table) {
            $table->dropColumn(['benefits_used', 'renewal_reason']);
        });
    }
};
