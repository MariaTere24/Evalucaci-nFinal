<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('products', function (Blueprint $table) {
            $table->integer('idproduct_INT')->primary()->autoIncrement();
            $table->string('name', 45);
            $table->string('description', 255);
            $table->decimal('price', 10, 2);
            $table->integer('quantity');
            $table->string('image', 255)->nullable();
            $table->integer('categories_idcategory_INT')->unsigned();
            $table->integer('companies_idcompany_INT')->unsigned();
            $table->timestamps();

            $table->foreign('categories_idcategory_INT')
                  ->references('idcategory_INT')
                  ->on('categories')
                  ->onDelete('cascade')
                  ->onUpdate('cascade');

            $table->foreign('companies_idcompany_INT')
                  ->references('idcompany_INT')
                  ->on('companies')
                  ->onDelete('cascade')
                  ->onUpdate('cascade');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};