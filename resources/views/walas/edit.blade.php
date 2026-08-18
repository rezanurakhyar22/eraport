<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Guru</title>
    @include('csss')
</head>
<body>
@include('navbar')
<div class="app-page-container">
    <div class="page-heading">
        <div>
            <h1>Edit Data Guru</h1>
            <p class="text-muted">Ubah data guru dan atur sebagai walikelas</p>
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

    @if ($errors->any())
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <ul class="mb-0">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <div class="card shadow-sm">
        <div class="card-body">
            <form method="post" action="/walas/{{$walas->id_walas}}">
                @method("put")  
                @csrf
                
                <div class="mb-3">
                    <label for="namawalas" class="form-label">Nama Guru <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" name="namawalas" id="namawalas" value="{{ $walas->namawalas }}" required>
                    <small class="text-muted">Masukkan nama lengkap guru</small>
                </div>

                <div class="mb-3">
                    <label for="username" class="form-label">Username <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" name="username" id="username" value="{{ $walas->username }}" required>
                    <small class="text-muted">Username untuk login ke sistem</small>
                </div>

                <div class="mb-3">
                    <label for="nuptk" class="form-label">NUPTK</label>
                    <input type="text" class="form-control" name="nuptk" id="nuptk" value="{{ $walas->nuptk ?? '' }}" maxlength="30">
                    <small class="text-muted">Nomor Unik Pendidik dan Tenaga Kependidikan (opsional)</small>
                </div>

                @php
                    $adminUser = \App\Models\AdminUser::whereRaw('UPPER(TRIM(username)) = ?', [strtoupper(trim($walas->username))])->first();
                    $isAdmin = $adminUser ? true : false;
                    $adminEmail = $adminUser ? $adminUser->email : '';
                @endphp

                <div class="mb-3">
                    <label for="email" class="form-label">Email</label>
                    <input type="email" class="form-control" name="email" id="email" value="{{ old('email', $adminEmail) }}" placeholder="email@example.com">
                    <small class="text-muted">Email diperlukan jika guru juga sebagai admin (opsional)</small>
                </div>

                <div class="mb-3">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" name="is_admin" id="is_admin" value="1" {{ old('is_admin', $isAdmin) ? 'checked' : '' }}>
                        <label class="form-check-label" for="is_admin">
                            <strong>Tambahkan sebagai Admin</strong>
                        </label>
                    </div>
                    <small class="text-muted">Centang jika guru ini juga memiliki akses sebagai admin</small>
                </div>

                <div class="mb-3">
                    <label for="id_kelas" class="form-label">Wali Kelas</label>
                    <select name="id_kelas" id="id_kelas" class="form-select">
                        <option value="0">-- Tidak Menjadi Wali Kelas --</option>
                        @foreach($kelas as $kls)
                            <option value="{{ $kls->id_kelas ?? $kls['id_kelas'] }}" 
                                    {{ ($walas->id_kelas ?? 0) == ($kls->id_kelas ?? $kls['id_kelas']) ? 'selected' : '' }}>
                                {{ $kls->namakelas ?? $kls['namakelas'] }}
                            </option>
                        @endforeach
                    </select>
                    <small class="text-muted">Pilih kelas untuk menjadikan guru ini sebagai walikelas</small>
                </div>

                <div class="alert alert-info">
                    <i class="bi bi-info-circle"></i> 
                    <strong>Catatan:</strong> Untuk mengatur mata pelajaran yang diajar oleh guru, silakan gunakan tombol "Mapel" di halaman Data Guru.
                </div>

                <div class="mb-3">
                    <label for="password" class="form-label">Password Baru</label>
                    <input type="password" class="form-control" name="password" id="password" placeholder="Kosongkan jika tidak ingin mengubah password">
                    <small class="text-muted">Biarkan kosong jika tidak ingin mengubah password</small>
                </div>

                <div class="d-flex gap-2">
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-save"></i> Simpan Perubahan
                    </button>
                    <a href="/walas" class="btn btn-secondary">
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