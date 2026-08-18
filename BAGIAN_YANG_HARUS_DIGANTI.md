# ⚠️ BAGIAN YANG HARUS DIGANTI SAAT IP/URL BERUBAH

Dokumen ini menandai **SEMUA** bagian yang perlu diganti saat IP atau URL aplikasi berubah.

---

## 🔴 BAGIAN WAJIB (HARUS DIGANTI)

### 1. File `.env` - Baris `APP_URL` ⭐ **PALING PENTING**

**Lokasi:** Root folder aplikasi (file `.env`)

**Baris yang perlu diganti:**
```env
APP_URL=http://IP_LAMA/eraportmhs
```

**Menjadi:**
```env
APP_URL=http://IP_BARU/eraportmhs
```

**Contoh:**
```env
# Sebelum
APP_URL=http://192.168.1.100/eraportmhs

# Sesudah
APP_URL=http://192.168.1.200/eraportmhs
```

**Cara mengganti:**
1. Buka file `.env` dengan text editor
2. Cari baris yang dimulai dengan `APP_URL=`
3. Ganti URL/IP setelah tanda `=`
4. Simpan file

---

### 2. File `.env` - Baris `DB_HOST` (Jika menggunakan IP)

**Lokasi:** Root folder aplikasi (file `.env`)

**Baris yang perlu diganti (HANYA jika database menggunakan IP, bukan localhost):**
```env
DB_HOST=IP_LAMA
```

**Menjadi:**
```env
DB_HOST=IP_BARU
```

**Contoh:**
```env
# Sebelum (jika database di server lain dengan IP)
DB_HOST=192.168.1.100

# Sesudah
DB_HOST=192.168.1.200

# Jika database di localhost, TIDAK PERLU DIUBAH:
DB_HOST=localhost
```

**Catatan:** 
- Jika `DB_HOST=localhost` atau `DB_HOST=127.0.0.1`, **TIDAK PERLU DIUBAH**
- Hanya perlu diubah jika database berada di server lain dengan IP tertentu

---

## 🟡 BAGIAN OPSIONAL (Hanya jika diperlukan)

### 3. File `.htaccess` - Nama Folder (Hanya jika aplikasi di subfolder)

**Lokasi:** Root folder aplikasi (file `.htaccess`)

**Baris yang perlu diganti (HANYA jika nama folder aplikasi berubah):**
```apache
RewriteBase /NAMA_FOLDER_LAMA/
RewriteCond %{REQUEST_URI} !^/NAMA_FOLDER_LAMA/public/
RewriteRule ^(.*)$ NAMA_FOLDER_LAMA/public/$1 [L]
```

**Menjadi:**
```apache
RewriteBase /NAMA_FOLDER_BARU/
RewriteCond %{REQUEST_URI} !^/NAMA_FOLDER_BARU/public/
RewriteRule ^(.*)$ NAMA_FOLDER_BARU/public/$1 [L]
```

**Contoh:**
```apache
# Sebelum
RewriteBase /eraportmhs/
RewriteCond %{REQUEST_URI} !^/eraportmhs/public/
RewriteRule ^(.*)$ eraportmhs/public/$1 [L]

# Sesudah (jika folder berubah menjadi "raport")
RewriteBase /raport/
RewriteCond %{REQUEST_URI} !^/raport/public/
RewriteRule ^(.*)$ raport/public/$1 [L]
```

**Catatan:**
- Hanya perlu diubah jika aplikasi di subfolder DAN nama folder berubah
- Jika aplikasi di root domain, **TIDAK PERLU DIUBAH**
- Jika nama folder tidak berubah, **TIDAK PERLU DIUBAH**

---

## ✅ LANGKAH SETELAH PERUBAHAN

Setelah mengubah bagian di atas, **WAJIB** menjalankan:

### 1. Clear Cache
```bash
php artisan config:clear
php artisan cache:clear
php artisan route:clear
php artisan view:clear
```

### 2. Rebuild Cache (Production)
```bash
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

**Atau gunakan script otomatis:**
```bash
php update_ip.php
```

---

## 📋 RINGKASAN

| No | File | Baris | Wajib/Opsional | Kapan Diubah |
|---|---|---|---|---|
| 1 | `.env` | `APP_URL=` | ⭐ **WAJIB** | Setiap IP/URL berubah |
| 2 | `.env` | `DB_HOST=` | Opsional | Hanya jika database menggunakan IP |
| 3 | `.htaccess` | Nama folder | Opsional | Hanya jika nama folder berubah |

---

## 🚀 CARA CEPAT

Gunakan script otomatis untuk update semua bagian sekaligus:

```bash
php update_ip.php
```

Script ini akan:
- ✅ Update `APP_URL` di file `.env`
- ✅ Update `DB_HOST` di file `.env` (opsional)
- ✅ Clear cache otomatis
- ✅ Rebuild cache untuk production

---

## 📖 DOKUMENTASI LENGKAP

Untuk panduan lengkap, lihat:
- `IP_CHANGE_GUIDE.md` - Panduan lengkap dengan troubleshooting
- `CHECKLIST_IP_CHANGE.md` - Checklist step-by-step
- `README_IP_CHANGE.md` - Quick reference guide

---

**PENTING:** 
- Simpan file ini untuk referensi cepat
- Selalu backup file `.env` sebelum perubahan
- Test aplikasi setelah update

---

**Versi:** 1.0

