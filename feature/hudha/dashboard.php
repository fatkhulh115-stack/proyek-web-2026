<?php
require_once 'config/database.php';
include 'includes/header.php';

// Ambil data dari database
try {
    $stmt = $db->query("SELECT * FROM gedung");
    $listData = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
    echo "Error: Gagal mengambil data gedung." . $e->getMessage();
    }
?>

<!--kontent-->

<div class="flex justify-between item-center nb-6">
    <div>
        <h1 class="text-2xl font-bold">Data Gedung dan Program Studi</h1>
        <p class="text-gray-600">Kelola Data Gedung dan Program Studi</p>
    </div>
    <a href='a' class="bg-blue-600 text-white px-3 py-2 rounded hover:bg-blue-700 transition
    flex item-center gap-2">Tambah Data</a>
</div>


<div class="bg-white p-4 rounded shadow overflow-hidden">
    <table class="w-full text-left border-collapse">
        <thead class="bg-slate-50 border-b broder-gray-200 text-gray-600 text-sm">
            <tr>
                <th class="p-4">No</th>
                <th class="p-4">id</th>
                <th class="p-4">kode_gedung</th>
                <th class="p-4">nama_gedung</th>
                <th class="p-4">jumlah_lantai</th>
                <th class="p-4">status</th>
                <th class="p-4">created_at</th>
                <th class="p-4">Aksi</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-gray-200 text-sm text-gray-700">
            <?php
            if (!empty($listData)):
                $no = 1;
                foreach ($listData as $row):
            ?>
            <tr class="hover:bg-gray-50 transition">
                <td class="p-4"><?= $no++; ?></td>
                <td class="p-4"><?= $row['id'] ?></td>
                <td class="p-4"><?= $row['kode_gedung'] ?></td>
                <td class="p-4"><?= $row['nama_gedung'] ?></td>
                <td class="p-4"><?= $row['jumlah_lantai'] ?></td>
                <td class="p-4"><?= $row['status'] ?></td>
                <td class="p-4"><?= $row['created_at'] ?></td>
                <td class="p-4">Edit Delete</td>
            </tr>
            <?php endforeach;?>
            <?php else: ?>
            <tr>
                <td colspan="8" class="text-center">Tidak ada data gedung.</td>
            </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<?php
include 'includes/footer.php';
?>
