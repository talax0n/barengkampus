<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('driver_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('sim_path');
            $table->string('ktm_path');
            $table->string('status', 10)->default('pending');
            $table->text('admin_note')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('vehicles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('type', 10);
            $table->string('plate', 15);
            $table->string('model', 60);
            $table->string('color', 30);
            $table->unsignedTinyInteger('seats');
            $table->string('stnk_path');
            $table->string('status', 10)->default('pending');
            $table->text('admin_note')->nullable();
            $table->timestamps();
        });

        Schema::create('ride_schedules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('driver_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('vehicle_id')->constrained()->cascadeOnDelete();
            $table->string('direction', 12);
            $table->decimal('lat', 10, 7);
            $table->decimal('lng', 10, 7);
            $table->string('area_label', 60);
            $table->json('days');
            $table->time('time');
            $table->unsignedTinyInteger('seats_offered');
            $table->boolean('women_only')->default(false);
            $table->unsignedInteger('fuel_per_seat');
            $table->date('starts_on');
            $table->date('ends_on');
            $table->boolean('active')->default(true);
            $table->timestamps();
        });

        Schema::create('rides', function (Blueprint $table) {
            $table->id();
            $table->foreignId('driver_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('vehicle_id')->constrained()->cascadeOnDelete();
            $table->foreignId('schedule_id')->nullable()->constrained('ride_schedules')->nullOnDelete();
            $table->string('direction', 12);
            $table->decimal('lat', 10, 7);
            $table->decimal('lng', 10, 7);
            $table->string('area_label', 60);
            $table->decimal('distance_km', 6, 2);
            $table->dateTime('departure_at');
            $table->unsignedTinyInteger('seats_offered');
            $table->boolean('women_only')->default(false);
            $table->unsignedInteger('fuel_per_seat');
            $table->string('note', 300)->nullable();
            $table->string('status', 12)->default('open');
            $table->timestamps();
            $table->unique(['schedule_id', 'departure_at']);
            $table->index(['status', 'direction', 'departure_at']);
        });

        Schema::create('ride_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ride_id')->constrained()->cascadeOnDelete();
            $table->foreignId('passenger_id')->constrained('users')->cascadeOnDelete();
            $table->decimal('lat', 10, 7);
            $table->decimal('lng', 10, 7);
            $table->decimal('distance_km', 6, 2);
            $table->string('note', 300)->nullable();
            $table->string('status', 10)->default('pending');
            $table->timestamps();
        });

        Schema::create('trips', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ride_id')->constrained()->cascadeOnDelete();
            $table->foreignId('passenger_id')->constrained('users')->cascadeOnDelete();
            $table->decimal('distance_km', 6, 2);
            $table->decimal('co2_saved_kg', 8, 2);
            $table->unsignedInteger('money_saved_rp');
            $table->dateTime('completed_at');
            $table->timestamps();
            $table->unique(['ride_id', 'passenger_id']);
        });

        Schema::create('reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('trip_id')->constrained()->cascadeOnDelete();
            $table->foreignId('reviewer_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('reviewee_id')->constrained('users')->cascadeOnDelete();
            $table->unsignedTinyInteger('rating');
            $table->string('comment', 500)->nullable();
            $table->timestamps();
            $table->unique(['trip_id', 'reviewer_id']);
        });

        Schema::create('reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('reporter_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('reported_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('ride_id')->nullable()->constrained()->nullOnDelete();
            $table->string('reason', 40);
            $table->text('body');
            $table->string('status', 10)->default('open');
            $table->text('admin_note')->nullable();
            $table->timestamps();
        });

        Schema::create('blocks', function (Blueprint $table) {
            $table->foreignId('blocker_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('blocked_id')->constrained('users')->cascadeOnDelete();
            $table->timestamps();
            $table->primary(['blocker_id', 'blocked_id']);
        });
    }

    public function down(): void
    {
        foreach (['blocks', 'reports', 'reviews', 'trips', 'ride_requests', 'rides', 'ride_schedules', 'vehicles', 'driver_profiles'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
