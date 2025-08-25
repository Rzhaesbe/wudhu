<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('sensor_data', function (Blueprint $table) {
            $table->id();
            $table->decimal('jarak_cm', 8, 2)->nullable();
            $table->decimal('flow_rate', 8, 2)->nullable();
            $table->string('status_kran', 16)->index();        // OFF / ON / STANDBY
            $table->decimal('total_volume', 10, 3)->nullable();
            $table->decimal('session_volume', 10, 3)->nullable();
            $table->string('current_shalat', 32)->index();     // Subuh/Dzuhur/...
            $table->decimal('shalat_water', 10, 3)->nullable();// liter saat window shalat
            $table->dateTime('event_time')->nullable()->index();
            $table->string('device_ip', 64)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sensor_data');
    }
};
