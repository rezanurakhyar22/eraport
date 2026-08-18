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
    foreach ($walas as $row) {
     ?>  
               <table width="100%">
                    <tr>
                        <td style="font-size:12px" width="20%">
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
                                        <td style="font-size:12px"><strong>Ganjil</strong></td>
                                    </tr>
                                   
                            </table>
                        </td>
                        <td style="font-size:12px" width="45%"></td>
                        <td style="font-size:12px" width="30%">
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
                                                if($row['id_kelas'] == 1 or $row['id_kelas'] == 2 or $row['id_kelas'] == 8 or $row['id_kelas'] == 9 or $row['id_kelas'] == 14 or $row['id_kelas'] == 15){
                                            ?>
                                            <strong>PPLG</strong>
                                            <?php 
                                               }else if($row['id_kelas'] == 3 or $row['id_kelas'] == 4 or $row['id_kelas'] == 10 or $row['id_kelas'] == 11 or $row['id_kelas'] == 16 or $row['id_kelas'] == 17){    
                                            ?> 
                                             <strong>TJKT</strong>
                                            <?php 
                                               }else if($row['id_kelas'] == 5 or $row['id_kelas'] == 12 or $row['id_kelas'] == 18 ){    
                                            ?> 
                                            <strong>Desain Komunikasi Visual</strong>
                                            <?php 
                                               }else if($row['id_kelas'] == 6 or $row['id_kelas'] == 13 or $row['id_kelas'] == 19 or $row['id_kelas'] == 20 or $row['id_kelas'] == 22 ){    
                                            ?> 
                                             <strong>Akuntansi Keuangan dan Lembaga</strong>
                                            <?php 
                                               }else{
                                            ?>  
                                            <strong>SENI PERTUNJUKAN</strong>
                                            <?php 
                                               } 
                                            ?>   
                                    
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
                                        <td style="font-size:12px"><strong>2025/2026</strong></td>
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
            <td style="border:1px solid;font-size:13px;text-align:center;" width="4%"><?= $no ?></td>
            <td colspan="3">
            <strong style=""> Konsentrasi Keahlian</strong>
            </td> 
        </tr>          <?php 
         }else{
        ?> 
        <tr>
        <td style="border:1px solid;font-size:13px;text-align:center;" width="4%"><?= $no ?></td>
            <td colspan="3">
            <strong style="">Dasar Dasar Program Keahlian</strong>
            </td> 
        </tr>  
        <?php 
         } 
         break; // Hanya ambil data pertama
         } ?>    

    <?php 
      
    foreach ($mapeljur as $jur) {
        ?>
           
               
                 <tr>
                    <td rowspan="2" width="4%" style="border:1px solid;font-size:13px;text-align:center;"><?= $jur['urutan_mapel'] ?></td> 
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
    foreach ($mapelpkk as $pkk) {
        ?>
           
               
                 <tr>
                    <td rowspan="2" width="4%" style="border:1px solid;font-size:13px;text-align:center;"><?= $no + 1 ?></td> 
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
        foreach ($walas as $kl) {
                // if($kl['keahlian'] != '-' and $kl['namakelas'] != 'XII AKL 1' || $kl['keahlian'] != '-' && $kl['namakelas'] != 'XII AKL 2'){ 
                    if($kl['namakelas'] == 'XII AKL 1' || $kl['namakelas'] == 'XII AKL 2' || $kl['namakelas'] == 'XII DKV' || $kl['namakelas'] == 'XI DKV'){ 
      
                        ?>
                          
                          <?php 
                              }else if($kl['keahlian'] != "-"){
                          ?>
                           <tr>
                           <td style="border:1px solid;font-size:13px;text-align:center;" width="4%"><?= $no + 2 ?></td>
                              <td colspan="3">
                              <strong style="">Mata Pelajaran Pilihan</strong>
                              </td> 
                          </tr>  
        
      
          
        <?php 
         } 
         break; // Hanya ambil data pertama
         } ?>    

    <?php 
       
    foreach ($pilihan as $pil) {
        ?>
           
               
                 <tr>
                    <td rowspan="2" width="4%" style="border:1px solid;font-size:13px;text-align:center;"> </td> 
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
                if($kl['namakelas'] == 'XI AKL 1' || $kl['namakelas'] == 'XI AKL 2' || $kl['namakelas'] == 'XI AKL'){ 
      
      ?>
        
      
          <tr>
          <td style="border:1px solid;font-size:13px;text-align:center;" width="4%"><?= $no + 3 ?></td>
            <td colspan="3">
            <strong style="">Muatan Lokal</strong>
            </td> 
        </tr>
        
        <?php
                }else if($kl['keahlian'] == '-'){
        ?>
        <tr>
          <td style="border:1px solid;font-size:13px;text-align:center;" width="4%"><?= $no + 1 ?></td>
            <td colspan="3">
            <strong style="">Muatan Lokal</strong>
            </td> 
        </tr>  
        <?php 
         } ?>

    <?php 
       
    foreach ($mulok as $mul) {
        ?>
           
               
                 <tr>
                    <td rowspan="2" width="4%" style="border:1px solid;font-size:13px;text-align:center;"> </td> 
                    <td rowspan="2" width="30%" style="border:1px solid;font-size:13px;; text-transform:capitalize;"> <?= $mul['namamapel'] ?></td>    
                    <td rowspan="2" width="8%" style="border:1px solid;font-size:13px;text-align:center;"> <?= $mul['nilai_akhir'] ?></td>   
                    <td style="border:1px solid;font-size:12px"> <?= $mul['ckmin'] ?></td>     
                </tr>
                <tr>
                    <td style="border:1px solid;font-size:12px"> <?= $mul['ckmax'] ?></td>
                </tr>

                            
        <?php $no++; }  }  ?>  
        <?php 
    foreach ($mapelpkl as $pkl) {
        ?>
           
               
                 <tr>
                    <td rowspan="2" width="4%" style="border:1px solid;font-size:13px;text-align:center;"><?= $no + 3 ?></td> 
                    <td rowspan="2" width="30%" style="border:1px solid;font-size:13px;; text-transform:capitalize;"> <?= $pkl['namamapel'] ?></td>    
                    <td rowspan="2" width="8%" style="border:1px solid;font-size:13px;text-align:center;"> <?= $pkl['nilai_akhir'] ?></td>   
                    <td style="border:1px solid;font-size:12px"> <?= $pkl['ckmin'] ?></td>     
                </tr>
                <tr>
                    <td style="border:1px solid;font-size:12px"> <?= $pkl['ckmax'] ?></td>
                </tr>

                            
        <?php  }  ?>  
        
       
        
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
    ?>
    <tr> 
        <td width="20%"><strong>Orang Tua / Wali</strong></td>
        <td width="45%"></td>
        <td width="30%">Batam, 19 Desember 2025<br><strong>Wali Kelas</strong></td>
    </tr>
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
        <td width="30%">
        <?php 
        
             foreach ($walas as $row) {
                foreach ($guru as $gur) {
                    if($row['id_kelas'] == $gur['id_kelas']){
        ?>
            <strong><u><?= $gur['namawalas'] ?></u><br>NUPTK. <?= $gur['nuptk'] ?? '' ?></strong>
        <?php break; }}} ?>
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
        <td width="30%" style="text-align:center"><strong><u>JONI FIRDAUS, S.S., Gr., M.M</u> </strong></td>
        <td width="45%"></td>
    </tr>
    <tr>
        <td width="25%"></td>
        <td width="30%" style="text-align:center"><strong>NRKS. 19023L0073160241150015 </strong></td>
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
        <td width="30%"><em><strong>Raport Semester Ganjil 2025/2026</strong></em></td>
    </tr>
   
</table>
            

</div>
@include('js')  

<script>
    window.print();
</script>
</body>
</html>