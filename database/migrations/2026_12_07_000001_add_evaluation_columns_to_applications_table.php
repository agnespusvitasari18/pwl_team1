<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('applications', function (Blueprint $table) {
            $table->decimal('final_score', 5, 2)->nullable()->after('rejection_reason');
            $table->text('evaluation_notes')->nullable()->after('final_score');
            $table->timestamp('evaluated_at')->nullable()->after('evaluation_notes');
        });
    }

    public function down(): void
    {
        Schema::table('applications', function (Blueprint $table) {
            $table->dropColumn([
                'final_score',
                'evaluation_notes',
                'evaluated_at',
            ]);
        });
    }
};
