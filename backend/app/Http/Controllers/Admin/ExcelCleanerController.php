<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Cell\DataType;

class ExcelCleanerController extends Controller
{
    /**
     * Show the Excel cleaner interface
     */
    public function index()
    {
        return view('admin.excel_cleaner');
    }

    /**
     * Clean the uploaded Excel file
     */
    public function clean(Request $request)
    {
        $request->validate([
            'excel_file' => 'required|mimes:xlsx,xls,csv|max:10240', // 10MB max
            'output_filename' => 'required|string|max:255'
        ]);

        try {
            $file = $request->file('excel_file');
            $outputFilename = $request->input('output_filename');
            
            // Ensure the output filename has the correct extension
            if (!str_ends_with(strtolower($outputFilename), '.xlsx')) {
                $outputFilename .= '.xlsx';
            }

            // Store the uploaded file temporarily
            $tempPath = $file->store('temp');
            $inputFilePath = storage_path('app/' . $tempPath);
            
            // Clean the Excel file
            $outputFilePath = storage_path('app/temp/' . $outputFilename);
            
            if ($this->cleanExcelForImport($inputFilePath, $outputFilePath)) {
                // Store the cleaned file
                $cleanedFilePath = 'cleaned/' . $outputFilename;
                Storage::copy('temp/' . $outputFilename, $cleanedFilePath);
                
                // Clean up temporary files
                Storage::delete($tempPath);
                Storage::delete('temp/' . $outputFilename);
                
                return redirect()->back()->with('success', 'Excel file cleaned successfully!')->with('cleaned_file', $outputFilename);
            } else {
                return redirect()->back()->with('error', 'Failed to clean the Excel file. Please check the file format and try again.');
            }
        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Error processing file: ' . $e->getMessage());
        }
    }

    /**
     * Download the cleaned Excel file
     */
    public function download($filename)
    {
        $filePath = 'cleaned/' . $filename;
        
        if (!Storage::exists($filePath)) {
            return redirect()->back()->with('error', 'File not found.');
        }
        
        return Storage::download($filePath);
    }

    /**
     * Clean Excel data for import into school attendance system
     */
    private function cleanExcelForImport($inputFile, $outputFile)
    {
        try {
            // Load the Excel file
            $spreadsheet = IOFactory::load($inputFile);
            $worksheet = $spreadsheet->getActiveSheet();
            
            // Get the highest row and column
            $highestRow = $worksheet->getHighestRow();
            $highestColumn = $worksheet->getHighestColumn();
            $highestColumnIndex = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::columnIndexFromString($highestColumn);
            
            // Find column indices for nis, nama, kelas (case-insensitive)
            $nisCol = null;
            $namaCol = null;
            $kelasCol = null;
            
            // Check the first row for headers
            for ($col = 1; $col <= $highestColumnIndex; $col++) {
                $cellValue = $worksheet->getCellByColumnAndRow($col, 1)->getValue();
                $header = strtolower(trim($cellValue ?? ''));
                
                switch ($header) {
                    case 'nis':
                    case 'no induk':
                    case 'no.induk':
                    case 'nomor induk':
                    case 'nomor_induk':
                        $nisCol = $col;
                        break;
                    case 'nama':
                    case 'nama siswa':
                    case 'nama_siswa':
                    case 'name':
                        $namaCol = $col;
                        break;
                    case 'kelas':
                    case 'class':
                    case 'kelas siswa':
                    case 'kelas_siswa':
                        $kelasCol = $col;
                        break;
                }
            }
            
            // If we can't find the columns, try to guess based on common positions
            if ($nisCol === null && $namaCol === null && $kelasCol === null) {
                // Assume first few columns might be what we need
                if ($highestColumnIndex >= 3) {
                    $nisCol = 1;   // First column
                    $namaCol = 2;  // Second column
                    $kelasCol = 3; // Third column
                }
            }
            
            if ($nisCol === null || $namaCol === null || $kelasCol === null) {
                throw new \Exception("Could not find required columns (nis, nama, kelas) in the Excel file");
            }
            
            // Create new spreadsheet with cleaned data
            $newSpreadsheet = new Spreadsheet();
            $newWorksheet = $newSpreadsheet->getActiveSheet();
            
            // Set headers (lowercase as required)
            $newWorksheet->setCellValue('A1', 'nis');
            $newWorksheet->setCellValue('B1', 'nama');
            $newWorksheet->setCellValue('C1', 'kelas');
            
            // Copy data rows
            $outputRow = 2;
            for ($row = 2; $row <= $highestRow; $row++) {
                // Check if row is empty
                $isEmptyRow = true;
                for ($col = 1; $col <= $highestColumnIndex; $col++) {
                    $cellValue = $worksheet->getCellByColumnAndRow($col, $row)->getValue();
                    if (!empty(trim($cellValue ?? ''))) {
                        $isEmptyRow = false;
                        break;
                    }
                }
                
                // Skip empty rows
                if ($isEmptyRow) {
                    continue;
                }
                
                // Get values from required columns
                $nis = $worksheet->getCellByColumnAndRow($nisCol, $row)->getValue();
                $nama = $worksheet->getCellByColumnAndRow($namaCol, $row)->getValue();
                $kelas = $worksheet->getCellByColumnAndRow($kelasCol, $row)->getValue();
                
                // Skip rows with missing required data
                if (empty(trim($nis ?? '')) || empty(trim($nama ?? '')) || empty(trim($kelas ?? ''))) {
                    continue;
                }
                
                // Set values in new spreadsheet
                $newWorksheet->setCellValueExplicit('A' . $outputRow, $nis, DataType::TYPE_STRING);
                $newWorksheet->setCellValue('B' . $outputRow, $nama);
                $newWorksheet->setCellValue('C' . $outputRow, $kelas);
                
                $outputRow++;
            }
            
            // Set column widths for better readability
            $newWorksheet->getColumnDimension('A')->setWidth(15);
            $newWorksheet->getColumnDimension('B')->setWidth(30);
            $newWorksheet->getColumnDimension('C')->setWidth(15);
            
            // Save the cleaned Excel file
            $writer = new Xlsx($newSpreadsheet);
            $writer->save($outputFile);
            
            return true;
            
        } catch (\Exception $e) {
            \Log::error('Excel cleaning error: ' . $e->getMessage());
            return false;
        }
    }
}