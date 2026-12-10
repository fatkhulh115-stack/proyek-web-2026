<?php
// Konfigurasi koneksi database
require_once 'config/database.php';

$error = null;
$successMessages = [
    'added' => 'Data berhasil ditambahkan.',
    'updated' => 'Data berhasil diperbarui.',
    'deleted' => 'Data berhasil dihapus.',
];
$success = $successMessages[$_GET['success'] ?? ''] ?? null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action        = $_POST['action'] ?? 'save';
    $id            = $_POST['id'] ?? '';

    try {
        if ($action === 'delete') {
            if (!ctype_digit((string) $id) || (int) $id < 1) {
                throw new InvalidArgumentException('ID gedung tidak valid.');
            }

            $stmt = $db->prepare('DELETE FROM gedung WHERE id = :id');
            $stmt->execute([':id' => $id]);
            if ($stmt->rowCount() === 0) {
                throw new RuntimeException('Data gedung tidak ditemukan atau sudah dihapus.');
            }
            $successKey = 'deleted';
        } else {
            $kode_gedung   = trim($_POST['kode_gedung'] ?? '');
            $nama_gedung   = trim($_POST['nama_gedung'] ?? '');
            $jumlah_lantai = (int) ($_POST['jumlah_lantai'] ?? 1);
            $status        = trim($_POST['status'] ?? 'aktif');

            if ($kode_gedung === '' || $nama_gedung === '') {
                throw new InvalidArgumentException('Kode dan nama gedung wajib diisi.');
            }

            if ($id !== '') {
                $stmt = $db->prepare("
                    UPDATE gedung
                    SET kode_gedung = :kode_gedung,
                        nama_gedung = :nama_gedung,
                        jumlah_lantai = :jumlah_lantai,
                        status = :status
                    WHERE id = :id
                ");
                $stmt->execute([
                    ':kode_gedung'   => $kode_gedung,
                    ':nama_gedung'   => $nama_gedung,
                    ':jumlah_lantai' => $jumlah_lantai,
                    ':status'        => $status,
                    ':id'            => $id,
                ]);
                $successKey = 'updated';
            } else {
                $stmt = $db->prepare("
                    INSERT INTO gedung (kode_gedung, nama_gedung, jumlah_lantai, status)
                    VALUES (:kode_gedung, :nama_gedung, :jumlah_lantai, :status)
                ");
                $stmt->execute([
                    ':kode_gedung'   => $kode_gedung,
                    ':nama_gedung'   => $nama_gedung,
                    ':jumlah_lantai' => $jumlah_lantai,
                    ':status'        => $status,
                ]);
                $successKey = 'added';
            }
        }

        header('Location: ' . basename($_SERVER['PHP_SELF']) . '?success=' . $successKey);
        exit;
    } catch (InvalidArgumentException | RuntimeException $e) {
        $error = $e->getMessage();
    } catch (PDOException $e) {
        $error = 'Gagal memproses data gedung: ' . $e->getMessage();
    }
}

$listData = [];
try {
    $stmt = $db->query('SELECT * FROM gedung ORDER BY id DESC');
    $listData = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $error = 'Gagal mengambil data gedung: ' . $e->getMessage();
}

include 'includes/header.php';
?>

<!--kontent-->

<div class="flex justify-between item-center nb-6">
    <div>
        <h1 class="text-2xl font-bold">Data Gedung</h1>
        <p class="text-gray-600">Kelola Data Gedung</p>
    </div>
    <button type="button" onclick="bukaModalTambah()"
            class="bg-blue-600 text-white px-4 py-4 rounded hover:bg-blue-700 transition">
            Tambah Data
    </button>
</div>

<?php if ($success !== null): ?>
    <div id="successNotification" class="mb-4 rounded bg-green-100 px-4 py-3 text-green-800" role="status">
        <?= htmlspecialchars($success, ENT_QUOTES, 'UTF-8') ?>
    </div>
<?php endif; ?>

<?php if ($error !== null): ?>
    <div class="mb-4 rounded bg-red-100 px-4 py-3 text-red-800" role="alert">
        <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
    </div>
<?php endif; ?>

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
                <td class="p-4"><?= htmlspecialchars((string) $row['id'], ENT_QUOTES, 'UTF-8') ?></td>
                <td class="p-4"><?= htmlspecialchars($row['kode_gedung'], ENT_QUOTES, 'UTF-8') ?></td>
                <td class="p-4"><?= htmlspecialchars($row['nama_gedung'], ENT_QUOTES, 'UTF-8') ?></td>
                <td class="p-4"><?= htmlspecialchars((string) $row['jumlah_lantai'], ENT_QUOTES, 'UTF-8') ?></td>
                <td class="p-4"><?= htmlspecialchars($row['status'], ENT_QUOTES, 'UTF-8') ?></td>
                <td class="p-4"><?= htmlspecialchars((string) $row['created_at'], ENT_QUOTES, 'UTF-8') ?></td>
                <td class="p-4">
                    <button type="button"
                        onclick='bukaModalEdit(<?= json_encode($row, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>)'
                        class="text-blue-600 hover:underline font-medium">
                        Edit
                    </button>
                    <form method="POST" action="" class="inline"
                        onsubmit="return confirm('Yakin ingin menghapus data gedung ini?')">
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="id"
                            value="<?= htmlspecialchars((string) $row['id'], ENT_QUOTES, 'UTF-8') ?>">
                        <button type="submit" class="text-red-600 hover:underline font-medium ml-2">
                            Delete
                        </button>
                    </form>
                </td>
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

<!-- MODAL TAMBAH / EDIT DATA -->
<div id="modalForm" class="fixed inset-0 bg-black/50 hidden items-center justify-center z-50">
    <div class="bg-white rounded-lg shadow-lg w-full max-w-md p-6">
        <div class="flex justify-between items-center border-b pb-3 mb-4">
            <h2 id="modalJudul" class="text-lg font-bold text-gray-800">Tambah Data Gedung</h2>
            <button type="button" onclick="tutupModal()" class="text-gray-400 hover:text-gray-700 text-xl">&times;</button>
        </div>

        <form method="POST" action="" class="space-y-4">
            <!-- Kosong = Tambah, Berisi ID = Edit -->
            <input type="hidden" name="id" id="inputId">

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Kode Gedung</label>
                <input type="text" name="kode_gedung" id="inputKodeGedung" maxlength="10" required
                    placeholder="Contoh: GD-A"
                    class="w-full border rounded px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Nama Gedung</label>
                <input type="text" name="nama_gedung" id="inputNamaGedung" maxlength="100" required
                    placeholder="Contoh: Gedung Rektorat"
                    class="w-full border rounded px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Jumlah Lantai</label>
                <input type="number" name="jumlah_lantai" id="inputJumlahLantai" min="1" max="255" value="1" required
                    class="w-full border rounded px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Status</label>
                <select name="status" id="inputStatus" required
                    class="w-full border rounded px-3 py-2 text-sm bg-white focus:outline-none focus:ring-2 focus:ring-blue-500">
                    <option value="aktif">Aktif</option>
                    <option value="nonaktif">Nonaktif</option>
                </select>
            </div>

            <div class="flex justify-end gap-2 pt-3 border-t">
                <button type="button" onclick="tutupModal()"
                    class="px-4 py-2 text-sm rounded border text-gray-600 hover:bg-gray-100">
                    Batal
                </button>
                <button type="submit"
                    class="px-4 py-2 text-sm rounded bg-blue-600 text-white hover:bg-blue-700">
                    Simpan
                </button>
            </div>
        </form>
    </div>
</div>

<script>
const successNotification = document.getElementById('successNotification');
if (successNotification) {
    setTimeout(() => successNotification.remove(), 2000);
}

const modal = document.getElementById('modalForm');
const modalJudul = document.getElementById('modalJudul');
const inputId = document.getElementById('inputId');
const inputKodeGedung = document.getElementById('inputKodeGedung');
const inputNamaGedung = document.getElementById('inputNamaGedung');
const inputJumlahLantai = document.getElementById('inputJumlahLantai');
const inputStatus = document.getElementById('inputStatus');

function bukaModalTambah() {
    modalJudul.textContent = 'Tambah Data Gedung';
    inputId.value = '';
    inputKodeGedung.value = '';
    inputNamaGedung.value = '';
    inputJumlahLantai.value = '1';
    inputStatus.value = 'aktif';

    modal.classList.remove('hidden');
    modal.classList.add('flex');
}

function bukaModalEdit(data) {
    modalJudul.textContent = 'Edit Data Gedung';
    inputId.value = data.id;
    inputKodeGedung.value = data.kode_gedung;
    inputNamaGedung.value = data.nama_gedung;
    inputJumlahLantai.value = data.jumlah_lantai ?? 1;
    inputStatus.value = data.status ?? 'aktif';

    modal.classList.remove('hidden');
    modal.classList.add('flex');
}

function tutupModal() {
    modal.classList.add('hidden');
    modal.classList.remove('flex');
}
</script>

<?php
include 'includes/footer.php';
?>
