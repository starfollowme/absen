<div class="modal fade" id="activateYearModal-{{ $tahunAjaran->id }}" tabindex="-1" aria-labelledby="activateYearModalLabel-{{ $tahunAjaran->id }}" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <form action="{{ route('admin.tahun-ajaran.activate', $tahunAjaran->id) }}" method="POST">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title fw-bold" id="activateYearModalLabel-{{ $tahunAjaran->id }}">
                        Konfirmasi Pergantian Tahun Ajaran
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    @if (! empty($preview) && ($preview['has_previous_year'] ?? false))
                        <div class="alert alert-info mb-3">
                            Mengaktifkan <strong>{{ $tahunAjaran->nama_tahun }}</strong> akan mengarsipkan (hibernasi)
                            periode sebelumnya <strong>{{ $preview['previous_year_name'] }}</strong> dan menyiapkan
                            transisi data berikut:
                        </div>

                        <ul class="list-group mb-3">
                            <li class="list-group-item d-flex justify-content-between align-items-center">
                                <span>Salin struktur kelas (Tingkat 10, 11, 12)</span>
                                <span class="badge bg-primary-subtle text-primary-emphasis">{{ $preview['classes_to_copy'] }} kelas</span>
                            </li>
                            <li class="list-group-item d-flex justify-content-between align-items-center">
                                <span>Murid naik kelas 10 → 11</span>
                                <span class="badge bg-success-subtle text-success-emphasis">{{ $preview['promote_10_to_11'] }} murid</span>
                            </li>
                            <li class="list-group-item d-flex justify-content-between align-items-center">
                                <span>Murid naik kelas 11 → 12</span>
                                <span class="badge bg-success-subtle text-success-emphasis">{{ $preview['promote_11_to_12'] }} murid</span>
                            </li>
                            <li class="list-group-item d-flex justify-content-between align-items-center">
                                <span>Murid kelas 12 diluluskan (status lulus &amp; token dicabut)</span>
                                <span class="badge bg-secondary-subtle text-secondary-emphasis">{{ $preview['graduate_12'] }} murid</span>
                            </li>
                            <li class="list-group-item d-flex justify-content-between align-items-center">
                                <span>Penugasan wali kelas dimigrasikan ke kelas padanan</span>
                                <span class="badge bg-info-subtle text-info-emphasis">{{ $preview['wali_to_migrate'] }} penugasan</span>
                            </li>
                            <li class="list-group-item d-flex justify-content-between align-items-center">
                                <span>Penugasan guru mapel aktif periode lalu dinonaktifkan</span>
                                <span class="badge bg-warning-subtle text-warning-emphasis">{{ $preview['guru_mapel_to_deactivate'] }} penugasan</span>
                            </li>
                        </ul>

                        @if (! empty($preview['unmatched_classes']))
                            <div class="alert alert-warning mb-3">
                                <div class="fw-semibold mb-1">
                                    <i class="fas fa-exclamation-triangle me-1" aria-hidden="true"></i>
                                    Peringatan: {{ $preview['unmatched_students'] }} murid belum memiliki kelas tujuan otomatis
                                </div>
                                <ul class="mb-1 ps-3 small">
                                    @foreach ($preview['unmatched_classes'] as $unmatched)
                                        <li>
                                            <strong>{{ $unmatched['nama_kelas'] }}</strong> → Tingkat {{ $unmatched['target_tingkat'] }}
                                            ({{ $unmatched['student_count'] }} murid)
                                        </li>
                                    @endforeach
                                </ul>
                                <div class="small mb-0">
                                    Siapkan kelas tujuannya terlebih dahulu atau sesuaikan penempatan murid setelah aktivasi.
                                </div>
                            </div>
                        @endif
                    @else
                        <div class="alert alert-info mb-3">
                            Periode <strong>{{ $tahunAjaran->nama_tahun }}</strong> akan ditetapkan sebagai tahun ajaran aktif.
                            Belum ada data periode sebelumnya yang perlu dimigrasikan.
                        </div>
                    @endif

                    <div class="border rounded p-3 bg-light">
                        <div class="fw-semibold small text-muted mb-2">Opsi Migrasi Saat Aktivasi</div>
                        <input type="hidden" name="migrate_classes" value="0">
                        <div class="form-check mb-2">
                            <input class="form-check-input" type="checkbox" name="migrate_classes" value="1" id="migrateClasses-{{ $tahunAjaran->id }}" checked>
                            <label class="form-check-label" for="migrateClasses-{{ $tahunAjaran->id }}">
                                Salin struktur rombel (Tingkat 10, 11, 12) dari periode sebelumnya
                            </label>
                        </div>

                        <input type="hidden" name="migrate_students" value="0">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="migrate_students" value="1" id="migrateStudents-{{ $tahunAjaran->id }}" checked>
                            <label class="form-check-label" for="migrateStudents-{{ $tahunAjaran->id }}">
                                Jalankan kenaikan tingkat otomatis (10 → 11 → 12) dan kelulusan kelas 12
                            </label>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-success">
                        <i class="fas fa-check me-1" aria-hidden="true"></i> Konfirmasi &amp; Aktifkan
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
