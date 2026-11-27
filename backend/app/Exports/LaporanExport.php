<?php

namespace App\Exports;

use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Carbon\Carbon;

class LaporanExport implements FromCollection, WithHeadings
{
    protected $tanggalMulai;
    protected $tanggalAkhir;
    protected $kelasFilter;

    public function __construct($tanggalMulai, $tanggalAkhir, $kelasFilter = null)
    {
        $this->tanggalMulai = $tanggalMulai;
        $this->tanggalAkhir = $tanggalAkhir;
        $this->kelasFilter = $kelasFilter;
    }

    public function collection()
    {
        $query = DB::table('absensi')
            ->join('murid', 'absensi.murid_id', '=', 'murid.id')
            ->join('kelas', 'murid.kelas_id', '=', 'kelas.id')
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

        // Add class filter if specified
        if ($this->kelasFilter) {
            $query->where('kelas.nama_kelas', $this->kelasFilter);
        }

        $data = $query->orderBy('absensi.tanggal', 'desc')
            ->orderBy('kelas.nama_kelas', 'asc')
            ->orderBy('murid.nama', 'asc')
            ->get();

        // Format the time data to WIB timezone
        return $data->map(function($item) {
            $waktu = $item->waktu_absen ?: $item->jam_datang;
            $waktuFormatted = $waktu ? Carbon::parse($waktu)->setTimezone('Asia/Jakarta')->format('H:i:s') . ' WIB' : '-';
            
            return [
                'tanggal' => $item->tanggal,
                'nis' => $item->nis,
                'nama_murid' => $item->nama_murid,
                'nama_kelas' => $item->nama_kelas,
                'status' => $item->status,
                'jam_datang' => $waktuFormatted,
                'keterangan' => $item->keterangan ?: '-'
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
