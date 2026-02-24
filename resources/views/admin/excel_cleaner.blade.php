@extends('layout.admin')
@section('title', 'Excel Cleaner Tool')

@section('content')
<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h3 class="mb-0">Excel Cleaner Tool</h3>
    </div>

    <div class="row">
        <div class="col-md-8 mx-auto">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">Clean Excel Data for Import</h5>
                </div>
                <div class="card-body">
                    <p class="card-text">
                        Upload your Excel file with student data. This tool will:
                    </p>
                    <ul>
                        <li>Extract only the required columns: <strong>nis</strong>, <strong>nama</strong>, <strong>kelas</strong></li>
                        <li>Ensure headers are lowercase</li>
                        <li>Preserve leading zeros in NIS numbers</li>
                        <li>Remove empty rows and unnecessary columns</li>
                    </ul>

                    @if (session('success'))
                        <div class="alert alert-success alert-dismissible fade show" role="alert">
                            {{ session('success') }}
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                    @endif

                    @if (session('error'))
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            {{ session('error') }}
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                    @endif

                    <form action="{{ route('admin.excel.clean') }}" method="POST" enctype="multipart/form-data">
                        @csrf
                        <div class="mb-3">
                            <label for="excel_file" class="form-label">Select Excel File</label>
                            <input type="file" class="form-control" id="excel_file" name="excel_file" accept=".xlsx,.xls,.csv" required>
                            <div class="form-text">Supported formats: .xlsx, .xls, .csv</div>
                        </div>

                        <div class="mb-3">
                            <label for="output_filename" class="form-label">Output File Name</label>
                            <input type="text" class="form-control" id="output_filename" name="output_filename" value="cleaned_student_data.xlsx">
                            <div class="form-text">The cleaned file will be saved with this name</div>
                        </div>

                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-broom me-1"></i> Clean Excel Data
                        </button>
                    </form>
                </div>
            </div>

            @if (isset($cleanedFile))
            <div class="card mt-4">
                <div class="card-header">
                    <h5 class="card-title mb-0">Cleaned File Ready</h5>
                </div>
                <div class="card-body">
                    <p>Your Excel file has been cleaned and is ready for import.</p>
                    <a href="{{ route('admin.excel.download', ['filename' => $cleanedFile]) }}" class="btn btn-success">
                        <i class="fas fa-download me-1"></i> Download Cleaned File
                    </a>
                </div>
            </div>
            @endif
        </div>
    </div>
</div>
@endsection