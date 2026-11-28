<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Guru;
use App\Models\TahunAjaran;
use App\Models\WaliKelasAssignment;
use App\Http\Middleware\AcademicYearMiddleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Exception;

class GuruController extends Controller
{
    // Menampilkan daftar semua guru
    public function index(Request $request)
    {
        // Get current academic year for filtering assignments
        $tahunAjaranId = AcademicYearMiddleware::getCurrentAcademicYearId($request);
        
        // Ambil dari tabel guru (struktur baru)
        $query = Guru::query();
        
        // If academic year is selected, include assignment info
        if ($tahunAjaranId) {
            $query->with([
                'activeWaliKelasAssignments' => function($q) use ($tahunAjaranId) {
                    $q->where('tahun_ajaran_id', $tahunAjaranId)
                      ->where('is_active', true)
                      ->where('is_hibernated', false)
                      ->with('kelas');
                }
            ]);
        } else {
            $query->with([]);
        }
        
        $guru = $query->latest()->paginate(10);
        
        // Get current academic year for display
        $currentAcademicYear = AcademicYearMiddleware::getCurrentAcademicYear($request);
        
        return view('admin.guru.index', compact('guru', 'currentAcademicYear'));
    }

    // Menampilkan form untuk membuat guru baru
    public function create()
    {
        return view('admin.guru.create');
    }

