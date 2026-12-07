<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('applications', function (Blueprint $table) {
            $table->unsignedSmallInteger('discipline_score')->nullable()->after('rejection_reason');
            $table->unsignedSmallInteger('skill_score')->nullable()->after('discipline_score');
            $table->unsignedSmallInteger('attitude_score')->nullable()->after('skill_score');
            $table->unsignedSmallInteger('teamwork_score')->nullable()->after('attitude_score');
            $table->decimal('final_score', 5, 2)->nullable()->after('teamwork_score');
            $table->text('evaluation_notes')->nullable()->after('final_score');
            $table->timestamp('evaluated_at')->nullable()->after('evaluation_notes');
        });
    }

    public function down(): void
    {
        Schema::table('applications', function (Blueprint $table) {
            $table->dropColumn([
                'discipline_score',
                'skill_score',
                'attitude_score',
                'teamwork_score',
                'final_score',
                'evaluation_notes',
                'evaluated_at',
            ]);
        });
    }
};
