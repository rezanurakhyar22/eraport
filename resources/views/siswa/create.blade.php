<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tambah Siswa</title>
    @include('csss')
</head>
<body>
@include('navbar')
<div class="app-page-container">
    <div class="page-heading">
        <div>
            <h1>Tambah Siswa</h1>
            <p class="text-muted">Tambah data siswa baru</p>
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            {{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <div class="card shadow-sm">
        <div class="card-body">
            <form method="post" action="{{ url('/siswa/store') }}">
                @csrf
                
                <div class="mb-3">
                    <label for="nis" class="form-label">NIS / NISN <span class="text-danger">*</span></label>
                    <input type="text" 
                           class="form-control @error('nis') is-invalid @enderror" 
                           id="nis" 
                           name="nis" 
                           value="{{ old('nis') }}"
                           placeholder="Masukkan NIS/NISN"
                           required>
                    @error('nis')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="mb-3">
                    <label for="nama" class="form-label">Nama Siswa <span class="text-danger">*</span></label>
                    <input type="text" 
                           class="form-control @error('nama') is-invalid @enderror" 
                           id="nama" 
                           name="nama" 
                           value="{{ old('nama') }}"
                           placeholder="Masukkan nama siswa"
                           required>
                    @error('nama')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="mb-3">
                    <label for="kelas" class="form-label">Kelas <span class="text-danger">*</span></label>
                    <select name="kelas" 
                            id="kelas" 
                            class="form-select @error('kelas') is-invalid @enderror" 
                            required>
                        <option value="">-- Pilih Kelas --</option>
                        @foreach($kelas as $kls)
                            <option value="{{ $kls->id_kelas ?? $kls['id_kelas'] }}" 
                                    {{ old('kelas') == ($kls->id_kelas ?? $kls['id_kelas']) ? 'selected' : '' }}>
                                {{ $kls->namakelas ?? $kls['namakelas'] }}
                            </option>
                        @endforeach
                    </select>
                    @error('kelas')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="mb-3">
                    <label for="program_keahlian" class="form-label">Program Keahlian <span class="text-danger">*</span></label>
                    <select name="program_keahlian" 
                            id="program_keahlian" 
                            class="form-select @error('program_keahlian') is-invalid @enderror" 
                            required>
                        <option value="">-- Pilih Program Keahlian --</option>
                        <option value="PPLG" {{ old('program_keahlian') == 'PPLG' ? 'selected' : '' }}>PPLG</option>
                        <option value="TJKT" {{ old('program_keahlian') == 'TJKT' ? 'selected' : '' }}>TJKT</option>
                        <option value="Desain Komunikasi Visual" {{ old('program_keahlian') == 'Desain Komunikasi Visual' ? 'selected' : '' }}>Desain Komunikasi Visual</option>
                        <option value="Akuntansi Keuangan dan Lembaga" {{ old('program_keahlian') == 'Akuntansi Keuangan dan Lembaga' ? 'selected' : '' }}>Akuntansi Keuangan dan Lembaga</option>
                        <option value="SENI PERTUNJUKAN" {{ old('program_keahlian') == 'SENI PERTUNJUKAN' ? 'selected' : '' }}>SENI PERTUNJUKAN</option>
                    </select>
                    @error('program_keahlian')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="mb-3">
                    <label for="fase" class="form-label">Fase <span class="text-danger">*</span></label>
                    <select name="fase" 
                            id="fase" 
                            class="form-select @error('fase') is-invalid @enderror" 
                            required>
                        <option value="">-- Pilih Fase --</option>
                        <option value="E" {{ old('fase') == 'E' ? 'selected' : '' }}>E</option>
                        <option value="F" {{ old('fase') == 'F' ? 'selected' : '' }}>F</option>
                        <option value="G" {{ old('fase') == 'G' ? 'selected' : '' }}>G</option>
                    </select>
                    @error('fase')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="mb-3">
                    <label for="semester" class="form-label">Semester <span class="text-danger">*</span></label>
                    <select name="semester" 
                            id="semester" 
                            class="form-select @error('semester') is-invalid @enderror" 
                            required>
                        <option value="">-- Pilih Semester --</option>
                        <option value="Ganjil" {{ old('semester') == 'Ganjil' ? 'selected' : '' }}>Ganjil</option>
                        <option value="Genap" {{ old('semester') == 'Genap' ? 'selected' : '' }}>Genap</option>
                    </select>
                    @error('semester')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="mb-3">
                    <label for="tahun_pelajaran" class="form-label">Tahun Pelajaran <span class="text-danger">*</span></label>
                    <input type="text" 
                           class="form-control @error('tahun_pelajaran') is-invalid @enderror" 
                           id="tahun_pelajaran" 
                           name="tahun_pelajaran" 
                           value="{{ old('tahun_pelajaran', date('Y') . '/' . (date('Y') + 1)) }}"
                           placeholder="Contoh: 2025/2026"
                           required>
                    <small class="text-muted">Format: YYYY/YYYY (Contoh: 2025/2026)</small>
                    @error('tahun_pelajaran')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="mb-3">
                    <label for="keahlian" class="form-label">Konsentrasi Keahlian</label>
                    <input type="text" 
                           class="form-control @error('keahlian') is-invalid @enderror" 
                           id="keahlian" 
                           name="keahlian" 
                           value="{{ old('keahlian', '-') }}"
                           placeholder="Masukkan konsentrasi keahlian (opsional)">
                    <small class="text-muted">Kosongkan atau isi dengan "-" jika tidak ada</small>
                    @error('keahlian')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="mb-3">
                    <label for="tanggal_raport" class="form-label">Tanggal Raport <span class="text-danger">*</span></label>
                    <input type="date" 
                           class="form-control @error('tanggal_raport') is-invalid @enderror" 
                           id="tanggal_raport" 
                           name="tanggal_raport" 
                           value="{{ old('tanggal_raport') }}"
                           placeholder="Pilih tanggal raport"
                           required>
                    <small class="text-muted">Pilih tanggal untuk raport (wajib diisi)</small>
                    @error('tanggal_raport')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="d-flex gap-2">
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-check-circle"></i> Simpan
                    </button>
                    <a href="/siswa" class="btn btn-secondary">
                        <i class="bi bi-x-circle"></i> Batal
                    </a>
                </div>
            </form>
        </div>
    </div>
</div>
@include('js')    
</body>
</html>
