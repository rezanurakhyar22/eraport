# 🔧 Cara Menambahkan ServerSignature Off ke httpd.conf

## 📍 Lokasi File

**File:** `C:\xampp\apache\conf\httpd.conf`

---

## 🚀 Metode 1: Menggunakan Script Otomatis (Paling Mudah)

### Langkah 1: Jalankan Script

Double-click file:
```
add_server_signature_off.bat
```

Script ini akan:
- ✅ Backup file httpd.conf
- ✅ Menambahkan `ServerTokens Prod` dan `ServerSignature Off`
- ✅ Restart Apache (opsional)

### Langkah 2: Restart Apache

Jika script tidak otomatis restart, restart manual:
- XAMPP Control Panel → Stop Apache → Start Apache

---

## ✏️ Metode 2: Manual Edit (Jika Script Tidak Bisa)

### Langkah 1: Buka File httpd.conf

1. Buka Notepad atau text editor **sebagai Administrator**
2. Buka file: `C:\xampp\apache\conf\httpd.conf`

### Langkah 2: Cari Lokasi yang Tepat

Cari salah satu lokasi berikut untuk menambahkan konfigurasi:

#### Opsi A: Setelah ServerName (Recommended)

Cari baris seperti ini:
```apache
# ServerName gives the name and port that the server uses to identify itself.
ServerName localhost:80
```

Tambahkan setelah baris tersebut:
```apache
# ServerName gives the name and port that the server uses to identify itself.
ServerName localhost:80

# Security: Hide server information
ServerTokens Prod
ServerSignature Off
```

#### Opsi B: Di Bagian Security (Jika Ada)

Cari bagian yang berisi konfigurasi security atau server configuration, tambahkan:
```apache
# Security: Hide server information
ServerTokens Prod
ServerSignature Off
```

#### Opsi C: Di Akhir File (Jika Tidak Yakin)

Scroll ke bagian paling bawah file, sebelum tag penutup (jika ada), tambahkan:
```apache
# Security: Hide server information
ServerTokens Prod
ServerSignature Off
```

### Langkah 3: Simpan File

1. Tekan `Ctrl + S` untuk save
2. Pastikan file tersimpan dengan benar

### Langkah 4: Restart Apache

- XAMPP Control Panel → Stop Apache → Start Apache

---

## ✅ Verifikasi

### Cara 1: Cek File httpd.conf

```powershell
# Cek apakah ServerSignature sudah ada
Get-Content "C:\xampp\apache\conf\httpd.conf" | Select-String -Pattern "ServerSignature"
```

Harus menampilkan:
```
ServerSignature Off
```

### Cara 2: Cek via Browser

1. Buka browser
2. Akses aplikasi
3. Buka Developer Tools (F12) → Network tab
4. Refresh halaman
5. Cek header response — tidak ada informasi server

### Cara 3: Test Error Page

1. Akses URL yang tidak ada (misalnya: `http://localhost:8080/eraportmhs/test404`)
2. Error page tidak boleh menampilkan informasi server Apache

---

## 📝 Penjelasan Konfigurasi

### ServerTokens Prod

```apache
ServerTokens Prod
```

**Fungsi:**
- Menyembunyikan versi Apache yang detail
- Hanya menampilkan "Apache" tanpa versi
- Mencegah attacker mengetahui versi Apache untuk exploit

**Opsi:**
- `Prod` - Hanya "Apache" (paling aman)
- `Major` - "Apache/2"
- `Minor` - "Apache/2.4"
- `Min` - "Apache/2.4.xx"
- `OS` - "Apache/2.4.xx (Win32)"
- `Full` - Informasi lengkap (tidak aman)

### ServerSignature Off

```apache
ServerSignature Off
```

**Fungsi:**
- Menghilangkan informasi server di:
  - Error pages (404, 500, dll)
  - Footer server-generated pages
- Mencegah informasi server terlihat oleh user

**Opsi:**
- `Off` - Tidak menampilkan informasi server (aman)
- `On` - Menampilkan informasi server (tidak aman)

---

## ⚠️ Troubleshooting

### Error: "Access Denied" saat edit

**Solusi:**
1. Buka Notepad sebagai Administrator
2. Atau copy file ke tempat lain, edit, lalu copy kembali

### Error: Apache tidak bisa start setelah edit

**Solusi:**
1. Cek syntax di httpd.conf (mungkin ada typo)
2. Restore dari backup file
3. Cek error log: `C:\xampp\apache\logs\error.log`

### ServerSignature masih muncul

**Solusi:**
1. Pastikan sudah restart Apache
2. Clear browser cache
3. Cek apakah ada konfigurasi lain yang override
4. Cek virtual host configuration

---

## 🔒 Keamanan

Dengan menambahkan konfigurasi ini:
- ✅ Informasi server tersembunyi dari user
- ✅ Versi Apache tidak terlihat
- ✅ Mencegah attacker mengetahui versi untuk exploit
- ✅ Meningkatkan security score

---

## 📚 Referensi

- Dokumentasi Apache: https://httpd.apache.org/docs/2.4/mod/core.html#servertokens
- Dokumentasi Apache: https://httpd.apache.org/docs/2.4/mod/core.html#serversignature

---

**Dibuat:** $(date)  
**Versi:** 1.0  
**Aplikasi:** E-Rapor SMK Multistudi High School Batam

