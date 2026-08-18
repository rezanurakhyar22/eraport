<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ledger Nilai - {{ $namaKelas ?? 'Kelas' }}</title>
    @include('csss')
</head>
<body>
@include('navbar')
<div class="app-page-container">
    <div class="page-heading">
        <div>
            <h1>LEDGER NILAI</h1>
            <p class="text-muted">Kelas: <strong>{{ $namaKelas ?? 'Kelas' }}</strong></p>
        </div>
        <div class="d-flex gap-2">
            @php
                $printUrl = '/ledger/print/'.$id;
                if (isset($selectedSemester) && $selectedSemester) {
                    $printUrl .= '?semester='.urlencode($selectedSemester);
                } else {
                    $printUrl .= '?semester=Ganjil';
                }
            @endphp
            <a href="{{ $printUrl }}" class="btn btn-success">
                <i class="bi bi-download"></i> Download Excel
            </a>
            <a href="/ledger" class="btn btn-secondary">
                <i class="bi bi-arrow-left"></i> Kembali
            </a>
        </div>
    </div>
    
    @if((Auth::user()->role === 'admin') || (Auth::user()->role === 'guru' && Auth::user()->id_kelas && Auth::user()->id_kelas > 0))
        <div class="card shadow-sm mb-4">
            <div class="card-body">
                <form action="/ledger/{{ $id }}" method="get" class="row g-3 align-items-end" id="semesterFilterForm">
                    <div class="col-md-12">
                        <label class="form-label">Filter Semester</label>
                        <select name="semester" id="semesterSelect" class="form-select" onchange="document.getElementById('semesterFilterForm').submit();">
                            @if(isset($semesterList))
                                @foreach($semesterList as $sem)
                                    <option value="{{ $sem }}" {{ ($selectedSemester ?? 'Ganjil') == $sem ? 'selected' : '' }}>
                                        {{ $sem }}
                                    </option>
                                @endforeach
                            @else
                                <option value="Ganjil" {{ ($selectedSemester ?? 'Ganjil') == 'Ganjil' ? 'selected' : '' }}>Ganjil</option>
                                <option value="Genap" {{ ($selectedSemester ?? 'Ganjil') == 'Genap' ? 'selected' : '' }}>Genap</option>
                            @endif
                        </select>
                    </div>
                </form>
            </div>
        </div>
    @endif

    <div class="card shadow-sm">
        <div class="card-body">
            <div class="table-responsive table-wrapper-scroll">
                <table class="table table-bordered table-striped table-hover" style="font-size: 0.85rem;">
                    <thead class="table-light table-header-sticky">
                        <tr>
                            <th rowspan="2" class="text-center align-middle" style="background-color:#7C93C3; color: white;">No</th>
                            <th rowspan="2" class="text-center align-middle" style="background-color:#7C93C3; color: white;">Nama</th>
                            <th rowspan="2" class="text-center align-middle" style="background-color:#7C93C3; color: white;">NIS</th>
                            @foreach($mapeldistinct as $mpl)
                                @php
                                    $mplIdKelas = $mpl->id_kelas ?? $mpl['id_kelas'] ?? null;
                                @endphp
                                @if($mplIdKelas == $id)
                                    <th colspan="3" class="text-center" style="background-color:#7C93C3; color: white;">
                                        {{ $mpl->namamapel ?? $mpl['namamapel'] }}
                                    </th>
                                @endif
                            @endforeach
                            <th rowspan="2" class="text-center align-middle" style="background-color:#7C93C3; color: white;">Jumlah NA</th>
                            <th rowspan="2" class="text-center align-middle" style="background-color:#7C93C3; color: white;">Rata Rata NA</th>
                            <th rowspan="2" class="text-center align-middle" style="background-color:#7C93C3; color: white;">Peringkat</th>
                            <th rowspan="2" class="text-center align-middle" style="background-color:#7C93C3; color: white;">Sakit</th>
                            <th rowspan="2" class="text-center align-middle" style="background-color:#7C93C3; color: white;">Izin</th>
                            <th rowspan="2" class="text-center align-middle" style="background-color:#7C93C3; color: white;">Alpha</th>
                            <th colspan="2" class="text-center" style="background-color:#7C93C3; color: white;">Ekstrakurikuler 1</th>
                            <th colspan="2" class="text-center" style="background-color:#7C93C3; color: white;">Ekstrakurikuler 2</th>
                            <th colspan="2" class="text-center" style="background-color:#7C93C3; color: white;">Ekstrakurikuler 3</th>
                        </tr>
                        <tr>
                            @foreach($mapeldistinct as $mpl)
                                @php
                                    $mplIdKelas = $mpl->id_kelas ?? $mpl['id_kelas'] ?? null;
                                @endphp
                                @if($mplIdKelas == $id)
                                    <th class="text-center" style="background-color:#FFC5C5;">NA</th>
                                    <th class="text-center" style="background-color:#FFC5C5;">CKM Min</th>
                                    <th class="text-center" style="background-color:#FFC5C5;">CKM Max</th>
                                @endif
                            @endforeach
                            <th class="text-center" style="background-color:#FFC5C5;">Nama</th>
                            <th class="text-center" style="background-color:#FFC5C5;">Ket</th>
                            <th class="text-center" style="background-color:#FFC5C5;">Nama</th>
                            <th class="text-center" style="background-color:#FFC5C5;">Ket</th>
                            <th class="text-center" style="background-color:#FFC5C5;">Nama</th>
                            <th class="text-center" style="background-color:#FFC5C5;">Ket</th>
                        </tr>
                    </thead>
                    <tbody>
                        @php $no = 1; @endphp
                        @foreach($walas as $nilai)
                            @php
                                $nilaiIdKelas = $nilai->id_kelas ?? $nilai['id_kelas'] ?? null;
                                $nilaiIdSiswa = $nilai->id_siswa ?? $nilai['id_siswa'] ?? null;
                            @endphp
                            @if($nilaiIdKelas == $id)
                                <tr>
                                    <td class="text-center">{{ $no++ }}</td>
                                    <td class="text-uppercase">{{ $nilai->nama ?? $nilai['nama'] }}</td>
                                    <td class="text-center">{{ $nilai->nis ?? $nilai['nis'] }}</td>
                                    
                                    @foreach($mapeldistinct as $mpl)
                                        @php
                                            $mplIdKelas = $mpl->id_kelas ?? $mpl['id_kelas'] ?? null;
                                            $mplIdMapel = $mpl->id_mapel ?? $mpl['id_mapel'] ?? null;
                                        @endphp
                                        @if($mplIdKelas == $id)
                                            @php
                                                $foundNilai = null;
                                                $foundCkmin = null;
                                                $foundCkmax = null;
                                                foreach ($mapelck as $map) {
                                                    $mapIdKelas = $map->id_kelas ?? $map['id_kelas'] ?? null;
                                                    $mapNis = $map->nis ?? $map['nis'] ?? null;
                                                    $mapIdMapel = $map->id_mapel ?? $map['id_mapel'] ?? null;
                                                    if($mapIdKelas == $id && $nilaiIdSiswa == $mapNis && $mplIdMapel == $mapIdMapel) {
                                                        $foundNilai = $map->nilai_akhir ?? $map['nilai_akhir'] ?? null;
                                                        $foundCkmin = $map->ckmin ?? $map['ckmin'] ?? null;
                                                        $foundCkmax = $map->ckmax ?? $map['ckmax'] ?? null;
                                                        break;
                                                    }
                                                }
                                            @endphp
                                            <td class="text-center" style="background-color:#9EB8D9;">
                                                {{ $foundNilai ?? '-' }}
                                            </td>
                                            <td class="text-center" style="background-color:#B4BDFF;">
                                                {{ $foundCkmin ?? '-' }}
                                            </td>
                                            <td class="text-center" style="background-color:#B4BDFF;">
                                                {{ $foundCkmax ?? '-' }}
                                            </td>
                                        @endif
                                    @endforeach
                                    
                                    <td class="text-center">
                                        @foreach ($sumForEachId as $orderId => $totalSum)
                                            @if($nilaiIdSiswa == $orderId)
                                                <strong>{{ $totalSum }}</strong>
                                            @endif
                                        @endforeach
                                    </td>
                                    
                                    <td class="text-center">
                                        @php
                                            $c = 0;
                                            foreach ($average as $rata) {
                                                if($nilaiIdSiswa == $rata->nis){
                                                    $c = $rata->id_mapel;
                                                    break;
                                                }
                                            }
                                            foreach ($sumForEachId as $orderId => $totalSum) {
                                                if($nilaiIdSiswa == $orderId && $c > 0){
                                                    $ratas = $totalSum / $c;
                                                    $ratass = number_format($ratas, 2);
                                                    echo $ratass;
                                                    break;
                                                }
                                            }
                                        @endphp
                                    </td>
                                    
                                    <td class="text-center">
                                        @foreach ($results as $juara)
                                            @if($nilaiIdSiswa == $juara->nis)
                                                <span class="badge bg-primary">{{ $juara->ranking }}</span>
                                            @endif
                                        @endforeach
                                    </td>
                                    
                                    @php
                                        $absenData = null;
                                        foreach ($absen as $abs) {
                                            $absIdKelas = $abs->id_kelas ?? $abs['id_kelas'] ?? null;
                                            $absNis = $abs->nis ?? $abs['nis'] ?? null;
                                            if($absIdKelas == $id && $nilaiIdSiswa == $absNis) {
                                                $absenData = $abs;
                                                break;
                                            }
                                        }
                                    @endphp
                                    <td class="text-center" style="background-color:#B4BDFF;">
                                        {{ $absenData ? ($absenData->sakit ?? $absenData['sakit'] ?? '-') : '-' }}
                                    </td>
                                    <td class="text-center" style="background-color:#B4BDFF;">
                                        {{ $absenData ? ($absenData->izin ?? $absenData['izin'] ?? '-') : '-' }}
                                    </td>
                                    <td class="text-center" style="background-color:#B4BDFF;">
                                        {{ $absenData ? ($absenData->alpha ?? $absenData['alpha'] ?? '-') : '-' }}
                                    </td>
                                    
                                    @php
                                        $ekskulData = null;
                                        foreach ($ekskul as $eks) {
                                            $eksIdKelas = $eks->id_kelas ?? $eks['id_kelas'] ?? null;
                                            $eksNis = $eks->nis ?? $eks['nis'] ?? null;
                                            if($eksIdKelas == $id && $nilaiIdSiswa == $eksNis) {
                                                $ekskulData = $eks;
                                                break;
                                            }
                                        }
                                    @endphp
                                    <td class="text-center" style="background-color:#B4BDFF;">
                                        {{ $ekskulData ? ($ekskulData->namaekskul ?? $ekskulData['namaekskul'] ?? '-') : '-' }}
                                    </td>
                                    <td class="text-center" style="background-color:#B4BDFF;">
                                        {{ $ekskulData ? ($ekskulData->ket ?? $ekskulData['ket'] ?? '-') : '-' }}
                                    </td>
                                    <td class="text-center" style="background-color:#B4BDFF;">
                                        {{ $ekskulData ? ($ekskulData->namaekskul2 ?? $ekskulData['namaekskul2'] ?? '-') : '-' }}
                                    </td>
                                    <td class="text-center" style="background-color:#B4BDFF;">
                                        {{ $ekskulData ? ($ekskulData->ket2 ?? $ekskulData['ket2'] ?? '-') : '-' }}
                                    </td>
                                    <td class="text-center" style="background-color:#B4BDFF;">
                                        {{ $ekskulData ? ($ekskulData->namaekskul3 ?? $ekskulData['namaekskul3'] ?? '-') : '-' }}
                                    </td>
                                    <td class="text-center" style="background-color:#B4BDFF;">
                                        {{ $ekskulData ? ($ekskulData->ket3 ?? $ekskulData['ket3'] ?? '-') : '-' }}
                                    </td>
                                </tr>
                            @endif
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@include('js')    
</body>
</html>

