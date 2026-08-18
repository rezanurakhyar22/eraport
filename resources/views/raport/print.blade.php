<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Siswa</title>
    @include('csss')
</head>
<body>
    <style>
        body{
            font-family: "Times New Roman", Times, serif;
        }

        .mapel>table, .mapel>table>tr , th{
            border : 1px solid;
        }

        

        .mapel>table{
            border-collapse: collapse;
            width:100%
        }
    </style>
<div class="container-fluid mt-3">

    <?php 
    // Simpan data siswa pertama untuk digunakan di seluruh raport
    $dataSiswa = $walas->first() ?? $walas[0] ?? null;
    $semesterSiswa = $dataSiswa['semester'] ?? $dataSiswa->semester ?? 'Ganjil';
    $tahunPelajaranSiswa = $dataSiswa['tahun_pelajaran'] ?? $dataSiswa->tahun_pelajaran ?? '2025/2026';
    
    // Format tanggal raport
    $tanggalRaport = $dataSiswa['tanggal_raport'] ?? $dataSiswa->tanggal_raport ?? null;
    $tanggalRaportFormatted = 'Batam, 19 Desember 2025'; // Default
    if ($tanggalRaport) {
        $timestamp = strtotime($tanggalRaport);
        $namaBulan = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
        $bulan = date('n', $timestamp) - 1;
        $tanggal = date('d', $timestamp);
        $tahun = date('Y', $timestamp);
        $tanggalRaportFormatted = 'Batam, ' . $tanggal . ' ' . $namaBulan[$bulan] . ' ' . $tahun;
    }
    
    foreach ($walas as $row) {
     ?>  
               <table width="100%">
                    <tr>
                        <td style="font-size:12px">
                            <table>
                                    <tr>
                                        <td style="font-size:12px" width="40%"><strong>Nama Peserta Didik </strong></td>
                                        <td style="font-size:12px" width="2%" class="text-center">:</td>
                                        <td style="font-size:12px;" width="60%"><strong style="text-transform:uppercase"><?= $row['nama'] ?></strong></td>
                                    </tr>
                                    <tr>
                                        <td style="font-size:12px"><strong>NIS / NISN </strong></td>
                                        <td style="font-size:12px" width="2%" class="text-center">:</td>
                                        <td style="font-size:12px"><strong><?= $row['nis'] ?></strong></td>
                                    </tr>
                                    <tr>
                                        <td style="font-size:12px"><strong>Kelas/Fase </strong></td>
                                        <td style="font-size:12px" width="2%" class="text-center">:</td>
                                        <td style="font-size:12px"><strong><?= $row['namakelas'] ?>/<?= $row['fase'] ?></strong></td>
                                    </tr>
                                    <tr>
                                        <td style="font-size:12px"><strong>Semester </strong></td>
                                        <td style="font-size:12px" width="2%" class="text-center">:</td>
                                        <td style="font-size:12px"><strong><?= $row['semester'] ?? 'Ganjil' ?></strong></td>
                                    </tr>
                                   
                            </table>
                        </td>
                        <td style="font-size:12px" width="15%"></td>
                        <td style="font-size:12px">
                            <table>
                                    <tr>
                                        <td style="font-size:12px"><strong>Sekolah </strong></td>
                                        <td style="font-size:12px" width="5%" class="text-center">:</td>
                                        <td style="font-size:12px"><strong>SMKS Multistudi High School Batam</strong></td>
                                    </tr>
                                    <tr>
                                        <td style="font-size:12px"><strong>Program Keahlian </strong></td>
                                        <td style="font-size:12px" width="5%" class="text-center">:</td>
                                        <td style="font-size:12px">
                                            <?php 
                                                // Gunakan program_keahlian dari database jika ada
                                                $programKeahlian = $row['program_keahlian'] ?? null;
                                                
                                                // Jika tidak ada di database, hitung dari namakelas (fallback)
                                                if(!$programKeahlian || $programKeahlian == ''){
                                                    $namakelas = strtoupper($row['namakelas'] ?? '');
                                                    if(strpos($namakelas, 'PPLG') !== false){
                                                        $programKeahlian = 'PPLG';
                                                    }else if(strpos($namakelas, 'TJKT') !== false){
                                                        $programKeahlian = 'TJKT';
                                                    }else if(strpos($namakelas, 'DKV') !== false){
                                                        $programKeahlian = 'Desain Komunikasi Visual';
                                                    }else if(strpos($namakelas, 'AKL') !== false){
                                                        $programKeahlian = 'Akuntansi Keuangan dan Lembaga';
                                                    }else if(strpos($namakelas, 'SENI') !== false){
                                                        $programKeahlian = 'SENI PERTUNJUKAN';
                                                    }else{
                                                        $programKeahlian = '-';
                                                    }
                                                }
                                            ?>
                                            <strong><?= $programKeahlian ?></strong>
                                        </td>
                                    </tr>
                                    <tr>
                                        <td style="font-size:12px"><strong>Konsentrasi Keahlian </strong></td>
                                        <td style="font-size:12px" width="5%" class="text-center">:</td>
                                        <td style="font-size:12px"><strong><?= $row['keahlian']  ?></strong></td>
                                    </tr>
                                    <tr>
                                        <td style="font-size:12px"><strong>Tahun Pelajaran </strong></td>
                                        <td style="font-size:12px" width="5%" class="text-center">:</td>
                                        <td style="font-size:12px"><strong><?= $row['tahun_pelajaran'] ?? '2025/2026' ?></strong></td>
                                    </tr>
                            </table>
                        </td>
                    </tr>
               </table>
  <?php } ?>


