<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('prayer_reports', function (Blueprint $table) {
            $table->id();
            $table->string('prayer_name', 32)->index();
            $table->decimal('shalat_water', 10, 3);
            $table->dateTime('event_time')->nullable()->index();
            $table->string('device_ip', 64)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('prayer_reports');
    }
};
