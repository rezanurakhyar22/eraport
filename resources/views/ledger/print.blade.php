<br>
<br>
<h1>Ledger Semester {{ $selectedSemester ?? 'Ganjil' }}</h1>
<br>
<table border="1" width="100%">
    <tr>
        <td rowspan="2" style="text-align:center;background-color:#7C93C3">No</td>
        <td rowspan="2" style="text-align:center;background-color:#7C93C3">Nama</td>
        <td rowspan="2" style="text-align:center;background-color:#7C93C3">Nis</td>

        <?php
          foreach ($mapeldistinct as $mpl) {
            $mplIdKelas = $mpl->id_kelas ?? $mpl['id_kelas'] ?? null;
            if($mplIdKelas == $id){
        ?>
        <td colspan="3" style="text-align:center;background-color:#7C93C3"><?= $mpl->namamapel ?? $mpl['namamapel']?></td>
        <?php }} ?>
        <td rowspan="2" style="text-align:center;background-color:#7C93C3">Jumlah NA</td>
        <td rowspan="2" style="text-align:center;background-color:#7C93C3">Rata Rata Na</td>
        <td rowspan="2" style="text-align:center;background-color:#7C93C3">Peringkat</td>
        <td rowspan="2" style="text-align:center;background-color:#7C93C3">Sakit</td>
        <td rowspan="2" style="text-align:center;background-color:#7C93C3">Izin</td>
        <td rowspan="2" style="text-align:center;background-color:#7C93C3">Alpha</td>
        <td colspan="2" style="text-align:center;background-color:#7C93C3">Ekstrakurikuler 1</td>
        <td colspan="2" style="text-align:center;background-color:#7C93C3">Ekstrakurikuler 2</td>
        <td colspan="2" style="text-align:center;background-color:#7C93C3">Ekstrakurikuler 3</td>
    </tr>
    <tr>
    <?php
          foreach ($mapeldistinct as $mpl) {
            $mplIdKelas = $mpl->id_kelas ?? $mpl['id_kelas'] ?? null;
            if($mplIdKelas == $id){
        ?>
       <td  style="text-align:center;background-color:#FFC5C5">NA</td>
       <td  style="text-align:center;background-color:#FFC5C5">CKM Min</td>
        <td  style="text-align:center;background-color:#FFC5C5">CKM Max</td>
        <?php }} ?>
        <td style="text-align:center;background-color:#FFC5C5">Nama</td>
        <td style="text-align:center;background-color:#FFC5C5">Ket</td>
        <td style="text-align:center;background-color:#FFC5C5">Nama</td>
        <td style="text-align:center;background-color:#FFC5C5">Ket</td>
        <td style="text-align:center;background-color:#FFC5C5">Nama</td>
        <td style="text-align:center;background-color:#FFC5C5">Ket</td>
    </tr>

    <?php
         $no =1;
          foreach ($walas as $nilai) {
            $nilaiIdKelas = $nilai->id_kelas ?? $nilai['id_kelas'] ?? null;
            if($nilaiIdKelas == $id){
        ?>
        <tr>
        <td style="text-align:center"><?= $no ?></td>
        <td style="text-align:center;text-transform:uppercase;"><?= $nilai->nama ?? $nilai['nama'] ?></td>
        <td style="text-align:center"><?= $nilai->nis ?? $nilai['nis'] ?></td>
        <?php
          $nilaiIdSiswa = $nilai->id_siswa ?? $nilai['id_siswa'] ?? null;
          foreach ($mapeldistinct as $mpl) {
            $mplIdKelas = $mpl->id_kelas ?? $mpl['id_kelas'] ?? null;
            $mplIdMapel = $mpl->id_mapel ?? $mpl['id_mapel'] ?? null;
            if($mplIdKelas == $id){
              // Cari nilai untuk mapel ini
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
        ?>
        <td style="text-align:center;background-color:#9EB8D9"><?= $foundNilai ?? '-' ?></td>
        <td style="text-align:center;background-color:#B4BDFF"><?= $foundCkmin ?? '-' ?></td>
        <td style="text-align:center;background-color:#B4BDFF"><?= $foundCkmax ?? '-' ?></td>
        <?php }} ?>

        <td style="text-align:center">
        <?php
          $nilaiIdSiswa = $nilai->id_siswa ?? $nilai['id_siswa'] ?? null;
          foreach ($sumForEachId as $orderId => $totalSum) {
            if($nilaiIdSiswa == $orderId ){
        ?>
          <?= $totalSum ?>
        <?php }} ?>
        </td>


        <td style="text-align:center">
        <?php
          $nilaiIdSiswa = $nilai->id_siswa ?? $nilai['id_siswa'] ?? null;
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
        ?>
        </td>


        <td style="text-align:center">
        <?php
          $nilaiIdSiswa = $nilai->id_siswa ?? $nilai['id_siswa'] ?? null;
          foreach ($results as $juara ) {
            if($nilaiIdSiswa == $juara->nis){
               
        ?>
         <?= $juara->ranking ?>
        <?php }} ?>
        </td>



      



        <?php
          $nilaiIdSiswa = $nilai->id_siswa ?? $nilai['id_siswa'] ?? null;
          $absenData = null;
          foreach ($absen as $abs) {
            $absIdKelas = $abs->id_kelas ?? $abs['id_kelas'] ?? null;
            $absNis = $abs->nis ?? $abs['nis'] ?? null;
            if($absIdKelas == $id && $nilaiIdSiswa == $absNis) {
              $absenData = $abs;
              break;
            }
          }
        ?>
        <td style="text-align:center;background-color:#B4BDFF">
          <?= $absenData ? ($absenData->sakit ?? $absenData['sakit'] ?? '-') : '-' ?>
        </td>
        <td style="text-align:center;background-color:#B4BDFF">
          <?= $absenData ? ($absenData->izin ?? $absenData['izin'] ?? '-') : '-' ?>
        </td>
        <td style="text-align:center;background-color:#B4BDFF">
          <?= $absenData ? ($absenData->alpha ?? $absenData['alpha'] ?? '-') : '-' ?>
        </td>



        <?php
          $nilaiIdSiswa = $nilai->id_siswa ?? $nilai['id_siswa'] ?? null;
          $ekskulData = null;
          foreach ($ekskul as $eks) {
            $eksIdKelas = $eks->id_kelas ?? $eks['id_kelas'] ?? null;
            $eksNis = $eks->nis ?? $eks['nis'] ?? null;
            if($eksIdKelas == $id && $nilaiIdSiswa == $eksNis) {
              $ekskulData = $eks;
              break;
            }
          }
        ?>
        <td style="text-align:center;background-color:#B4BDFF">
          <?= $ekskulData ? ($ekskulData->namaekskul ?? $ekskulData['namaekskul'] ?? '-') : '-' ?>
        </td>
        <td style="text-align:center;background-color:#B4BDFF">
          <?= $ekskulData ? ($ekskulData->ket ?? $ekskulData['ket'] ?? '-') : '-' ?>
        </td>
        <td style="text-align:center;background-color:#B4BDFF">
          <?= $ekskulData ? ($ekskulData->namaekskul2 ?? $ekskulData['namaekskul2'] ?? '-') : '-' ?>
        </td>
        <td style="text-align:center;background-color:#B4BDFF">
          <?= $ekskulData ? ($ekskulData->ket2 ?? $ekskulData['ket2'] ?? '-') : '-' ?>
        </td>
        <td style="text-align:center;background-color:#B4BDFF">
          <?= $ekskulData ? ($ekskulData->namaekskul3 ?? $ekskulData['namaekskul3'] ?? '-') : '-' ?>
        </td>
        <td style="text-align:center;background-color:#B4BDFF">
          <?= $ekskulData ? ($ekskulData->ket3 ?? $ekskulData['ket3'] ?? '-') : '-' ?>
        </td>

        </tr>

        <?php $no++; }} ?>


</table>