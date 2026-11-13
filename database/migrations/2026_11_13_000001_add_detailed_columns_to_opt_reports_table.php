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
        Schema::table('opt_reports', function (Blueprint $table) {
            // Sisa Serangan Periode Sebelumnya (Ha)
            $table->decimal('ssr', 10, 2)->default(0)->after('opt')->comment('Sisa Serangan Ringan (Ha)');
            $table->decimal('sss', 10, 2)->default(0)->after('ssr')->comment('Sisa Serangan Sedang (Ha)');
            $table->decimal('ssb', 10, 2)->default(0)->after('sss')->comment('Sisa Serangan Berat (Ha)');
            $table->decimal('ssp', 10, 2)->default(0)->after('ssb')->comment('Sisa Serangan Puso (Ha)');
            $table->decimal('ssj', 10, 2)->default(0)->after('ssp')->comment('Sisa Serangan Jumlah (Ha)');

            // Hasil Pengendalian & Panen (Ha)
            $table->decimal('terkendali', 10, 2)->default(0)->after('ssj')->comment('Luas Serangan Terkendali (Ha)');
            $table->decimal('panen', 10, 2)->default(0)->after('terkendali')->comment('Luas Panen saat Terserang (Ha)');
            $table->decimal('persentase', 8, 2)->default(0)->after('panen')->comment('Persentase Tingkat Serangan (%)');

            // Luas Keadaan Serangan Aktif (Ha)
            $table->decimal('lksr', 10, 2)->default(0)->after('jumlah_pengendali')->comment('Luas Keadaan Serangan Ringan (Ha)');
            $table->decimal('lkss', 10, 2)->default(0)->after('lksr')->comment('Luas Keadaan Serangan Sedang (Ha)');
            $table->decimal('lksb', 10, 2)->default(0)->after('lkss')->comment('Luas Keadaan Serangan Berat (Ha)');
            $table->decimal('lksp', 10, 2)->default(0)->after('lksb')->comment('Luas Keadaan Serangan Puso (Ha)');
            $table->decimal('lksj', 10, 2)->default(0)->after('lksp')->comment('Luas Keadaan Serangan Jumlah (Ha)');

            // Areal Waspada & Geospasial
            $table->decimal('waspada', 10, 2)->default(0)->after('lksj')->comment('Luas Areal Waspada/Terancam (Ha)');
            $table->decimal('latitude', 10, 7)->nullable()->after('waspada')->comment('Koordinat Lintang Pengamatan');
            $table->decimal('longitude', 10, 7)->nullable()->after('latitude')->comment('Koordinat Bujur Pengamatan');

            // Indeks tambahan untuk query EWS
            $table->index(['latitude', 'longitude']);
            $table->index(['kecamatan', 'tahun', 'bulan', 'periode']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('opt_reports', function (Blueprint $table) {
            $table->dropIndex(['latitude', 'longitude']);
            $table->dropIndex(['kecamatan', 'tahun', 'bulan', 'periode']);

            $table->dropColumn([
                'ssr', 'sss', 'ssb', 'ssp', 'ssj',
                'terkendali', 'panen', 'persentase',
                'lksr', 'lkss', 'lksb', 'lksp', 'lksj',
                'waspada',
                'latitude', 'longitude',
            ]);
        });
    }
};
