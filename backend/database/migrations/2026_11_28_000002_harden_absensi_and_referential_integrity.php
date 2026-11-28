<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Harden database schema: snapshot absensi.kelas_id, replace cascade with restrict
     * on master/historical tables, drop duplicate indexes, and allow multi-subject assignments.
     */
    public function up(): void
    {
        if (Schema::hasTable('absensi')) {
            if (! Schema::hasColumn('absensi', 'kelas_id')) {
                Schema::table('absensi', function (Blueprint $table) {
                    $table->unsignedBigInteger('kelas_id')->nullable()->after('murid_id');
                });
            }

            if (Schema::hasColumn('absensi', 'kelas_id') && Schema::hasTable('murid')) {
                DB::statement(
                    'UPDATE absensi SET kelas_id = (SELECT kelas_id FROM murid WHERE murid.id = absensi.murid_id) WHERE kelas_id IS NULL'
                );
            }

            if (! $this->hasForeignKeyOnColumn('absensi', 'kelas_id')) {
                Schema::table('absensi', function (Blueprint $table) {
                    $table->foreign('kelas_id', 'absensi_kelas_id_foreign')
                        ->references('id')
                        ->on('kelas')
                        ->nullOnDelete();
                });
            }

            if (! Schema::hasIndex('absensi', 'absensi_kelas_tanggal_index')) {
                Schema::table('absensi', function (Blueprint $table) {
                    $table->index(['kelas_id', 'tanggal'], 'absensi_kelas_tanggal_index');
                });
            }

            if (! Schema::hasIndex('absensi', 'absensi_tahun_kelas_tanggal_index')) {
                Schema::table('absensi', function (Blueprint $table) {
                    $table->index(['tahun_ajaran_id', 'kelas_id', 'tanggal'], 'absensi_tahun_kelas_tanggal_index');
                });
            }

            // Ensure FK backing indexes exist before dropping redundant duplicate indexes.
            if (! Schema::hasIndex('absensi', 'absensi_guru_id_tanggal_index')) {
                Schema::table('absensi', function (Blueprint $table) {
                    $table->index(['guru_id', 'tanggal'], 'absensi_guru_id_tanggal_index');
                });
            }

            foreach (['absensi_murid_date_index', 'absensi_murid_id_tanggal_index', 'absensi_user_date_index'] as $redundantIndex) {
                if (Schema::hasIndex('absensi', $redundantIndex)) {
                    Schema::table('absensi', function (Blueprint $table) use ($redundantIndex) {
                        $table->dropIndex($redundantIndex);
                    });
                }
            }
        }

        if (DB::getDriverName() !== 'sqlite') {
            $this->replaceForeignKey('kelas', 'tahun_ajaran_id', 'tahun_ajaran', 'restrict');
            $this->replaceForeignKey('murid', 'kelas_id', 'kelas', 'restrict');
            $this->replaceForeignKey('murid', 'tahun_ajaran_id', 'tahun_ajaran', 'restrict');
            $this->replaceForeignKey('absensi', 'murid_id', 'murid', 'restrict');
            $this->replaceForeignKey('absensi', 'tahun_ajaran_id', 'tahun_ajaran', 'restrict');
        }

        if (Schema::hasTable('guru_mapel_assignments')) {
            DB::table('guru_mapel_assignments')
                ->whereNull('mapel')
                ->update(['mapel' => '']);

            Schema::table('guru_mapel_assignments', function (Blueprint $table) {
                $table->string('mapel', 100)->default('')->nullable(false)->change();
            });

            // Create the wider unique index (leading with guru_id) BEFORE dropping the old one so MySQL FK stays backed.
            if (! Schema::hasIndex('guru_mapel_assignments', 'guru_kelas_tahun_mapel_unique')) {
                Schema::table('guru_mapel_assignments', function (Blueprint $table) {
                    $table->unique(['guru_id', 'kelas_id', 'tahun_ajaran_id', 'mapel'], 'guru_kelas_tahun_mapel_unique');
                });
            }

            if (Schema::hasIndex('guru_mapel_assignments', 'guru_kelas_tahun_unique')) {
                Schema::table('guru_mapel_assignments', function (Blueprint $table) {
                    $table->dropUnique('guru_kelas_tahun_unique');
                });
            }
        }
    }

    /**
     * Reverse schema hardening cleanly.
     */
    public function down(): void
    {
        if (Schema::hasTable('guru_mapel_assignments')) {
            if (! Schema::hasIndex('guru_mapel_assignments', 'guru_kelas_tahun_unique')) {
                Schema::table('guru_mapel_assignments', function (Blueprint $table) {
                    $table->unique(['guru_id', 'kelas_id', 'tahun_ajaran_id'], 'guru_kelas_tahun_unique');
                });
            }

            if (Schema::hasIndex('guru_mapel_assignments', 'guru_kelas_tahun_mapel_unique')) {
                Schema::table('guru_mapel_assignments', function (Blueprint $table) {
                    $table->dropUnique('guru_kelas_tahun_mapel_unique');
                });
            }

            Schema::table('guru_mapel_assignments', function (Blueprint $table) {
                $table->string('mapel', 255)->nullable()->default(null)->change();
            });
        }

        if (DB::getDriverName() !== 'sqlite') {
            $this->replaceForeignKey('absensi', 'tahun_ajaran_id', 'tahun_ajaran', 'cascade');
            $this->replaceForeignKey('absensi', 'murid_id', 'murid', 'cascade');
            $this->replaceForeignKey('murid', 'tahun_ajaran_id', 'tahun_ajaran', 'cascade');
            $this->replaceForeignKey('murid', 'kelas_id', 'kelas', 'cascade');
            $this->replaceForeignKey('kelas', 'tahun_ajaran_id', 'tahun_ajaran', 'cascade');
        }

        if (Schema::hasTable('absensi')) {
            if (! Schema::hasIndex('absensi', 'absensi_murid_id_tanggal_index')) {
                Schema::table('absensi', function (Blueprint $table) {
                    $table->index(['murid_id', 'tanggal'], 'absensi_murid_id_tanggal_index');
                });
            }

            foreach (['absensi_tahun_kelas_tanggal_index', 'absensi_kelas_tanggal_index'] as $idx) {
                if (Schema::hasIndex('absensi', $idx)) {
                    Schema::table('absensi', function (Blueprint $table) use ($idx) {
                        $table->dropIndex($idx);
                    });
                }
            }

            foreach (Schema::getForeignKeys('absensi') as $fk) {
                if (($fk['columns'] ?? []) === ['kelas_id'] && ! empty($fk['name'])) {
                    Schema::table('absensi', function (Blueprint $table) use ($fk) {
                        $table->dropForeign($fk['name']);
                    });
                }
            }

            if (Schema::hasColumn('absensi', 'kelas_id')) {
                Schema::table('absensi', function (Blueprint $table) {
                    $table->dropColumn('kelas_id');
                });
            }
        }
    }

    private function hasForeignKeyOnColumn(string $table, string $column): bool
    {
        foreach (Schema::getForeignKeys($table) as $fk) {
            if (($fk['columns'] ?? []) === [$column]) {
                return true;
            }
        }

        return false;
    }

    private function replaceForeignKey(string $table, string $column, string $referencedTable, string $onDelete): void
    {
        if (! Schema::hasTable($table) || ! Schema::hasColumn($table, $column)) {
            return;
        }

        $matchedFk = null;
        foreach (Schema::getForeignKeys($table) as $fk) {
            if (($fk['columns'] ?? []) === [$column]) {
                $matchedFk = $fk;
                break;
            }
        }

        if ($matchedFk && strtolower((string) ($matchedFk['on_delete'] ?? '')) === strtolower($onDelete)) {
            return;
        }

        Schema::table($table, function (Blueprint $blueprint) use ($matchedFk, $column, $referencedTable, $onDelete) {
            if ($matchedFk && ! empty($matchedFk['name'])) {
                $blueprint->dropForeign($matchedFk['name']);
            }

            $fkDefinition = $blueprint->foreign($column)
                ->references('id')
                ->on($referencedTable);

            match (strtolower($onDelete)) {
                'restrict' => $fkDefinition->restrictOnDelete(),
                'set null' => $fkDefinition->nullOnDelete(),
                default => $fkDefinition->cascadeOnDelete(),
            };
        });
    }
};
