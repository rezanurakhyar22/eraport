<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Siswa</title>
    @include('csss')
</head>
<body>
@include('navbar')
<div class="container mt-5 pt-5">
    <div class="card">
        <div class="card-body">
            @if ($errors->any())
                <div class="alert alert-danger">
                    <ul class="mb-0">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif
            <form  method="post" action="{{ url('/siswa/'.$siswa->id_siswa) }}" >
            @method("put")  
            @csrf
            @php
                $kelasAktif = false;
            @endphp
            <div class="mb-3">
                    <label  class="form-label">Id Siswa</label>
                    <input type="text" class="form-control border-danger" name="id_siswa" value="{{$siswa->id_siswa}}" disabled>
                </div>
                <div class="mb-3">
                    <label  class="form-label"> Nis/NISN</label>
                    <input type="text" class="form-control" name="nis" value="{{$siswa->nis}}">
                </div>
                <div class="mb-3">
                    <label  class="form-label"> Nama Siswa </label>
                    <input type="text" class="form-control" name="nama" value="{{$siswa->nama}}">
                </div>
                <div class="mb-3">
                    <label  class="form-label">Kelas </label>
                    <select name="kelas" id="kelas" class="form-select">
                    <?php foreach ($kelas as $row) : 
                        $namaKelasOption = strtoupper(trim($row['namakelas'] ?? ''));
                        $isKelas12Option = strpos($namaKelasOption, 'XII') !== false || strpos($namaKelasOption, '12') !== false;
                        if (($siswa->kelas ?? null) == $row['id_kelas']) {
                            $kelasAktif = $isKelas12Option;
                        }
                    ?>
                        <option value="<?= $row['id_kelas'] ?>" data-is-kelas12="<?= $isKelas12Option ? '1' : '0' ?>" <?php if($siswa->kelas ==  $row['id_kelas'] ) echo 'selected = "selected"';?>><b><?= $row['namakelas'] ?></b></option>

                    <?php endforeach; ?>

                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label">Program Keahlian</label>
                    <select name="program_keahlian" id="program_keahlian" class="form-select">
                        <option value="">-- Pilih Program Keahlian --</option>
                        <option value="PPLG" {{ ($siswa->program_keahlian ?? '') == 'PPLG' ? 'selected' : '' }}>PPLG</option>
                        <option value="TJKT" {{ ($siswa->program_keahlian ?? '') == 'TJKT' ? 'selected' : '' }}>TJKT</option>
                        <option value="Desain Komunikasi Visual" {{ ($siswa->program_keahlian ?? '') == 'Desain Komunikasi Visual' ? 'selected' : '' }}>Desain Komunikasi Visual</option>
                        <option value="Akuntansi Keuangan dan Lembaga" {{ ($siswa->program_keahlian ?? '') == 'Akuntansi Keuangan dan Lembaga' ? 'selected' : '' }}>Akuntansi Keuangan dan Lembaga</option>
                        <option value="SENI PERTUNJUKAN" {{ ($siswa->program_keahlian ?? '') == 'SENI PERTUNJUKAN' ? 'selected' : '' }}>SENI PERTUNJUKAN</option>
                    </select>
                </div>
                <div class="mb-3">
                    <label  class="form-label">Fase</label>
                    <input type="text" class="form-control" name="fase" value="{{$siswa->fase}}">
                </div>
                <div class="mb-3">
                    <label class="form-label">Semester</label>
                    <select name="semester" id="semester" class="form-select">
                        <option value="">-- Pilih Semester --</option>
                        <option value="Ganjil" {{ $siswa->semester == 'Ganjil' ? 'selected' : '' }}>Ganjil</option>
                        <option value="Genap" {{ $siswa->semester == 'Genap' ? 'selected' : '' }}>Genap</option>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label">Tahun Pelajaran</label>
                    <input type="text" 
                           class="form-control" 
                           id="tahun_pelajaran" 
                           name="tahun_pelajaran" 
                           value="{{ $siswa->tahun_pelajaran ?? (date('Y') . '/' . (date('Y') + 1)) }}"
                           placeholder="Contoh: 2025/2026">
                    <small class="text-muted">Format: YYYY/YYYY (Contoh: 2025/2026)</small>
                </div>
                <div class="mb-3">
                    <label class="form-label">Konsentrasi Keahlian</label>
                    <input type="text" 
                           class="form-control" 
                           id="keahlian" 
                           name="keahlian" 
                           value="{{ $siswa->keahlian ?? '-' }}"
                           placeholder="Masukkan konsentrasi keahlian (opsional)">
                    <small class="text-muted">Kosongkan atau isi dengan "-" jika tidak ada</small>
                </div>
                <div class="mb-3">
                    <label class="form-label">Tanggal Raport <span class="text-danger">*</span></label>
                    <input type="date" 
                           class="form-control @error('tanggal_raport') is-invalid @enderror" 
                           id="tanggal_raport" 
                           name="tanggal_raport" 
                           value="{{ $siswa->tanggal_raport ?? '' }}"
                           placeholder="Pilih tanggal raport"
                           required>
                    <small class="text-muted">Pilih tanggal untuk raport (wajib diisi)</small>
                    @error('tanggal_raport')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="mb-3" id="lulusSection" style="{{ $kelasAktif ? '' : 'display: none;' }}">
                    <div class="alert alert-warning mb-0">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" value="1" id="lulus_siswa" name="lulus_siswa" {{ old('lulus_siswa') ? 'checked' : '' }}>
                            <label class="form-check-label fw-semibold" for="lulus_siswa">
                                Tandai siswa ini lulus
                            </label>
                        </div>
                        <small class="d-block mt-1 text-muted">
                            Opsi ini hanya untuk kelas 12. Jika dicentang, riwayat aktif akan ditutup dan siswa masuk ke menu alumni.
                        </small>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary">Submit</button>
            </form>
        </div>
    </div>
</div>
@include('js')    
<script>
    (function () {
        const kelasSelect = document.getElementById('kelas');
        const lulusSection = document.getElementById('lulusSection');

        function isKelas12Option(option) {
            if (!option) {
                return false;
            }

            return option.dataset.isKelas12 === '1';
        }

        function toggleLulusSection() {
            if (!kelasSelect || !lulusSection) {
                return;
            }

            const selectedOption = kelasSelect.options[kelasSelect.selectedIndex];
            lulusSection.style.display = isKelas12Option(selectedOption) ? '' : 'none';
        }

        if (kelasSelect) {
            kelasSelect.addEventListener('change', toggleLulusSection);
            toggleLulusSection();
        }
    })();
</script>
</body>
</html>
