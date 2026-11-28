<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Drop leftover legacy tables and kelas.wali_kelas_id foreign key/column.
     */
    public function up(): void
    {
        if (Schema::hasTable('personal_access_tokens')) {
            DB::table('personal_access_tokens')
                ->where('tokenable_type', 'App\\Models\\User')
                ->delete();
        }

        if (Schema::hasTable('kelas')) {
            foreach (Schema::getForeignKeys('kelas') as $foreignKey) {
                if (($foreignKey['columns'] ?? []) === ['wali_kelas_id'] && ! empty($foreignKey['name'])) {
                    Schema::table('kelas', function (Blueprint $table) use ($foreignKey) {
                        $table->dropForeign($foreignKey['name']);
                    });
                }
            }

            if (Schema::hasIndex('kelas', 'kelas_wali_index')) {
                Schema::table('kelas', function (Blueprint $table) {
                    $table->dropIndex('kelas_wali_index');
                });
            }

            if (Schema::hasColumn('kelas', 'wali_kelas_id')) {
                Schema::table('kelas', function (Blueprint $table) {
                    $table->dropColumn('wali_kelas_id');
                });
            }
        }

        Schema::dropIfExists('attendances');
        Schema::dropIfExists('faces');
        Schema::dropIfExists('semesters');
        Schema::dropIfExists('role_user');
        Schema::dropIfExists('password_reset_tokens');
        Schema::dropIfExists('users');
    }

    /**
     * Reverse the migrations cleanly.
     */
    public function down(): void
    {
        if (! Schema::hasTable('users')) {
            Schema::create('users', function (Blueprint $table) {
                $table->id();
                $table->string('nip')->unique();
                $table->string('name');
                $table->string('password');
                $table->string('no_telp')->nullable();
                $table->rememberToken();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('password_reset_tokens')) {
            Schema::create('password_reset_tokens', function (Blueprint $table) {
                $table->string('email')->primary();
                $table->string('token');
                $table->timestamp('created_at')->nullable();
            });
        }

        if (! Schema::hasTable('role_user')) {
            Schema::create('role_user', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
                $table->foreignId('role_id')->constrained('roles')->onDelete('cascade');
                $table->timestamps();
            });
        }

        if (Schema::hasTable('kelas') && ! Schema::hasColumn('kelas', 'wali_kelas_id')) {
            Schema::table('kelas', function (Blueprint $table) {
                $table->unsignedBigInteger('wali_kelas_id')->nullable()->after('tingkat');
                $table->foreign('wali_kelas_id')->references('id')->on('users')->onDelete('set null');
            });
        }
    }
};
