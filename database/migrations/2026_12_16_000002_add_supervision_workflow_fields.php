<?php

use App\Support\StarterJourneyTemplates;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('journey_templates', function (Blueprint $table) {
            $table->unsignedBigInteger('programme_id')->nullable()->change();
            $table->string('student_category')->nullable()->after('programme_id');
        });

        Schema::table('meetings', function (Blueprint $table) {
            $table->timestamp('student_confirmed_at')->nullable();
            $table->timestamp('supervisor_confirmed_at')->nullable();
            $table->foreignId('supervisor_confirmed_by')->nullable()->constrained('users')->nullOnDelete();
        });

        Schema::table('meeting_action_items', function (Blueprint $table) {
            $table->foreignId('task_id')->nullable()->constrained()->nullOnDelete();
        });

        StarterJourneyTemplates::install();
    }

    public function down(): void
    {
        Schema::table('meeting_action_items', function (Blueprint $table) {
            $table->dropConstrainedForeignId('task_id');
        });

        Schema::table('meetings', function (Blueprint $table) {
            $table->dropConstrainedForeignId('supervisor_confirmed_by');
            $table->dropColumn(['student_confirmed_at', 'supervisor_confirmed_at']);
        });

        Schema::table('journey_templates', function (Blueprint $table) {
            $table->dropColumn('student_category');
        });
    }
};
