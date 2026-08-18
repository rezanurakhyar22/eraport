<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Riwayat Kelas dan Semester | E-Rapor SMK Multistudi High School Batam</title>
    @include('csss')
</head>
<body>
@include('navbar')
<div class="app-page-container">
    <div class="page-heading">
        <div>
            <h1>Edit Riwayat Kelas dan Semester</h1>
            <p class="text-muted">Edit riwayat untuk <strong>{{ $riwayat->siswa->nama ?? '' }}</strong></p>
        </div>
        <div>
            <a href="{{ route('admin.riwayat.kelas.semester', $riwayat->id_siswa) }}" class="btn btn-secondary">
                <i class="bi bi-arrow-left"></i> Kembali
            </a>
        </div>
    </div>

    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <i class="bi bi-exclamation-triangle"></i> {{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <div class="card shadow-sm">
        <div class="card-header">
            <h5 class="mb-0">
                <i class="bi bi-pencil"></i> Form Edit Riwayat
            </h5>
        </div>
        <div class="card-body">
            <form action="{{ route('admin.riwayat.kelas.semester.update', $riwayat->id) }}" method="POST">
                @csrf
                @method('PUT')
                
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label for="id_kelas" class="form-label">Kelas <span class="text-danger">*</span></label>
                        <select name="id_kelas" id="id_kelas" class="form-select @error('id_kelas') is-invalid @enderror" required>
                            <option value="">-- Pilih Kelas --</option>
                            @foreach($kelasList as $kelas)
                                <option value="{{ $kelas->id_kelas }}" 
                                        {{ old('id_kelas', $riwayat->id_kelas) == $kelas->id_kelas ? 'selected' : '' }}>
                                    {{ $kelas->namakelas }}
                                </option>
                            @endforeach
                        </select>
                        @error('id_kelas')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                    
                    <div class="col-md-6 mb-3">
                        <label for="semester" class="form-label">Semester <span class="text-danger">*</span></label>
                        <select name="semester" id="semester" class="form-select @error('semester') is-invalid @enderror" required>
                            <option value="">-- Pilih Semester --</option>
                            <option value="Ganjil" {{ old('semester', $riwayat->semester) == 'Ganjil' ? 'selected' : '' }}>Ganjil</option>
                            <option value="Genap" {{ old('semester', $riwayat->semester) == 'Genap' ? 'selected' : '' }}>Genap</option>
                        </select>
                        @error('semester')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div>
                
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label for="tahun_pelajaran" class="form-label">Tahun Pelajaran</label>
                        <input type="text" 
                               name="tahun_pelajaran" 
                               id="tahun_pelajaran" 
                               class="form-control @error('tahun_pelajaran') is-invalid @enderror"
                               value="{{ old('tahun_pelajaran', $riwayat->tahun_pelajaran) }}"
                               placeholder="Contoh: 2024/2025">
                        @error('tahun_pelajaran')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                    
                    <div class="col-md-6 mb-3">
                        <label for="status" class="form-label">Status <span class="text-danger">*</span></label>
                        <select name="status" id="status" class="form-select @error('status') is-invalid @enderror" required>
                            <option value="aktif" {{ old('status', $riwayat->status) == 'aktif' ? 'selected' : '' }}>Aktif</option>
                            <option value="selesai" {{ old('status', $riwayat->status) == 'selesai' ? 'selected' : '' }}>Selesai</option>
                        </select>
                        @error('status')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div>
                
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label for="tanggal_raport" class="form-label">Tanggal Raport</label>
                        <input type="date" 
                               name="tanggal_raport" 
                               id="tanggal_raport" 
                               class="form-control @error('tanggal_raport') is-invalid @enderror"
                               value="{{ old('tanggal_raport', $riwayat->tanggal_raport ? $riwayat->tanggal_raport->format('Y-m-d') : '') }}">
                        @error('tanggal_raport')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div>
                
                <div class="mb-3">
                    <label for="keterangan" class="form-label">Keterangan</label>
                    <textarea name="keterangan" 
                              id="keterangan" 
                              class="form-control @error('keterangan') is-invalid @enderror"
                              rows="3"
                              placeholder="Masukkan keterangan (opsional)">{{ old('keterangan', $riwayat->keterangan) }}</textarea>
                    @error('keterangan')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
                
                <div class="d-flex justify-content-end gap-2">
                    <a href="{{ route('admin.riwayat.kelas.semester', $riwayat->id_siswa) }}" class="btn btn-secondary">
                        <i class="bi bi-x-circle"></i> Batal
                    </a>
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-check-circle"></i> Simpan Perubahan
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@include('js')    
</body>
</html>

