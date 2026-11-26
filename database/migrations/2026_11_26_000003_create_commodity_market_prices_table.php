<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('commodity_market_prices')) {
            Schema::create('commodity_market_prices', function (Blueprint $table) {
                $table->id();
                $table->date('tanggal');
                $table->unsignedSmallInteger('tahun');
                $table->unsignedTinyInteger('bulan');
                $table->string('pasar_kode', 20)->comment('0 = Rata-rata Kab. Banyuwangi, lainnya = ID pasar SISKAPERBAPO');
                $table->string('pasar_nama', 100);
                $table->string('kategori_kode', 10);
                $table->string('kategori_nama', 100);
                $table->string('kelompok', 60);
                $table->string('komoditas', 150);
                $table->string('satuan', 40)->default('kg');
                $table->decimal('harga_rp', 12, 2)->nullable();
                $table->string('source', 40)->default('siskaperbapo');
                $table->timestamps();

                $table->unique(['tanggal', 'pasar_kode', 'kategori_kode', 'komoditas'], 'uniq_cmp_tgl_psr_cat_kom');
                $table->index(['komoditas', 'pasar_kode', 'tanggal'], 'idx_cmp_kom_psr_tgl');
                $table->index(['tahun', 'bulan', 'pasar_kode'], 'idx_cmp_yr_mo_psr');
                $table->index(['kelompok', 'tanggal'], 'idx_cmp_grp_tgl');
                $table->index(['kategori_kode', 'pasar_kode', 'tanggal'], 'idx_cmp_cat_psr_tgl');
            });
        }

        if (!Schema::hasTable('commodity_monthly_trends')) {
            Schema::create('commodity_monthly_trends', function (Blueprint $table) {
                $table->id();
                $table->char('periode_bulan', 7)->comment('YYYY-MM');
                $table->unsignedSmallInteger('tahun');
                $table->unsignedTinyInteger('bulan');
                $table->string('pasar_kode', 20);
                $table->string('pasar_nama', 100);
                $table->string('kategori_kode', 10);
                $table->string('kategori_nama', 100);
                $table->string('kelompok', 60);
                $table->string('komoditas', 150);
                $table->string('satuan', 40)->default('kg');
                $table->decimal('harga_rata_rp', 12, 2);
                $table->decimal('harga_min_rp', 12, 2);
                $table->decimal('harga_max_rp', 12, 2);
                $table->unsignedSmallInteger('hari_tercatat')->default(0);
                $table->timestamps();

                $table->unique(['periode_bulan', 'pasar_kode', 'kategori_kode', 'komoditas'], 'uniq_cmt_per_psr_cat_kom');
                $table->index(['komoditas', 'pasar_kode', 'periode_bulan'], 'idx_cmt_kom_psr_per');
                $table->index(['kelompok', 'periode_bulan'], 'idx_cmt_grp_per');
                $table->index(['tahun', 'bulan'], 'idx_cmt_yr_mo');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('commodity_monthly_trends');
        Schema::dropIfExists('commodity_market_prices');
    }
};
