<?php

namespace App\Http\Resources;

use App\Models\Absensi;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AbsensiResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        // Eager load relationships if not already loaded
        $this->loadMissing(['murid.kelas', 'kelas']);

        return [
            'absensi_id' => $this->id,
            'nis' => $this->murid?->nis,
            'nama' => $this->murid?->nama,
            'kelas' => $this->kelas?->nama_kelas ?? $this->murid?->kelas?->nama_kelas,
            'waktu' => Absensi::formatWibTime($this->waktu_absen ?: $this->jam_datang, 'H:i:s'),
            'tanggal' => $this->tanggal,
            'status' => strtolower($this->status),
            'keterangan' => $this->keterangan,
            'bukti' => $this->bukti,
            'bukti_url' => $this->generateBuktiUrl($this->bukti),
        ];
    }

    /**
     * Generate proper bukti image URL
     */
    private function generateBuktiUrl($buktiPath)
    {
        if (!$buktiPath) {
            return null;
        }
        
        // Normalize the path
        $normalizedPath = ltrim($buktiPath, '/');
        
        // Generate absolute URL using current request host (works with ngrok)
        return url('/' . $normalizedPath);
    }
}
