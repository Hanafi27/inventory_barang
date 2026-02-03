# Sistem Manajemen Inventaris

Sistem manajemen inventaris berbasis web dengan fitur role-based access control (RBAC) untuk mengelola stok barang di multiple gudang.

## Fitur Utama

- 🔐 Autentikasi user dengan role (Admin, Manajer, Staff Gudang)
- 📦 Manajemen data barang (CRUD)
- 🏷️ Manajemen kategori barang
- 🏪 Manajemen multi-gudang
- 📊 Laporan & analitik
- 📝 Riwayat aktivitas
- 👥 Manajemen pengguna
- ⚠️ Peringatan stok minimum
- 🔄 Transfer antar gudang
- 📱 Responsive design

## Teknologi yang Digunakan

- PHP Native
- MySQL
- Bootstrap 5
- JavaScript
- Chart.js

## Persyaratan Sistem

- PHP 7.4 atau lebih tinggi
- MySQL 5.7 atau lebih tinggi
- Web server (Apache/Nginx)
- Web browser modern

## Instalasi

1. Clone repository ini ke direktori web server Anda:
```bash
git clone https://github.com/username/inventory-system.git
```

2. Buat database MySQL baru dan import file `database.sql`:
```bash
mysql -u root -p < database.sql
```

3. Konfigurasi database di `config/database.php`:
```php
$host = 'localhost';
$dbname = 'inventory_db';
$username = 'your_username';
$password = 'your_password';
```

4. Pastikan web server memiliki akses write ke direktori:
- `assets/uploads/`
- `logs/`

5. Akses aplikasi melalui browser:
```
http://localhost/stok_barang
```

## Default Login

- Username: admin
- Password: password

## Struktur Direktori

```
├── assets/
│   ├── css/
│   ├── js/
│   └── uploads/
├── auth/
│   ├── login.php
│   ├── register.php
│   └── logout.php
├── config/
│   ├── config.php
│   └── database.php
├── includes/
│   ├── header.php
│   └── footer.php
├── items/
├── categories/
├── warehouses/
├── transactions/
├── reports/
├── users/
└── database.sql
```

## Penggunaan

1. Login dengan akun yang sesuai
2. Akses fitur sesuai role:
   - Admin: Akses penuh ke semua fitur
   - Manajer: Akses ke laporan dan persetujuan transaksi
   - Staff Gudang: Akses ke input barang masuk/keluar

## Kontribusi

1. Fork repository
2. Buat branch baru (`git checkout -b fitur-baru`)
3. Commit perubahan (`git commit -m 'Menambahkan fitur baru'`)
4. Push ke branch (`git push origin fitur-baru`)
5. Buat Pull Request

## Lisensi

Proyek ini dilisensikan di bawah [MIT License](LICENSE). 