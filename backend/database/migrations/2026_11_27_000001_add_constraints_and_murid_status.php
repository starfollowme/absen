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
        foreach (Schema::getIndexes('kelas') as $index) {
            if ($index['unique'] && $index['columns'] === ['nama_kelas']) {
                Schema::table('kelas', function (Blueprint $table) use ($index) {
                    $table->dropUnique($index['name']);
                });
            }
        }

        if (! Schema::hasIndex('kelas', 'kelas_nama_tahun_unique') && ! Schema::hasIndex('kelas', ['nama_kelas', 'tahun_ajaran_id'], 'unique')) {
            Schema::table('kelas', function (Blueprint $table) {
                $table->unique(['nama_kelas', 'tahun_ajaran_id'], 'kelas_nama_tahun_unique');
            });
        }

        if (! Schema::hasIndex('absensi', 'absensi_murid_tanggal_unique') && ! Schema::hasIndex('absensi', ['murid_id', 'tanggal'], 'unique')) {
            Schema::table('absensi', function (Blueprint $table) {
                $table->unique(['murid_id', 'tanggal'], 'absensi_murid_tanggal_unique');
            });
        }

        if (! Schema::hasColumn('murid', 'status')) {
            Schema::table('murid', function (Blueprint $table) {
                $table->enum('status', ['aktif', 'lulus', 'nonaktif'])
                    ->default('aktif')
                    ->after('is_hibernated');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasColumn('murid', 'status')) {
            Schema::table('murid', function (Blueprint $table) {
                $table->dropColumn('status');
            });
        }

        if (Schema::hasIndex('absensi', 'absensi_murid_tanggal_unique')) {
            Schema::table('absensi', function (Blueprint $table) {
                $table->dropUnique('absensi_murid_tanggal_unique');
            });
        }

        if (Schema::hasIndex('kelas', 'kelas_nama_tahun_unique')) {
            Schema::table('kelas', function (Blueprint $table) {
                $table->dropUnique('kelas_nama_tahun_unique');
            });
        }
    }
};
