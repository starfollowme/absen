<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MuridResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $jurusan = null;
        $tingkat = null;
        $namaKelas = null;
        if ($this->relationLoaded('kelas') && $this->kelas) {
            $namaKelas = $this->kelas->nama_kelas;
            // Ambil jurusan/tingkat jika tersedia di kolom kelas
            $jurusan = $this->kelas->jurusan ?? null;
            $tingkat = $this->kelas->tingkat ?? null;
        }

        // Tahun masuk dari relasi tahun ajaran jika ada
        $tahunMasuk = null;
        if ($this->relationLoaded('tahunAjaran') && $this->tahunAjaran) {
            $tahunMasuk = $this->tahunAjaran->tahun_mulai ?? ($this->tahunAjaran->nama_tahun ?? null);
        }

        return [
            'id' => $this->id,
            'nis' => $this->nis,
            'nama' => $this->nama,
            'kelas_id' => $this->kelas_id,
            'kelas' => [
                'id' => $this->kelas_id,
                'nama_kelas' => $namaKelas,
                'jurusan' => $jurusan,
                'tingkat' => $tingkat,
            ],
            'program_keahlian' => $jurusan, // alias agar konsisten dengan UI Flutter
            'tahun_masuk' => $tahunMasuk,
            'jenis_kelamin' => $this->jenis_kelamin,
            'alamat' => $this->alamat,
            'no_telp' => $this->no_telp,
            'gambar' => $this->gambar,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