    // Menyimpan data guru baru
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:gurus,email'],
            'nip' => ['required', 'string', 'max:20', 'unique:gurus,nip'],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
            'role' => ['required', 'string', 'in:guru,walikelas'],
        ]);

        try {
            DB::transaction(function () use ($validated) {
                // Buat record guru pada tabel gurus
                Guru::create([
                    'nama' => $validated['name'],
                    'email' => $validated['email'],
                    'nip' => $validated['nip'],
                    'password' => $validated['password'],
                    'is_wali_kelas' => $validated['role'] === 'walikelas',
                ]);
            });

            return redirect()->route('admin.guru.index')->with('success', 'Guru berhasil ditambahkan.');
        } catch (\Exception $e) {
            return redirect()->back()
                ->withInput()
                ->with('error', 'Terjadi kesalahan: ' . $e->getMessage());
        }
    }

    // Menampilkan form untuk mengedit data guru
    public function edit(Guru $guru)
    {
        // Tidak perlu cek role; gunakan flag is_wali_kelas
        return view('admin.guru.edit', compact('guru'));
    }

    // Mengupdate data guru
    public function update(Request $request, Guru $guru)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:gurus,email,'.$guru->id],
            'nip' => ['required', 'string', 'max:20', 'unique:gurus,nip,'.$guru->id],
            'password' => ['nullable', 'string', 'min:6', 'confirmed'],
            'role' => ['required', 'string', 'in:guru,walikelas'],
        ]);

        try {
            DB::transaction(function () use ($validated, $guru) {
                $updateData = [
                    'nama' => $validated['name'],
                    'email' => $validated['email'],
                    'nip' => $validated['nip'],
                    'is_wali_kelas' => $validated['role'] === 'walikelas',
                ];

                // Only update password if provided
                if (!empty($validated['password'])) {
                    $updateData['password'] = Hash::make($validated['password']);
                }

                $guru->update($updateData);
            });

            return redirect()->route('admin.guru.index')->with('success', 'Data guru berhasil diperbarui.');
        } catch (\Exception $e) {
            return redirect()->back()
                ->withInput()
                ->with('error', 'Terjadi kesalahan: ' . $e->getMessage());
        }
    }

    // Menghapus data guru
    public function destroy(Guru $guru)
    {
        try {
            DB::transaction(function () use ($guru) {
                $guru->tokens()->delete();
                $guru->waliKelasAssignments()->delete();
                $guru->guruMapelAssignments()->delete();
                $guru->delete();
            });

            return redirect()->route('admin.guru.index')->with('success', 'Guru berhasil dihapus.');
        } catch (\Exception $e) {
            return redirect()->route('admin.guru.index')
                ->with('error', 'Terjadi kesalahan saat menghapus guru: '.$e->getMessage());
        }
    }
    
    /**
     * Menampilkan form untuk import guru
     */
    public function showImportForm()
    {
        // Sertakan tahun ajaran aktif agar blade tidak undefined variable
        $currentAcademicYear = TahunAjaran::getActive();
        return view('admin.guru.import', compact('currentAcademicYear'));
    }
    
    /**
     * Download template Excel untuk import guru
     */
    public function downloadTemplate()
    {
        $templatePath = resource_path('templates/guru_template.xlsx');
        
        // Jika template tidak ada, buat template sederhana
        if (!file_exists($templatePath)) {
            $this->createTemplate($templatePath);
        }
        
        return response()->download($templatePath, 'template_import_guru.xlsx');
    }
    
    /**
     * Buat template Excel sederhana untuk import guru
     */
    protected function createTemplate($path)
    {
        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        
        // Set headers
        $headers = ['Nama', 'Email', 'NIP', 'Password', 'Role', 'No_Telp', 'Alamat', 'Kelas'];
        $sheet->fromArray($headers, null, 'A1');
        
        // Add sample data
        $sampleData = [
            ['Budi Santoso', 'budi@example.com', '123456789', 'password123', 'guru', '08123456789', 'Jl. Merdeka 123', ''],
            ['Ani Wijaya', 'ani@example.com', '987654321', 'password123', 'walikelas', '08198765432', 'Jl. Sudirman 456', '12 RPL 1'],
        ];
        
        $row = 2;
        foreach ($sampleData as $data) {
            $sheet->fromArray($data, null, 'A'.$row);
            $row++;
        }
        
        // Style the headers
        $sheet->getStyle('A1:H1')->getFont()->setBold(true);
        $sheet->getStyle('A1:H1')->getFill()
            ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
            ->getStartColor()->setARGB('FFE0E0E0');
        
        // Auto-size columns
        foreach (range('A', 'H') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }
        
        // Create directory if not exists
        $directory = dirname($path);
        if (!file_exists($directory)) {
            mkdir($directory, 0755, true);
        }
        
        $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);
        $writer->save($path);
    }
    
    /**
     * Proses import guru dari Excel
     */
    public function import(Request $request)
    {
        $request->validate([
            'file' => 'required|mimes:xlsx,xls|max:5120', // Max 5MB
            'auto_assign' => 'boolean'
        ]);
        
        try {
            DB::beginTransaction();
            
            $file = $request->file('file');
            $spreadsheet = IOFactory::load($file->getPathname());
            $worksheet = $spreadsheet->getActiveSheet();
            $rows = $worksheet->toArray();
            
            // Remove header row
            array_shift($rows);
            
            $importResults = [
                'success' => 0,
                'errors' => 0,
                'skipped' => 0,
                'details' => []
            ];
            
            $currentAcademicYear = TahunAjaran::getActive();
            $autoAssign = $request->boolean('auto_assign');
            
            foreach ($rows as $index => $row) {
                $rowNumber = $index + 2; // +2 because we removed header and Excel is 1-indexed
                
                // Skip empty rows
                if (empty(array_filter($row))) {
                    continue;
                }
                
                try {
                    $result = $this->processGuruRow($row, $rowNumber, $currentAcademicYear, $autoAssign);
                    
                    if ($result['status'] === 'success') {
                        $importResults['success']++;
                    } elseif ($result['status'] === 'skipped') {
                        $importResults['skipped']++;
                        $importResults['details'][] = "Baris {$rowNumber}: {$result['message']}";
                    } else {
                        $importResults['errors']++;
                        $importResults['details'][] = "Baris {$rowNumber}: {$result['message']}";
                    }
                    
                } catch (Exception $e) {
                    $importResults['errors']++;
                    $importResults['details'][] = "Baris {$rowNumber}: {$e->getMessage()}";
                    
                    Log::warning('Import guru error on row ' . $rowNumber, [
                        'row_data' => $row,
                        'error' => $e->getMessage()
                    ]);
                }
            }
            
            DB::commit();
            
            // Prepare success message
            $message = "Import selesai: {$importResults['success']} berhasil";
            if ($importResults['skipped'] > 0) {
                $message .= ", {$importResults['skipped']} dilewati";
            }
            if ($importResults['errors'] > 0) {
                $message .= ", {$importResults['errors']} gagal";
            }
            
            $alertType = $importResults['errors'] > 0 ? 'warning' : 'success';
            
            return redirect()->route('admin.guru.index')
                           ->with($alertType, $message)
                           ->with('import_details', $importResults['details']);
                           
        } catch (Exception $e) {
            DB::rollback();
            
            Log::error('Import guru failed', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            
            return redirect()->back()
                           ->with('error', 'Import gagal: ' . $e->getMessage())
                           ->withInput();
        }
    }
    
    /**
     * Proses satu baris data guru
     */
    protected function processGuruRow($row, $rowNumber, $currentAcademicYear, $autoAssign = false)
    {
        // Expected columns: Nama, Email, NIP, Password, Role, No_Telp, Alamat, Kelas (optional)
        list($nama, $email, $nip, $password, $role, $noTelp, $alamat, $kelas) = array_pad($row, 8, null);
        
        // Validate required fields
        if (empty($nama) || empty($email) || empty($nip) || empty($role)) {
            return [
                'status' => 'error',
                'message' => 'Kolom nama, email, NIP, dan role harus diisi'
            ];
        }
        
        // Validate role
        if (!in_array(strtolower($role), ['guru', 'walikelas'])) {
            return [
                'status' => 'error',
                'message' => 'Role harus "guru" atau "walikelas"'
            ];
        }
        
        // Check if guru already exists
        $existingUser = Guru::where('email', $email)
                           ->orWhere('nip', $nip)
                           ->first();
        
        if ($existingUser) {
            return [
                'status' => 'skipped',
                'message' => "User dengan email {$email} atau NIP {$nip} sudah ada"
            ];
        }
        
        // Create guru
        $userData = [
            'nama' => $nama,
            'email' => $email,
            'nip' => $nip,
            'password' => $password ?: 'password123', // Mutator will hash
            'no_telp' => $noTelp,
            'alamat' => $alamat,
            'is_wali_kelas' => strtolower($role) === 'walikelas',
        ];
        
        $user = Guru::create($userData);
        
        // Auto assign to class if specified and academic year is active
        if ($autoAssign && !empty($kelas) && $currentAcademicYear && strtolower($role) === 'walikelas') {
            try {
                $this->assignToClass($user, $kelas, $currentAcademicYear);
            } catch (Exception $e) {
                // Log but don't fail the import
                Log::warning('Failed to assign teacher to class', [
                    'guru_id' => $user->id,
                    'class_name' => $kelas,
                    'error' => $e->getMessage()
                ]);
            }
        }
        
        return [
            'status' => 'success',
            'message' => "Guru {$nama} berhasil dibuat"
        ];
    }
    
    /**
     * Assign guru ke kelas
     */
    protected function assignToClass($guru, $kelasName, $tahunAjaran)
    {
        // Find class by name in current academic year
        $kelas = \App\Models\Kelas::where('nama_kelas', $kelasName)
                                  ->where('tahun_ajaran_id', $tahunAjaran->id)
                                  ->where('is_hibernated', false)
                                  ->first();
        
        if (!$kelas) {
            throw new Exception("Kelas {$kelasName} tidak ditemukan di tahun ajaran {$tahunAjaran->nama_tahun}");
        }
        
        // Check if user can add more classes
        if (!$guru->canAddMoreClasses($tahunAjaran->id)) {
            throw new Exception("Guru sudah mencapai batas maksimal " . WaliKelasAssignment::MAX_CLASSES_PER_TEACHER . " kelas");
        }
        
        // Check if class already has a teacher
        $existingAssignment = WaliKelasAssignment::where('kelas_id', $kelas->id)
                                                 ->where('tahun_ajaran_id', $tahunAjaran->id)
                                                 ->where('is_active', true)
                                                 ->where('is_hibernated', false)
                                                 ->first();
        
        if ($existingAssignment) {
            throw new Exception("Kelas {$kelasName} sudah memiliki wali kelas");
        }
        
        // Create assignment
        WaliKelasAssignment::create([
            'guru_id' => $guru->id,
            'kelas_id' => $kelas->id,
            'tahun_ajaran_id' => $tahunAjaran->id,
            'is_active' => true,
            'is_hibernated' => false,
        ]);
    }
}
