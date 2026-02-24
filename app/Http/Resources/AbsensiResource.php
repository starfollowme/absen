<?php
namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

class AbsensiResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        // Eager load relationships if not already loaded
        $this->loadMissing(['murid.kelas']);

        return [
            'absensi_id' => $this->id,
            'nis' => $this->murid->nis,
            'nama' => $this->murid->nama,
            'kelas' => $this->murid->kelas->nama_kelas,
            'waktu' => $this->waktu_absen ? 
                \Carbon\Carbon::parse($this->waktu_absen)->setTimezone('Asia/Jakarta')->format('H:i:s') : 
                ($this->jam_datang ? \Carbon\Carbon::parse($this->jam_datang)->setTimezone('Asia/Jakarta')->format('H:i:s') : null),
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