<div class="mapel">
    <table>
        <tr style="background-color:#FFDFDF">
            <th style="text-align:center;" width="4%">No</th>
            <th style="text-align:center;" width="30%">Mata Pelajaran</th>
            <th style="text-align:center;" width="8%">Nilai Akhir</th>
            <th style="text-align:center;">Capaian Kompetensi</th>
        </tr>
    <?php 
        $no = 1;
    foreach ($mapelnilai as $mpl) {
        ?>
           
               
                 <tr>
                    <td rowspan="2" style="border:1px solid;font-size:13px;text-align:center;"> <?= $no ?></td> 
                    <td rowspan="2" style="border:1px solid;font-size:13px;; text-transform:capitalize;"> <?= $mpl['namamapel'] ?></td>    
                    <td rowspan="2" style="border:1px solid;font-size:13px;text-align:center;"> <?= $mpl['nilai_akhir'] ?></td>   
                    <td style="border:1px solid;font-size:12px"> <?= $mpl['ckmin'] ?></td>     
                </tr>
                <tr>
                    <td style="border:1px solid;font-size:12px"> <?= $mpl['ckmax'] ?></td>
                </tr>

                            
        <?php $no++; }  ?>
        
    </table>

    <table>
        <?php 
        foreach ($walas as $kl) {
                if($kl['keahlian'] != '-'){ 
        ?>
        <tr>
            <td style="border:1px solid;font-size:13px;text-align:center;" width="4%"></td>
            <td colspan="3">
            <strong style=""> Konsentrasi Keahlian</strong>
            </td> 
        </tr>          <?php 
         }else{
        ?> 
        <tr>
        <td style="border:1px solid;font-size:13px;text-align:center;" width="4%"></td>
            <td colspan="3">
            <strong style="">Dasar Dasar Program Keahlian</strong>
            </td> 
        </tr>  
        <?php 
         } 
         break; // Hanya ambil data pertama
         } ?>    

    <?php 
    // Hitung nomor untuk mapeljur berdasarkan jumlah mapel umum
    $noJur = count($mapelnilai) + 1;
    foreach ($mapeljur as $jur) {
        ?>
           
               
                 <tr>
                    <td rowspan="2" width="4%" style="border:1px solid;font-size:13px;text-align:center;"><?= $noJur++ ?></td> 
                    <td rowspan="2" width="30%" style="border:1px solid;font-size:13px;; text-transform:capitalize;"> <?= $jur['namamapel'] ?></td>    
                    <td rowspan="2" width="8%" style="border:1px solid;font-size:13px;text-align:center;"> <?= $jur['nilai_akhir'] ?></td>   
                    <td style="border:1px solid;font-size:12px"> <?= $jur['ckmin'] ?></td>     
                </tr>
                <tr>
                    <td style="border:1px solid;font-size:12px"> <?= $jur['ckmax'] ?></td>
                </tr>

                            
        <?php }  ?>  
        
    </table>
    <table>
    
    <?php 
    // Hitung nomor untuk PKK berdasarkan jumlah mapel sebelumnya (umum + jurusan)
    $noPkk = count($mapelnilai) + count($mapeljur) + 1;
    foreach ($mapelpkk as $pkk) {
        ?>
           
               
                 <tr>
                    <td rowspan="2" width="4%" style="border:1px solid;font-size:13px;text-align:center;"><?= $noPkk++ ?></td> 
                    <td rowspan="2" width="30%" style="border:1px solid;font-size:13px;; text-transform:capitalize;"> <?= $pkk['namamapel'] ?></td>    
                    <td rowspan="2" width="8%" style="border:1px solid;font-size:13px;text-align:center;"> <?= $pkk['nilai_akhir'] ?></td>   
                    <td style="border:1px solid;font-size:12px"> <?= $pkk['ckmin'] ?></td>     
                </tr>
                <tr>
                    <td style="border:1px solid;font-size:12px"> <?= $pkk['ckmax'] ?></td>
                </tr>

                            
        <?php  }  ?>  
        
    </table>
    <table>
    <?php 
    // Hitung nomor untuk PKL berdasarkan jumlah mapel sebelumnya
    $noPkl = count($mapelnilai) + count($mapeljur) + count($mapelpkk) + 1;
    foreach ($mapelpkl as $pkl) {
        ?>
           
               
                 <tr>
                    <td rowspan="2" width="4%" style="border:1px solid;font-size:13px;text-align:center;"><?= $noPkl++ ?></td> 
                    <td rowspan="2" width="30%" style="border:1px solid;font-size:13px;; text-transform:capitalize;"> <?= $pkl['namamapel'] ?></td>    
                    <td rowspan="2" width="8%" style="border:1px solid;font-size:13px;text-align:center;"> <?= $pkl['nilai_akhir'] ?></td>   
                    <td style="border:1px solid;font-size:12px"> <?= $pkl['ckmin'] ?></td>     
                </tr>
                <tr>
                    <td style="border:1px solid;font-size:12px"> <?= $pkl['ckmax'] ?></td>
                </tr>

                            
        <?php  }  ?>  
        </table>
    <table>
    <?php 
      foreach ($walas as $kl) {
      
          $kelas = strtoupper(trim($kl['namakelas']));
      
          // Jika kelas XII AKL maka jangan tampilkan heading
          if (strpos($kelas, 'XII AKL') !== false) {
              // kosongkan
          } 
          else if ($kl['keahlian'] != '-') {
      ?>
      <tr>
          <td style="border:1px solid;font-size:13px;text-align:center;" width="4%"></td>
          <td colspan="3">
              <strong>Mata Pelajaran Pilihan</strong>
          </td>
      </tr>

          
        <?php 
         } 
         break; // Hanya ambil data pertama
         } ?>    

    <?php 
    // Hitung nomor untuk pilihan berdasarkan jumlah mapel sebelumnya
    $noPilihan = count($mapelnilai) + count($mapeljur) + count($mapelpkk) + count($mapelpkl) + 1;
    foreach ($pilihan as $pil) {
        ?>
           
               
                 <tr>
                    <td rowspan="2" width="4%" style="border:1px solid;font-size:13px;text-align:center;"><?= $noPilihan++ ?></td> 
                    <td rowspan="2" width="30%" style="border:1px solid;font-size:13px;; text-transform:capitalize;"> <?= $pil['namamapel'] ?></td>    
                    <td rowspan="2" width="8%" style="border:1px solid;font-size:13px;text-align:center;"> <?= $pil['nilai_akhir'] ?></td>   
                    <td style="border:1px solid;font-size:12px"> <?= $pil['ckmin'] ?></td>     
                </tr>
                <tr>
                    <td style="border:1px solid;font-size:12px"> <?= $pil['ckmax'] ?></td>
                </tr>

                            
        <?php $no++; }  ?>  
        </table>
    <table>
        <?php 
        foreach ($walas as $kl) {
                // if($kl['keahlian'] != '-' and $kl['namakelas'] != 'XII AKL 1' || $kl['keahlian'] != '-' && $kl['namakelas'] != 'XII AKL 2'){ 
                if($kl['namakelas'] == 'XI AKL 1' || $kl['namakelas'] == 'XI AKL 2' || $kl['namakelas'] == 'XI AKL' || $kl['namakelas'] == 'X AKL 1' || $kl['namakelas'] == 'X AKL 2' || $kl['namakelas'] == 'X AKL'){ 
      
      ?>
        
      
          <tr>
          <td style="border:1px solid;font-size:13px;text-align:center;" width="4%"></td>
            <td colspan="3">
            <strong style="">Muatan Lokal</strong>
            </td> 
        </tr>
        
        <?php
                }else if($kl['keahlian'] == '-'){
        ?>

        <?php 
         } 
         break; // Hanya ambil data pertama
         } ?>

    <?php 
    // Hitung nomor untuk mulok berdasarkan jumlah mapel sebelumnya
    $noMulok = count($mapelnilai) + count($mapeljur) + count($mapelpkk) + count($mapelpkl) + count($pilihan) + 1;
    foreach ($mulok as $mul) {
        ?>
           
               
                 <tr>
                    <td rowspan="2" width="4%" style="border:1px solid;font-size:13px;text-align:center;"><?= $noMulok++ ?></td> 
                    <td rowspan="2" width="30%" style="border:1px solid;font-size:13px;; text-transform:capitalize;"> <?= $mul['namamapel'] ?></td>    
                    <td rowspan="2" width="8%" style="border:1px solid;font-size:13px;text-align:center;"> <?= $mul['nilai_akhir'] ?></td>   
                    <td style="border:1px solid;font-size:12px"> <?= $mul['ckmin'] ?></td>     
                </tr>
                <tr>
                    <td style="border:1px solid;font-size:12px"> <?= $mul['ckmax'] ?></td>
                </tr>

                            
        <?php } ?>  
       
        
       
        
    </table>        
   
    <table class="mt-1" style="border:none; ">
                    <tr>
                        <td width="45%">
                            <div class="mapel">
                                <table>
                                    <tr style="background-color:#FFDFDF">
                                        <th style="text-align:center">No</th>
                                        <th style="text-align:center">Ekstrakulikuler</th>
                                        <th style="text-align:center">Keterangan</th>
                                    </tr>
                                <?php 
                                    $no = 1;
                                foreach ($ekskul as $eks) {
                                    ?>
                                    
                                            
                                            <?php 
                                                if($eks['nis'] != ''){
                                            ?>
                                              <tr>
                                                <td style="border:1px solid;font-size:13px;text-align:center;"> 1 </td> 
                                                <td style="border:1px solid;font-size:13px;text-align:center; text-transform:capitalize;"> <?= $eks['namaekskul'] ?></td>    
                                                <td style="border:1px solid;font-size:13px;text-align:center;"> <?= $eks['ket'] ?></td>   
                                            </tr>
                                            <tr>
                                                <td style="border:1px solid;font-size:13px;text-align:center;"> 2 </td> 
                                                <td style="border:1px solid;font-size:13px;text-align:center; text-transform:capitalize;"> <?= $eks['namaekskul2'] ?></td>    
                                                <td style="border:1px solid;font-size:13px;text-align:center;"> <?= $eks['ket2'] ?></td>   
                                            </tr>
                                            <tr>
                                                <td style="border:1px solid;font-size:13px;text-align:center;"> 3 </td> 
                                                <td style="border:1px solid;font-size:13px;text-align:center; text-transform:capitalize;"> <?= $eks['namaekskul3'] ?></td>    
                                                <td style="border:1px solid;font-size:13px;text-align:center;"> <?= $eks['ket3'] ?></td>   
                                            </tr>
                                            <?php
                                                }else{
                                            ?>
                                            <?php 
                                                } 
                                            ?>               
                                    <?php $no++; }  ?>
                                </table>
                            </div>
                        </td>
                        <td></td>
                        <td width="30%">
                        <div class="mapel">
                                <table>
                                    <tr style="background-color:#FFDFDF">
                                        <th style="text-align:center" colspan="3">Ketidakhadiran</th>
                                    </tr>
                                <?php 
                                    $no = 1;
                                foreach ($absen as $abs) {
                                    ?>                 
                                            <tr>
                                                <td style="border:1px solid;font-size:13px;padding-left:12px;">Sakit</td> 
                                                <td style="border:1px solid;font-size:13px; text-transform:capitalize;text-align:center"> <?= $abs['sakit'] ?></td>    
                                                <td style="border:1px solid;font-size:13px;padding-left:12px;"> Hari</td>   
                                            </tr>  
                                            <tr>
                                                <td style="border:1px solid;font-size:13px;padding-left:12px;">Izin</td> 
                                                <td style="border:1px solid;font-size:13px; text-transform:capitalize;text-align:center"> <?= $abs['izin'] ?></td>    
                                                <td style="border:1px solid;font-size:13px;padding-left:12px;"> Hari</td>   
                                            </tr> 
                                            <tr>
                                                <td style="border:1px solid;font-size:13px;padding-left:12px;">Tanpa Keterangan</td> 
                                                <td style="border:1px solid;font-size:13px; text-transform:capitalize;text-align:center"> <?= $abs['alpha'] ?></td>    
                                                <td style="border:1px solid;font-size:13px;padding-left:12px;"> Hari</td>   
                                            </tr>             
                                    <?php $no++; }  ?>
                                </table>
                            </div>
                        </td>
                    </tr>
    </table>

