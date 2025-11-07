<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vehicles', function (Blueprint $table) {
            $table->integer('idvehicle_INT')->primary()->autoIncrement();
            $table->string('plate', 20)->unique();
            $table->string('brand', 45);
            $table->string('model', 45);
            $table->integer('year');
            $table->decimal('capacity', 8, 2);
            $table->enum('status', ['active', 'inactive', 'maintenance'])->default('active');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vehicles');
    }
};