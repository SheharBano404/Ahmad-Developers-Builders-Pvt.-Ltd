<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('leads', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('phone')->nullable();
            $table->string('email')->nullable();
            $table->string('source')->index();
            $table->foreignId('property_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('project_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedBigInteger('budget_pkr')->nullable();
            $table->foreignId('assignee_id')->nullable()->constrained('users')->nullOnDelete();
            $table->date('next_follow_up')->nullable()->index();
            $table->string('stage')->default('new')->index();
            $table->string('query_status')->default('open');
            $table->text('lost_reason')->nullable();
            $table->timestamps();
        });

        Schema::create('lead_contact_keys', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lead_id')->constrained()->cascadeOnDelete();
            $table->string('type', 10);
            $table->string('value');
            $table->unique(['type', 'value']);
        });

        Schema::create('lead_intake_lock', function (Blueprint $table) {
            $table->id();
            $table->boolean('held')->default(false);
        });
        DB::table('lead_intake_lock')->insert(['id' => 1]);

        Schema::table('enquiries', function (Blueprint $table) {
            $table->foreignId('lead_id')->nullable()->constrained()->nullOnDelete();
            $table->string('type')->nullable();
        });

        Schema::create('lead_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lead_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('enquiry_id')->nullable()->constrained()->nullOnDelete();
            $table->string('type');
            $table->text('body');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lead_events');
        Schema::table('enquiries', function (Blueprint $table) {
            $table->dropConstrainedForeignId('lead_id');
            $table->dropColumn('type');
        });
        Schema::dropIfExists('lead_contact_keys');
        Schema::dropIfExists('lead_intake_lock');
        Schema::dropIfExists('leads');
    }
};
