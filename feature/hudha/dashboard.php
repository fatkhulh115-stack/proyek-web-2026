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
    <table class="bg-slate-600 text-sm">
        <thead class="bg-slate-50 border-b broder-gray-200 text-gray-600 text-sm">
            <tr>
                <th class="p-4">No</th>
                <th class="p-4">id</th>
                <th class="p-4">kode_gedung</th>
                <th class="p-4">nama_gedung</th>
                <th class="p-4">jumlah_lantai</th>
                <th class="p-4">status</th>
                <th class="p-4">created_at</th>
            </tr>
        </thead>
        <tbody class="text-sm text-gray-700">
            <tr>
                <td></td>
                <td></td>
                <td></td>
                <td></td>
                <td></td>
                <td></td>
                <td></td>
            </tr>
        </tbody>
    </table>
</div>

<?php
include 'includes/footer.php';
?>
