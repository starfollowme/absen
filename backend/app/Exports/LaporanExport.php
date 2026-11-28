<?php

namespace App\Exports;

use App\Models\Absensi;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;

class LaporanExport implements FromCollection, WithHeadings
{
    protected $tanggalMulai;

    protected $tanggalAkhir;

    protected $kelasFilter;

    protected $tahunAjaranId;

    protected $kelasId;

    public function __construct($tanggalMulai, $tanggalAkhir, $kelasFilter = null, $tahunAjaranId = null, $kelasId = null)
    {
        $this->tanggalMulai = $tanggalMulai;
        $this->tanggalAkhir = $tanggalAkhir;
        $this->kelasFilter = $kelasFilter;
        $this->tahunAjaranId = $tahunAjaranId;
        $this->kelasId = $kelasId;
    }

    public function collection()
    {
        $query = DB::table('absensi')
            ->join('murid', 'absensi.murid_id', '=', 'murid.id')
            ->leftJoin('kelas', DB::raw('COALESCE(absensi.kelas_id, murid.kelas_id)'), '=', 'kelas.id')
            ->select(
                'absensi.tanggal',
                'murid.nis',
                'murid.nama as nama_murid',
                'kelas.nama_kelas',
                'absensi.status',
                'absensi.jam_datang',
                'absensi.waktu_absen',
                'absensi.keterangan'
            )
            ->whereBetween('absensi.tanggal', [$this->tanggalMulai, $this->tanggalAkhir]);

        if ($this->tahunAjaranId) {
            $query->where('absensi.tahun_ajaran_id', $this->tahunAjaranId);
        }

        // Add class filter if specified
        if ($this->kelasFilter) {
            $query->where('kelas.nama_kelas', $this->kelasFilter);
        } elseif ($this->kelasId) {
            $query->where('kelas.id', (int) $this->kelasId);
        }

        $data = $query->orderBy('absensi.tanggal', 'desc')
            ->orderBy('kelas.nama_kelas', 'asc')
            ->orderBy('murid.nama', 'asc')
            ->get();

        // Format the time data to WIB timezone without double +7h shift
        return $data->map(function ($item) {
            $waktu = $item->waktu_absen ?: $item->jam_datang;
            $waktuFormatted = Absensi::formatWibTime($waktu, 'H:i:s');

            return [
                'tanggal' => $item->tanggal,
                'nis' => $item->nis,
                'nama_murid' => $item->nama_murid,
                'nama_kelas' => $item->nama_kelas ?? '-',
                'status' => $item->status,
                'jam_datang' => $waktuFormatted ? $waktuFormatted.' WIB' : '-',
                'keterangan' => $item->keterangan ?: '-',
            ];
        });
    }

    public function headings(): array
    {
        return [
            'Tanggal',
            'NIS',
            'Nama Murid',
            'Kelas',
            'Status Kehadiran',
            'Jam Datang',
            'Keterangan'
        ];
    }
}