</div>

<table width="100%" class="mt-1">
    <?php 
    setlocale(LC_TIME, 'id_ID');

    // Get the current date
    $timestamp = time();
    $tanggal = strftime('%d', $timestamp);  // Day
    $bulan = strftime('%B', $timestamp);   // Month
    $tahun = strftime('%Y', $timestamp);   // Year
    
    // Hitung rata-rata nilai dari semua mata pelajaran (hanya nilai yang sudah diinput)
    $totalNilai = 0;
    $jumlahNilai = 0;
    
    // Mapel Nilai Umum
    if (isset($mapelnilai) && (is_array($mapelnilai) || is_object($mapelnilai))) {
        foreach ($mapelnilai as $mpl) {
            $nilai = is_array($mpl) ? ($mpl['nilai_akhir'] ?? null) : ($mpl->nilai_akhir ?? null);
            // Hanya hitung nilai yang sudah diinput (tidak null, tidak kosong, dan numeric)
            if ($nilai !== null && $nilai !== '' && is_numeric($nilai)) {
                $totalNilai += floatval($nilai);
                $jumlahNilai++;
            }
        }
    }
    
    // Mapel Jurusan
    if (isset($mapeljur) && (is_array($mapeljur) || is_object($mapeljur))) {
        foreach ($mapeljur as $jur) {
            $nilai = is_array($jur) ? ($jur['nilai_akhir'] ?? null) : ($jur->nilai_akhir ?? null);
            // Hanya hitung nilai yang sudah diinput (tidak null, tidak kosong, dan numeric)
            if ($nilai !== null && $nilai !== '' && is_numeric($nilai)) {
                $totalNilai += floatval($nilai);
                $jumlahNilai++;
            }
        }
    }
    
    // Mapel PKK
    if (isset($mapelpkk) && (is_array($mapelpkk) || is_object($mapelpkk))) {
        foreach ($mapelpkk as $pkk) {
            $nilai = is_array($pkk) ? ($pkk['nilai_akhir'] ?? null) : ($pkk->nilai_akhir ?? null);
            // Hanya hitung nilai yang sudah diinput (tidak null, tidak kosong, dan numeric)
            if ($nilai !== null && $nilai !== '' && is_numeric($nilai)) {
                $totalNilai += floatval($nilai);
                $jumlahNilai++;
            }
        }
    }
    
    // Mapel Pilihan
    if (isset($pilihan) && (is_array($pilihan) || is_object($pilihan))) {
        foreach ($pilihan as $pil) {
            $nilai = is_array($pil) ? ($pil['nilai_akhir'] ?? null) : ($pil->nilai_akhir ?? null);
            // Hanya hitung nilai yang sudah diinput (tidak null, tidak kosong, dan numeric)
            if ($nilai !== null && $nilai !== '' && is_numeric($nilai)) {
                $totalNilai += floatval($nilai);
                $jumlahNilai++;
            }
        }
    }
    
    // Mapel Mulok
    if (isset($mulok) && (is_array($mulok) || is_object($mulok))) {
        foreach ($mulok as $mul) {
            $nilai = is_array($mul) ? ($mul['nilai_akhir'] ?? null) : ($mul->nilai_akhir ?? null);
            // Hanya hitung nilai yang sudah diinput (tidak null, tidak kosong, dan numeric)
            if ($nilai !== null && $nilai !== '' && is_numeric($nilai)) {
                $totalNilai += floatval($nilai);
                $jumlahNilai++;
            }
        }
    }
    
    // Mapel PKL
    if (isset($mapelpkl) && (is_array($mapelpkl) || is_object($mapelpkl))) {
        foreach ($mapelpkl as $pkl) {
            $nilai = is_array($pkl) ? ($pkl['nilai_akhir'] ?? null) : ($pkl->nilai_akhir ?? null);
            // Hanya hitung nilai yang sudah diinput (tidak null, tidak kosong, dan numeric)
            if ($nilai !== null && $nilai !== '' && is_numeric($nilai)) {
                $totalNilai += floatval($nilai);
                $jumlahNilai++;
            }
        }
    }
    
    // Hitung rata-rata (dari nilai yang sudah diinput saja)
    $rataRata = ($jumlahNilai > 0) ? ($totalNilai / $jumlahNilai) : 0;
    
    // Cek apakah siswa kelas 12
    $isKelas12 = false;
    if ($dataSiswa) {
        $namakelas = strtoupper($dataSiswa['namakelas'] ?? $dataSiswa->namakelas ?? '');
        $kelasId = $dataSiswa['kelas'] ?? $dataSiswa->kelas ?? null;
        // Cek dari namakelas yang mengandung "XII" atau kelas yang berisi 12
        // Juga cek variasi seperti "12", "XII", "12 ", dll
        if (strpos($namakelas, 'XII') !== false || 
            strpos($namakelas, '12') !== false || 
            $kelasId == 12 || 
            (is_numeric($kelasId) && intval($kelasId) == 12)) {
            $isKelas12 = true;
        }
    }
    
    // Tentukan keputusan berdasarkan rata-rata (hanya untuk semester Genap)
    // Hanya tampilkan keputusan jika semester Genap
    $keputusan = '';
    $teksKeputusan = '';
    if (strtoupper($semesterSiswa) == 'GENAP') {
        if ($isKelas12) {
            // Untuk kelas 12: LULUS / TIDAK LULUS
            $teksKeputusan = 'KEPUTUSAN<br>Berdasarkan Pencapaian Pada Peserta Didik Ditetapkan :';
            if ($jumlahNilai == 0) {
                // Jika belum ada nilai yang diinput sama sekali
                $keputusan = '<strong>-</strong><br><em>(Belum ada data nilai)</em>';
            } else if ($rataRata < 75) {
                $keputusan = '<strong>TIDAK LULUS</strong><br>';
            } else {
                $keputusan = '<strong>LULUS</strong><br>';
            }
        } else {
            // Untuk kelas selain 12: NAIK KELAS / Tidak Naik Kelas
            $teksKeputusan = 'KEPUTUSAN<br>Berdasarkan Pencapaian Pada Semester 1 dan 2 Peserta Didik Ditetapkan :';
            if ($jumlahNilai == 0) {
                // Jika belum ada nilai yang diinput sama sekali
                $keputusan = '<strong>-</strong><br><em>(Belum ada data nilai)</em>';
            } else if ($rataRata < 75) {
                $keputusan = '<strong>TIDAK NAIK KELAS</strong><br>';
            } else {
                $keputusan = '<strong>NAIK KELAS</strong><br>';
            }
        }
    }
    ?>
    <?php if (strtoupper($semesterSiswa) == 'GENAP'): ?>
    <tr>
        <td width="25%"></td>
        <td width="45%"><strong><?= $teksKeputusan ?></strong></td>
        <td width="30%"><br></td>
    </tr>
    <tr style="vertical-align: top;"> 
        <td width="20%"><strong>Orang Tua / Wali</strong></td>
        <td width="45%"><?= $keputusan ?></td>
        <td width="30%" style="vertical-align: top;"><?= $tanggalRaportFormatted ?><br><strong>Wali Kelas</strong></td>
    </tr>
    <?php else: ?>
    <tr style="vertical-align: top;"> 
        <td width="20%"><strong>Orang Tua / Wali</strong></td>
        <td width="45%"></td>
        <td width="30%" style="vertical-align: top;"><?= $tanggalRaportFormatted ?><br><strong>Wali Kelas</strong></td>
    </tr>
    <?php endif; ?>
    <tr>
        <td width="25%"></td>
        <td width="45%">  <br><br></td>
        <td width="45%"></td>
    </tr>
    <tr>
        <td width="25%"></td>
        <td width="40%" style="text-align:center"></td>
        <td width="45%"></td>
    </tr>
    <tr>
        <td width="25%"></td>
        <td width="45%"></td>
        <td width="45%"></td>
    </tr>
    <tr>
        <td width="20%"><strong>................................</strong></td>
        <td width="45%"></td>
        <td width="30%" style="line-height: 1;">
        <?php 
        if (!function_exists('formatNamaGelar')) {
            function formatNamaGelar($nama) {
                if (!$nama) return '';
                $parts = explode(',', $nama);
                
                // Perbaiki nama utama (huruf besar di awal kata)
                $namaUtama = ucwords(strtolower(trim($parts[0])));
                
                // Replace gelar umum jika penulisannya tanpa koma
                $namaUtama = str_replace(
                    [' S.pd', ' S.t', ' S.kom', ' S.ag', ' M.pd', ' M.kom', ' S.si', ' M.si', ' S.e', ' M.m', ' S.sos', ' M.sos', ' Gr.'], 
                    [' S.Pd', ' S.T', ' S.Kom', ' S.Ag', ' M.Pd', ' M.Kom', ' S.Si', ' M.Si', ' S.E', ' M.M', ' S.Sos', ' M.Sos', ' Gr.'], 
                    $namaUtama
                );
                
                if (count($parts) > 1) {
                    $gelar = [];
                    for ($i = 1; $i < count($parts); $i++) {
                        // Biarkan gelar apa adanya sesuai data asli
                        $gelar[] = trim($parts[$i]);
                    }
                    return $namaUtama . ', ' . implode(', ', $gelar);
                }
                return $namaUtama;
            }
        }
        
        // PERBAIKAN: Gunakan walikelas yang sudah di-pass dari controller
        if (isset($walikelas) && $walikelas) {
        ?>
            <strong><u><?= formatNamaGelar($walikelas->namawalas ?? $walikelas['namawalas']) ?></u><br>NUPTK. <?= $walikelas->nuptk ?? $walikelas['nuptk'] ?? '' ?></strong>
        <?php 
        } else {
            // Fallback: cari walas dari $guru berdasarkan id_kelas
            $idKelasSiswa = null;
            foreach ($walas as $row) {
                $idKelasSiswa = $row->id_kelas ?? $row['id_kelas'] ?? null;
                break;
            }
            
            if ($idKelasSiswa) {
                foreach ($guru as $gur) {
                    $gurIdKelas = is_array($gur) ? ($gur['id_kelas'] ?? null) : ($gur->id_kelas ?? null);
                    if ($idKelasSiswa == $gurIdKelas) {
        ?>
            <strong><u><?= formatNamaGelar(is_array($gur) ? ($gur['namawalas'] ?? '') : ($gur->namawalas ?? '')) ?></u><br>NUPTK. <?= is_array($gur) ? ($gur['nuptk'] ?? '') : ($gur->nuptk ?? '') ?></strong>
        <?php 
                        break;
                    }
                }
            }
        }
        ?>
        </td>
    </tr>
    <tr height="50px">
        <td width="25%"></td>
        <td width="45%"></td>
        <td width="45%"><strong></strong> </td>
    </tr>
    <tr>
        <td width="25%"></td>
        <td width="30%" style="text-align:center"><strong><strong>Mengetahui,<br> Kepala SMKS Multistudi High School Batam</strong> </strong></td>
        <td width="45%"></td>
    </tr>
    <tr>
        <td width="25%"></td>
        <td width="30%" style="text-align:center"><strong> <br><br> </strong></td>
        <td width="45%"></td>
    </tr>
    <tr height="50px">
        <td width="25%"></td>
        <td width="45%"></td>
        <td width="45%"></td>
    </tr>
    <tr>
        <td width="25%"></td>
        <td width="30%" style="text-align:center; line-height: 1;"><strong><u>Joni Firdaus, S.S., Gr., M.M</u><br>NRKS. 19023L0073160241150015 </strong></td>
        <td width="45%"></td>
    </tr>
    <tr>
        <td width="25%"></td>
        <td width="30%" style="text-align:center"></td>
        <td width="30%"></em></td>
    </tr>
   
    <tr>
        <td width="25%"></td>
        <td width="30%" style="text-align:center"></td>
        <td width="30%"><em><strong>Raport Semester <?= $semesterSiswa ?> TP.<?= $tahunPelajaranSiswa ?></strong></em></td>
    </tr>
   
</table>
            

</div>
@include('js')  

<script>
    window.print();
</script>
</body>
</html>