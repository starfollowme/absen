<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;
use Carbon\Carbon;

class AbsensiByKelasResource extends JsonResource
{
    /**
     * Resource ini menerima instance Model Murid
     * dengan relasi 'absensi' (sudah difilter per tanggal) dan idealnya 'kelas'.
     */
    public function toArray(Request $request): array
    {
        // Ambil record absensi (satu hasil untuk tanggal yang sudah difilter di controller)
        $absensiCollection = $this->whenLoaded('absensi', $this->absensi);
        $record = $absensiCollection && $absensiCollection->count() > 0 ? $absensiCollection->first() : null;

        // Ambil relasi kelas jika sudah diload
        $kelas = $this->relationLoaded('kelas') ? $this->kelas : null;

        return [
            'murid_id'   => $this->id,
            'nis'        => $this->nis,
            'nama'       => $this->nama,
            'kelas'      => $kelas ? $kelas->nama_kelas : null,

            // Field absensi harian (bisa null kalau belum ada)
            'tanggal'    => $record ? (string) $record->tanggal : null,
            // 'waktu' adalah alias dari jam_datang (format HH:mm:ss)
            'waktu'      => ($record && $record->jam_datang)
                                ? Carbon::parse($record->jam_datang)->format('H:i:s')
                                : null,
            'status'     => $record ? $record->status : null,
            'keterangan' => $record ? $record->keterangan : null,

            // Bukti file & URL publik
            // Catatan: kolom `bukti` kita simpan sebagai path relatif seperti
            // `upload/bukti/xxxxx.jpg` yang berada di dalam public/. Karena itu,
            // URL yang benar adalah base URL + path tersebut (bukan storage/....)
            'bukti'      => $record ? $record->bukti : null,
            'bukti_url'  => ($record && $record->bukti)
                                ? url('/' . ltrim($record->bukti, '/'))
                                : null,
        ];
    }
}
