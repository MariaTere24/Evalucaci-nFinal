<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('deliveries', function (Blueprint $table) {
            $table->integer('iddelivery_INT')->primary()->autoIncrement();
            $table->integer('vehicles_idvehicle_INT')->unsigned();
            $table->string('delivery_address', 255);
            $table->dateTime('delivery_date');
            $table->enum('status', ['pending', 'in_transit', 'delivered', 'failed'])->default('pending');
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->foreign('vehicles_idvehicle_INT')
                  ->references('idvehicle_INT')
                  ->on('vehicles')
                  ->onDelete('cascade')
                  ->onUpdate('cascade');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('deliveries');
    }
};