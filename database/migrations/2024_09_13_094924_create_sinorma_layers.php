<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('districts', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->timestamps();
        });

        Schema::create('subdistricts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('id_district')->constrained('districts')->onDelete('cascade');
            $table->string('name');
            $table->timestamps();
        });

        Schema::create('farmers', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('nik');
            $table->double('land_area');
            $table->unsignedBigInteger('id_subdistrict')->nullable();
            $table->text('address');
            $table->string('farmer_group');
            $table->timestamps();
        });

        Schema::create('programs', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->json('status');
            $table->timestamps();
        });

        Schema::create('data_helps', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('farmer_id');
            $table->unsignedBigInteger('program_id');
            $table->string('unit');
            $table->integer('year');
            $table->string('status')->default('Belum Diterima');
            $table->string('satuan');
            $table->longText('koordinat');
            $table->timestamps();

            $table->foreign('farmer_id')->references('id')->on('farmers')->onDelete('cascade')->onUpdate('cascade');
            $table->foreign('program_id')->references('id')->on('programs')->onDelete('cascade')->onUpdate('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('data_helps');
        Schema::dropIfExists('farmers');
        Schema::dropIfExists('programs');
        Schema::dropIfExists('subdistricts');
        Schema::dropIfExists('districts');
    }
};
