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
        Schema::table('murid', function (Blueprint $table) {
            // Add authentication fields
            $table->string('password')->after('nama');
            $table->string('no_telp', 15)->nullable()->after('gambar');
            $table->text('alamat')->nullable()->after('no_telp');
            $table->rememberToken()->after('alamat');
            
            // Add tahun_ajaran_id if not exists
            if (!Schema::hasColumn('murid', 'tahun_ajaran_id')) {
                $table->unsignedBigInteger('tahun_ajaran_id')->after('kelas_id');
                $table->foreign('tahun_ajaran_id')->references('id')->on('tahun_ajaran')->onDelete('cascade');
            }
            
            // Add is_hibernated if not exists
            if (!Schema::hasColumn('murid', 'is_hibernated')) {
                $table->boolean('is_hibernated')->default(false)->after('tahun_ajaran_id');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('murid', function (Blueprint $table) {
            $table->dropColumn(['password', 'no_telp', 'alamat', 'remember_token']);
            
            if (Schema::hasColumn('murid', 'tahun_ajaran_id')) {
                $table->dropForeign(['tahun_ajaran_id']);
                $table->dropColumn('tahun_ajaran_id');
            }
            
            if (Schema::hasColumn('murid', 'is_hibernated')) {
                $table->dropColumn('is_hibernated');
            }
        });
    }
};
