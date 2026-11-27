<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('murid', function (Blueprint $table) {
            if (!Schema::hasColumn('murid', 'jenis_kelamin')) {
                $table->string('jenis_kelamin')->nullable()->after('alamat');
            }
        });
    }

    public function down(): void
    {
        Schema::table('murid', function (Blueprint $table) {
            if (Schema::hasColumn('murid', 'jenis_kelamin')) {
                $table->dropColumn('jenis_kelamin');
            }
        });
    }
};

