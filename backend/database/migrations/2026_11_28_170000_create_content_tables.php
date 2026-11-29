<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('projects', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->string('name');
            $table->string('tag');
            $table->string('location')->nullable();
            $table->text('short');
            $table->text('description');
            $table->string('image')->nullable();
            $table->json('images');
            $table->json('details');
            $table->boolean('published')->default(false);
            $table->unsignedInteger('position')->default(0);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('properties', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->string('ref')->unique();
            $table->string('name');
            $table->string('location');
            $table->string('category');
            $table->string('status');
            $table->text('description');
            $table->foreignId('project_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedBigInteger('price_pkr')->default(0);
            $table->boolean('featured')->default(false);
            $table->boolean('is_sample')->default(false);
            $table->boolean('published')->default(false);
            $table->unsignedInteger('position')->default(0);
            $table->json('specs');
            $table->json('images');
            $table->json('videos');
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('services', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->string('title');
            $table->text('description');
            $table->string('image')->nullable();
            $table->unsignedInteger('position')->default(0);
            $table->boolean('published')->default(false);
            $table->timestamps();
        });

        Schema::create('insights', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->string('title');
            $table->string('category');
            $table->string('image')->nullable();
            $table->text('text');
            $table->unsignedInteger('position')->default(0);
            $table->boolean('published')->default(false);
            $table->timestamps();
        });

        Schema::create('team_members', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->string('name');
            $table->string('role');
            $table->string('photo')->nullable();
            $table->text('caption')->nullable();
            $table->unsignedInteger('position')->default(0);
            $table->boolean('visible')->default(true);
            $table->timestamps();
        });

        Schema::create('ceo_profiles', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->string('name');
            $table->string('title');
            $table->string('photo')->nullable();
            $table->json('gallery');
            $table->json('message');
            $table->text('teaser');
            $table->timestamps();
        });

        Schema::create('site_settings', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->json('content');
            $table->timestamps();
        });

        Schema::create('enquiries', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('phone')->nullable();
            $table->string('email')->nullable();
            $table->string('subject')->nullable();
            $table->text('message');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('enquiries');
        Schema::dropIfExists('site_settings');
        Schema::dropIfExists('ceo_profiles');
        Schema::dropIfExists('team_members');
        Schema::dropIfExists('insights');
        Schema::dropIfExists('services');
        Schema::dropIfExists('properties');
        Schema::dropIfExists('projects');
    }
};
