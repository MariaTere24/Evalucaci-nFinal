<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('categories', function (Blueprint $table) {
            $table->integer('idcategory_INT')->primary()->autoIncrement();
            $table->string('name', 45);
            $table->string('description', 255)->nullable();
            $table->integer('companies_idcompany_INT')->unsigned();
            $table->timestamps();

            $table->foreign('companies_idcompany_INT')
                  ->references('idcompany_INT')
                  ->on('companies')
                  ->onDelete('cascade')
                  ->onUpdate('cascade');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('categories');
    }
};