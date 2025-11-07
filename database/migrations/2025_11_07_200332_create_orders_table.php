<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->integer('idorder_INT')->primary()->autoIncrement();
            $table->integer('users_iduser_INT')->unsigned();
            $table->integer('deliveries_iddelivery_INT')->unsigned()->nullable();
            $table->decimal('total', 10, 2);
            $table->enum('status', ['pending', 'processing', 'completed', 'cancelled'])->default('pending');
            $table->enum('payment_method', ['cash', 'card', 'transfer', 'paypal']);
            $table->dateTime('order_date');
            $table->timestamps();

            $table->foreign('users_iduser_INT')
                  ->references('iduser_INT')
                  ->on('users')
                  ->onDelete('cascade')
                  ->onUpdate('cascade');

            $table->foreign('deliveries_iddelivery_INT')
                  ->references('iddelivery_INT')
                  ->on('deliveries')
                  ->onDelete('set null')
                  ->onUpdate('cascade');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};