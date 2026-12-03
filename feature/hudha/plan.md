# Master Data: Program Studi & Gedung

Skrip database untuk modul **Master Data: Program Studi & Gedung** pada sistem informasi web kampus berbasis **PHP Native (PDO)** dan **MySQL (InnoDB, utf8mb4)**.

## Isi Proyek

| File | Keterangan |
|---|---|
| `master_prodi_gedung.sql` | Skrip pembuatan tabel dan data dummy |
| `README.md` | Dokumentasi ini |

## Struktur Tabel

### `gedung`

| Kolom | Tipe | Keterangan |
|---|---|---|
| `id` | INT UNSIGNED, PK, AUTO_INCREMENT | ID unik gedung |
| `kode_gedung` | VARCHAR(10), UNIQUE | Kode gedung, misalnya `GD-A` |
| `nama_gedung` | VARCHAR(100) | Nama lengkap gedung |
| `jumlah_lantai` | TINYINT UNSIGNED | Jumlah lantai (default 1) |
| `status` | ENUM('aktif','nonaktif') | Status data (default `aktif`) |
| `created_at` | TIMESTAMP | Waktu data dibuat (otomatis) |

### `program_studi`

| Kolom | Tipe | Keterangan |
|---|---|---|
| `id` | INT UNSIGNED, PK, AUTO_INCREMENT | ID unik program studi |
| `kode_prodi` | VARCHAR(10), UNIQUE | Kode prodi, misalnya `TI` |
| `nama_prodi` | VARCHAR(100) | Nama lengkap program studi |
| `jenjang` | ENUM('D3','D4','S1','S2','S3') | Jenjang pendidikan (default `S1`) |
| `fakultas_id` | INT UNSIGNED, NULL | Referensi ID fakultas dari modul lain (tanpa foreign key) |
| `gedung_id` | INT UNSIGNED, NULL, INDEX | Referensi ke `gedung.id` (tanpa foreign key) |
| `status` | ENUM('aktif','nonaktif') | Status data (default `aktif`) |
| `created_at` | TIMESTAMP | Waktu data dibuat (otomatis) |

> Relasi `program_studi.gedung_id` → `gedung.id` sengaja dibuat tanpa foreign key agar sederhana. Jika nanti dibutuhkan, foreign key dapat ditambahkan.

## Cara Instalasi

1. Buat database (jika belum ada):

   ```sql
   CREATE DATABASE IF NOT EXISTS sistem_kampus
     CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   ```

2. Import skrip melalui terminal:

   ```bash
   mysql -u root -p sistem_kampus < master_prodi_gedung.sql
   ```

   Atau lewat phpMyAdmin: pilih database `sistem_kampus` → tab **Import** → pilih file `master_prodi_gedung.sql` → **Go**.

3. Skrip aman dijalankan berulang kali karena memakai `CREATE TABLE IF NOT EXISTS` dan `INSERT IGNORE`.

## Contoh Koneksi PDO

```php
<?php
$host = '127.0.0.1';
$db   = 'sistem_kampus';
$user = 'root';
$pass = '';

$dsn = "mysql:host=$host;dbname=$db;charset=utf8mb4";

try {
    $pdo = new PDO($dsn, $user, $pass, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ]);
} catch (PDOException $e) {
    die('Koneksi gagal: ' . $e->getMessage());
}
```

## Contoh Menampilkan Data (Read)

```php
<?php
require 'koneksi.php';

$sql = "SELECT p.id, p.kode_prodi, p.nama_prodi, p.jenjang,
               g.nama_gedung, p.status
        FROM program_studi p
        LEFT JOIN gedung g ON g.id = p.gedung_id
        ORDER BY p.nama_prodi ASC";

$data = $pdo->query($sql)->fetchAll();
?>

<table border="1" cellpadding="6">
  <tr>
    <th>No</th><th>Kode</th><th>Program Studi</th>
    <th>Jenjang</th><th>Gedung</th><th>Status</th>
  </tr>
  <?php foreach ($data as $i => $row): ?>
  <tr>
    <td><?= $i + 1 ?></td>
    <td><?= htmlspecialchars($row['kode_prodi']) ?></td>
    <td><?= htmlspecialchars($row['nama_prodi']) ?></td>
    <td><?= htmlspecialchars($row['jenjang']) ?></td>
    <td><?= htmlspecialchars($row['nama_gedung'] ?? '-') ?></td>
    <td><?= htmlspecialchars($row['status']) ?></td>
  </tr>
  <?php endforeach; ?>
</table>
```

## Data Dummy

- **Gedung**: 5 baris (GD-A sampai GD-E, satu di antaranya nonaktif).
- **Program Studi**: 7 baris (TI, SI, MJ, AK, PGSD, KEP, MM, satu di antaranya nonaktif).

## Catatan Pengembangan

- Gunakan *prepared statement* PDO untuk operasi Create, Update, dan Delete.
- Gunakan kolom `status` (`nonaktif`) sebagai *soft delete* agar data historis tidak hilang.
- Selalu escape output dengan `htmlspecialchars()` untuk mencegah XSS.
- Nilai `fakultas_id` pada data dummy hanyalah contoh angka; sesuaikan dengan ID dari modul Fakultas.