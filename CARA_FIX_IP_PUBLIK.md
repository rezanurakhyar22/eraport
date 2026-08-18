# 🔧 Cara Fix IP Publik Tidak Bisa Diakses

## ✅ Virtual Host Sudah Ditambahkan

Virtual host untuk E-Rapor sudah ditambahkan ke file:
```
C:\xampp\apache\conf\extra\httpd-vhosts.conf
```

## 🔧 Langkah Selanjutnya

### Langkah 1: Edit IP di Virtual Host (Jika Perlu)

**File:** `C:\xampp\apache\conf\extra\httpd-vhosts.conf`

**Cari bagian:**
```apache
<VirtualHost *:8080>
    ServerName localhost
    ServerAlias 192.168.8.245    # IP Lokal
    ServerAlias 103.248.199.170  # IP Publik
    ...
</VirtualHost>
```

**Edit jika IP berbeda:**
- Ganti `192.168.8.245` dengan IP lokal komputer Anda
- Ganti `103.248.199.170` dengan IP publik Anda

**Cek IP Lokal:**
```powershell
ipconfig | Select-String -Pattern "IPv4"
```

### Langkah 2: Restart Apache

**PENTING:** Setelah perubahan, restart Apache:
- XAMPP Control Panel → Stop Apache → Start Apache

### Langkah 3: Setup Port Forwarding di Router

**PENTING:** Untuk akses dari internet, perlu setup port forwarding!

#### Langkah-langkah:

1. **Login ke router** (biasanya `192.168.1.1` atau `192.168.0.1`)
2. **Cari menu:**
   - Port Forwarding
   - Virtual Server
   - NAT
   - Firewall → Port Forwarding
3. **Tambahkan rule baru:**
   - **Name:** E-Rapor Apache
   - **External Port:** 8080
   - **Internal IP:** 192.168.8.245 (IP lokal komputer)
   - **Internal Port:** 8080
   - **Protocol:** TCP
4. **Save** dan **Apply**

**Catatan:** Setiap router berbeda, cek manual router Anda.

### Langkah 4: Test Akses

#### A. Test dari Localhost (Harus Berhasil):
```
http://localhost:8080/eraportmhs/
```

#### B. Test dari IP Lokal (Harus Berhasil):
```
http://192.168.8.245:8080/eraportmhs/
```

#### C. Test dari IP Publik (Dari Komputer Lain):
```
http://103.248.199.170:8080/eraportmhs/
```

**PENTING:** 
- Test dari komputer lain atau dari internet
- Bukan dari komputer server sendiri!

## 🆘 Jika Masih Tidak Bisa Diakses

### Cek 1: Firewall

Pastikan firewall mengizinkan port 8080:

```powershell
# Run as Administrator
New-NetFirewallRule -DisplayName "Apache HTTP Server 8080" -Direction Inbound -Protocol TCP -LocalPort 8080 -Action Allow
```

### Cek 2: Apache Listen

Pastikan di `httpd.conf`:
```apache
Listen 0.0.0.0:8080
```

### Cek 3: Virtual Host

Pastikan virtual host sudah aktif (tidak di-comment):
```apache
<VirtualHost *:8080>
    ...
</VirtualHost>
```

### Cek 4: Error Log

```powershell
Get-Content "C:\xampp\apache\logs\error.log" -Tail 50
Get-Content "C:\xampp\apache\logs\eraport_error.log" -Tail 50
```

### Cek 5: Port Forwarding

Pastikan port forwarding sudah di-setup di router:
- External Port: 8080 → Internal IP: 192.168.8.245:8080

## 📋 Checklist

- [ ] Virtual host sudah ditambahkan
- [ ] IP lokal dan IP publik sudah benar di virtual host
- [ ] Apache sudah di-restart
- [ ] Firewall mengizinkan port 8080
- [ ] Port forwarding sudah di-setup di router
- [ ] Test dari localhost berhasil
- [ ] Test dari IP lokal berhasil
- [ ] Test dari IP publik berhasil (dari komputer lain)

## 💡 Tips

1. **Test dari komputer lain** untuk memastikan IP publik benar-benar bisa diakses
2. **Cek router firewall** jika masih tidak bisa
3. **Cek ISP** apakah memblokir port 8080
4. **Gunakan port 80** jika memungkinkan (tidak perlu mengetik port)

## 📚 Dokumentasi Router

Untuk setup port forwarding:
- **MikroTik:** Lihat `PANDUAN_PORT_FORWARDING_MIKROTIK.md`
- **Router Lain:** Lihat `PANDUAN_PORT_FORWARDING.md`

---

**Dibuat:** $(date)  
**Versi:** 1.0  
**Aplikasi:** E-Rapor SMK Multistudi High School Batam










