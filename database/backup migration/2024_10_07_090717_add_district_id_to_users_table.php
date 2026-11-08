<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddDistrictIdToUsersTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('users', function (Blueprint $table) {
            // Menambahkan kolom id_district yang nullable dan default null
            $table->unsignedBigInteger('id_district')->after('email')->nullable()->default(null);

            // Menambahkan foreign key constraint yang mengacu ke tabel districts
            $table->foreign('id_district')->references('id')->on('districts')->onDelete('set null');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('users', function (Blueprint $table) {
            // Menghapus foreign key constraint terlebih dahulu
            $table->dropForeign(['id_district']);

            // Menghapus kolom id_district
            $table->dropColumn('id_district');
        });
    }
}
