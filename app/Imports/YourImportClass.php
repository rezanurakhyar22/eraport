<?php

namespace App\Imports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Concerns\SkipsEmptyRows;
use Illuminate\Support\Facades\Auth;
use Illuminate\Database\Eloquent\Model;
use App\Models\Siswa;
use App\Models\GuruMapelKelas;
use App\Models\Nilai;

class YourImportClass implements ToModel, WithHeadingRow, SkipsEmptyRows
{
    protected $id_mapel;
    protected $user;
    
    public function __construct($id_mapel = null)
    {
        $this->id_mapel = $id_mapel;
        $this->user = Auth::user();
    }
    
    /**
     * @param array $row
     * @return Nilai|null
     */
    public function model(array $row): ?Nilai
    {
        // Cek fallback awal untuk NIS (untuk penanganan sebelum mapping lengkap)
        $nisCheck = $row['nis_nisn'] ?? $row['nis'] ?? $row['nisn'] ?? $row['NIS / NISN'] ?? $row['NIS/NISN'] ?? ($row[1] ?? null);
        
        // Skip jika ini header atau baris kosong (NIS tidak ada)
        if (empty($row) || empty(trim((string)$nisCheck))) {
            return null;
        }
        
        // Mapping kolom Excel ke database
        // Format Excel: No | NIS/NISN | Nama Siswa | Kelas | Nilai Akhir | CKM Minimum | CKM Maximum
        // Index: 0 | 1 | 2 | 3 | 4 | 5 | 6
        
        // Cek apakah ini array dengan index numerik atau associative array (dari heading)
        // Jika ada key numerik (0, 1, 2, dll) dan tidak ada key 'nis_nisn', berarti numeric array
        $isNumericArray = (isset($row[0]) || isset($row[1])) && !isset($row['nis_nisn']) && !isset($row['nis']) && !isset($row['nisn']);
        
        if ($isNumericArray) {
            // Menggunakan array index numerik
            // Format: [0] = No, [1] = NIS/NISN, [2] = Nama, [3] = Kelas, [4] = Nilai Akhir, [5] = CKM Min, [6] = CKM Max
            // Skip baris header jika kolom pertama adalah "No" atau "NIS" atau teks lainnya
            if (isset($row[0]) && is_string($row[0]) && (strtolower(trim($row[0])) === 'no' || strtolower(trim($row[0])) === 'nis' || strtolower(trim($row[0])) === 'nis/nisn')) {
                return null; // Skip header row
            }
            
            // Ambil data dari index yang benar
            $nis = isset($row[1]) ? trim($row[1]) : null; // Kolom 1: NIS/NISN
            $nilaiAkhir = isset($row[4]) ? $row[4] : null; // Kolom 4: Nilai Akhir
            $ckmin = isset($row[5]) ? $row[5] : null; // Kolom 5: CKM Minimum
            $ckmax = isset($row[6]) ? $row[6] : null; // Kolom 6: CKM Maximum
        } else {
            // Menggunakan associative array (dari heading)
            // Cek berbagai kemungkinan nama kolom
            $nis = $row['nis_nisn'] ?? $row['nis'] ?? $row['nisn'] ?? $row['NIS / NISN'] ?? $row['NIS/NISN'] ?? null;
            $nilaiAkhir = $row['nilai_akhir'] ?? $row['Nilai Akhir'] ?? null;
            $ckmin = $row['capaian_kompetensi_minimum'] ?? $row['Capaian Kompetensi Minimum'] ?? $row['ckm_minimum'] ?? $row['ckmin'] ?? null;
            $ckmax = $row['capaian_kompetensi_maximum'] ?? $row['Capaian Kompetensi Maximum'] ?? $row['ckm_maximum'] ?? $row['ckmax'] ?? null;
        }
        
        // Validasi NIS
        if (empty($nis)) {
            return null;
        }
        
        // Skip jika NIS adalah header atau label
        $skipNisValues = ['nis', 'nisn', 'nis/nisn', 'no', 'nama', 'nama siswa', 'kelas', 'nilai akhir'];
        if (in_array(strtolower(trim($nis)), $skipNisValues)) {
            return null; // Skip baris header
        }
        
        // Cari siswa berdasarkan NIS
        $siswa = Siswa::where('nis', $nis)->orWhere('id_siswa', $nis)->first();
        if (!$siswa) {
            return null; // Skip jika siswa tidak ditemukan
        }
        
        // Validasi akses untuk guru non-walikelas
        if ($this->user && $this->user->role === 'guru' && (!$this->user->id_kelas || $this->user->id_kelas == 0)) {
            // Cek apakah mapel ini adalah mapel yang diajar oleh guru
            if ($this->id_mapel) {
                $hasAccess = false;
                try {
                    $hasAccess = GuruMapelKelas::where('id_walas', $this->user->reference_id)
                        ->where('id_mapel', $this->id_mapel)
                        ->where('id_kelas', $siswa->kelas)
                        ->exists();
                } catch (\Exception $e) {
                    // Jika tabel belum ada, gunakan fallback
                }
                
                // Fallback: cek id_mapel di tb_walas
                if (!$hasAccess && $this->user->id_mapel) {
                    $hasAccess = ($this->id_mapel == $this->user->id_mapel);
                }
                
                if (!$hasAccess) {
                    return null; // Skip jika tidak memiliki akses
                }
            }
        }
        
        // Validasi nilai_akhir harus integer atau bisa dikonversi ke integer
        $nilaiAkhirInt = null;
        if (!empty($nilaiAkhir)) {
            // Hapus spasi dan coba konversi
            $nilaiAkhir = trim($nilaiAkhir);
            
            // Skip jika ini adalah header atau label (seperti "Kelas", "Nilai Akhir", dll)
            $skipValues = ['kelas', 'nilai akhir', 'nilai_akhir', 'ckm minimum', 'ckm maximum', 'capaian kompetensi minimum', 'capaian kompetensi maximum', 'no', 'nis', 'nisn', 'nama siswa', 'nama'];
            if (in_array(strtolower($nilaiAkhir), $skipValues)) {
                return null; // Skip baris header
            }
            
            // Cek apakah nilai bisa dikonversi ke integer
            if (is_numeric($nilaiAkhir)) {
                $nilaiAkhirFloat = (float) $nilaiAkhir;
                // Pembulatan: jika desimal >= 0.5 bulatkan ke atas, jika < 0.5 bulatkan ke bawah
                $nilaiAkhirInt = (int) round($nilaiAkhirFloat);
                // Validasi range 0-100
                if ($nilaiAkhirInt < 0 || $nilaiAkhirInt > 100) {
                    $nilaiAkhirInt = null;
                }
            } elseif (is_string($nilaiAkhir) && preg_match('/^\d+(\.\d+)?$/', $nilaiAkhir)) {
                // Jika string tapi berisi angka (bisa dengan desimal)
                $nilaiAkhirFloat = (float) $nilaiAkhir;
                // Pembulatan: jika desimal >= 0.5 bulatkan ke atas, jika < 0.5 bulatkan ke bawah
                $nilaiAkhirInt = (int) round($nilaiAkhirFloat);
                if ($nilaiAkhirInt < 0 || $nilaiAkhirInt > 100) {
                    $nilaiAkhirInt = null;
                }
            }
            // Jika tidak bisa dikonversi, biarkan null (skip nilai ini)
        }
        
        // Ambil data siswa untuk kelas, semester, dll
        $kelas = $siswa->kelas ?? null;
        $semester = $siswa->semester ?? 'Ganjil';
        $programKeahlian = $siswa->program_keahlian ?? null;
        $keahlian = $siswa->keahlian ?? '-';
        $tahunPelajaran = $siswa->tahun_pelajaran ?? '2025/2026';
        
        // Cek apakah sudah ada nilai untuk siswa, mapel, kelas, dan semester ini
        $existingNilai = Nilai::where('nis', $siswa->id_siswa)
            ->where('id_mapel', $this->id_mapel)
            ->where('kelas', $kelas)
            ->where('semester', $semester)
            ->first();
        
        if ($existingNilai) {
            // Update nilai yang sudah ada
            $existingNilai->nilai_akhir = $nilaiAkhirInt;
            $existingNilai->ckmin = !empty($ckmin) ? trim($ckmin) : null;
            $existingNilai->ckmax = !empty($ckmax) ? trim($ckmax) : null;
            // Update juga data historis
            $existingNilai->kelas = $kelas;
            $existingNilai->semester = $semester;
            $existingNilai->program_keahlian = $programKeahlian;
            $existingNilai->keahlian = $keahlian;
            $existingNilai->tahun_pelajaran = $tahunPelajaran;
            $existingNilai->save();
            return $existingNilai;
        } else {
            // Buat nilai baru dengan data historis
            return Nilai::create([
                'nis' => $siswa->id_siswa, // Gunakan id_siswa sebagai foreign key
                'kelas' => $kelas,
                'semester' => $semester,
                'program_keahlian' => $programKeahlian,
                'keahlian' => $keahlian,
                'tahun_pelajaran' => $tahunPelajaran,
                'id_mapel' => $this->id_mapel,
                'nilai_akhir' => $nilaiAkhirInt,
                'ckmin' => !empty($ckmin) ? trim($ckmin) : null,
                'ckmax' => !empty($ckmax) ? trim($ckmax) : null,
            ]);
        }
    }
    
    /**
     * Skip heading row
     */
    public function headingRow(): int
    {
        return 1;
    }
}
