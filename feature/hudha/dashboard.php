<?php
// Autentikasi & RBAC simulasi lokal
require_once 'auth.php';
// Konfigurasi koneksi database
require_once 'config/database.php';

/**
 * Mengambil seluruh data gedung terbaru dari database.
 */
function fetchAllGedung(PDO $db): array
{
    $stmt = $db->query('SELECT id, kode_gedung, nama_gedung, jumlah_lantai, status, created_at FROM gedung ORDER BY id DESC');
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * Mengirim respons JSON terstandar untuk request AJAX.
 */
function sendJsonResponse(int $statusCode, array $payload): void
{
    http_response_code($statusCode);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE);
    exit;
}

$user = user_login();
// Matriks RBAC Kategori Data Master (Manajemen Gedung):
// Guest = Read, Mahasiswa = Read, Dosen = Read, Admin = Full CRUD
$boleh_kelola = punya_role(['admin']);

$error = null;
$successMessages = [
    'added'   => 'Data gedung berhasil ditambahkan.',
    'updated' => 'Data gedung berhasil diperbarui.',
    'deleted' => 'Data gedung berhasil dihapus.',
];

// Ambil notifikasi flash dari session autentikasi agar tampil di area notifikasi atas tabel
$sessionAuthError = $_SESSION['auth_error'] ?? null;
unset($_SESSION['auth_error']);
if ($sessionAuthError !== null) {
    $error = $sessionAuthError;
}

$sessionSuccess = $_SESSION['success'] ?? null;
unset($_SESSION['success']);
$success = $sessionSuccess ?? ($successMessages[$_GET['success'] ?? ''] ?? null);

$contentType = strtolower($_SERVER['CONTENT_TYPE'] ?? '');
$isJsonBody = strpos($contentType, 'application/json') !== false;
$postData = $_POST;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $isJsonBody) {
    $rawBody = file_get_contents('php://input');
    $decodedBody = json_decode($rawBody ?: '{}', true);
    if (is_array($decodedBody)) {
        $postData = $decodedBody;
    }
}

$isAjaxRequest = strtolower($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'xmlhttprequest'
    || strpos(strtolower($_SERVER['HTTP_ACCEPT'] ?? ''), 'application/json') !== false
    || $isJsonBody
    || ((string) ($postData['_ajax'] ?? '') === '1');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !isset($postData['auth_aksi'])) {
    // Proteksi RBAC di sisi server
    if (!$user) {
        $error = 'Silakan login terlebih dahulu.';
        if ($isAjaxRequest) {
            sendJsonResponse(401, [
                'success' => false,
                'message' => $error,
            ]);
        }
    } elseif (!$boleh_kelola) {
        $error = "Akses ditolak: role '" . $user['role'] . "' tidak berhak mengubah data gedung.";
        if ($isAjaxRequest) {
            sendJsonResponse(403, [
                'success' => false,
                'message' => $error,
            ]);
        }
    } else {
        $action = trim((string) ($postData['action'] ?? 'save'));
        $id     = trim((string) ($postData['id'] ?? ''));
        $statusCode = 200;

        try {
            if ($action === 'delete') {
                if (!ctype_digit($id) || (int) $id < 1) {
                    throw new InvalidArgumentException('ID gedung tidak valid.');
                }

                $stmt = $db->prepare('DELETE FROM gedung WHERE id = :id');
                $stmt->execute([':id' => (int) $id]);

                if ($stmt->rowCount() === 0) {
                    throw new RuntimeException('Data gedung tidak ditemukan atau sudah dihapus.');
                }

                $successKey = 'deleted';
            } elseif ($action === 'save') {
                $kode_gedung = trim((string) ($postData['kode_gedung'] ?? ''));
                $nama_gedung = trim((string) ($postData['nama_gedung'] ?? ''));
                $rawLantai   = $postData['jumlah_lantai'] ?? 1;
                $status      = trim((string) ($postData['status'] ?? 'aktif'));

                if ($kode_gedung === '' || $nama_gedung === '') {
                    throw new InvalidArgumentException('Kode gedung dan nama gedung wajib diisi.');
                }

                if (mb_strlen($kode_gedung) > 10) {
                    throw new InvalidArgumentException('Kode gedung maksimal 10 karakter.');
                }

                if (mb_strlen($nama_gedung) > 100) {
                    throw new InvalidArgumentException('Nama gedung maksimal 100 karakter.');
                }

                $jumlah_lantai = filter_var(
                    $rawLantai,
                    FILTER_VALIDATE_INT,
                    ['options' => ['min_range' => 1, 'max_range' => 255]]
                );
                if ($jumlah_lantai === false) {
                    throw new InvalidArgumentException('Jumlah lantai harus berupa angka antara 1 hingga 255.');
                }

                if (!in_array($status, ['aktif', 'nonaktif'], true)) {
                    throw new InvalidArgumentException('Status gedung tidak valid.');
                }

                if ($id !== '') {
                    if (!ctype_digit($id) || (int) $id < 1) {
                        throw new InvalidArgumentException('ID gedung tidak valid.');
                    }

                    $numericId = (int) $id;

                    $cekAda = $db->prepare('SELECT id FROM gedung WHERE id = :id LIMIT 1');
                    $cekAda->execute([':id' => $numericId]);
                    if (!$cekAda->fetch()) {
                        throw new RuntimeException('Data gedung yang akan diperbarui tidak ditemukan.');
                    }

                    $cekDuplikat = $db->prepare('SELECT id FROM gedung WHERE kode_gedung = :kode_gedung AND id != :id LIMIT 1');
                    $cekDuplikat->execute([
                        ':kode_gedung' => $kode_gedung,
                        ':id'          => $numericId,
                    ]);
                    if ($cekDuplikat->fetch()) {
                        throw new InvalidArgumentException("Kode gedung \"$kode_gedung\" sudah digunakan oleh gedung lain.");
                    }

                    $stmt = $db->prepare('
                        UPDATE gedung
                        SET kode_gedung = :kode_gedung,
                            nama_gedung = :nama_gedung,
                            jumlah_lantai = :jumlah_lantai,
                            status = :status
                        WHERE id = :id
                    ');
                    $stmt->execute([
                        ':kode_gedung'   => $kode_gedung,
                        ':nama_gedung'   => $nama_gedung,
                        ':jumlah_lantai' => $jumlah_lantai,
                        ':status'        => $status,
                        ':id'            => $numericId,
                    ]);
                    $successKey = 'updated';
                } else {
                    $cekDuplikat = $db->prepare('SELECT id FROM gedung WHERE kode_gedung = :kode_gedung LIMIT 1');
                    $cekDuplikat->execute([':kode_gedung' => $kode_gedung]);
                    if ($cekDuplikat->fetch()) {
                        throw new InvalidArgumentException("Kode gedung \"$kode_gedung\" sudah terdaftar.");
                    }

                    $stmt = $db->prepare('
                        INSERT INTO gedung (kode_gedung, nama_gedung, jumlah_lantai, status)
                        VALUES (:kode_gedung, :nama_gedung, :jumlah_lantai, :status)
                    ');
                    $stmt->execute([
                        ':kode_gedung'   => $kode_gedung,
                        ':nama_gedung'   => $nama_gedung,
                        ':jumlah_lantai' => $jumlah_lantai,
                        ':status'        => $status,
                    ]);
                    $successKey = 'added';
                }
            } else {
                throw new InvalidArgumentException('Aksi permintaan tidak valid.');
            }

            if ($isAjaxRequest) {
                sendJsonResponse(200, [
                    'success'    => true,
                    'successKey' => $successKey,
                    'message'    => $successMessages[$successKey],
                    'data'       => fetchAllGedung($db),
                ]);
            }

            header('Location: ' . basename($_SERVER['PHP_SELF']) . '?success=' . $successKey);
            exit;
        } catch (InvalidArgumentException | RuntimeException $e) {
            $error = $e->getMessage();
            $statusCode = 422;
        } catch (PDOException $e) {
            $mysqlErrorCode = (int) ($e->errorInfo[1] ?? 0);
            if ($mysqlErrorCode === 1062) {
                $error = 'Kode gedung sudah digunakan. Silakan gunakan kode lain.';
                $statusCode = 422;
            } elseif ($mysqlErrorCode === 1451) {
                $error = 'Data gedung tidak dapat dihapus karena masih digunakan oleh data lain.';
                $statusCode = 409;
            } else {
                $error = 'Gagal memproses data gedung: ' . $e->getMessage();
                $statusCode = 500;
            }
        }

        if ($isAjaxRequest) {
            sendJsonResponse($statusCode, [
                'success' => false,
                'message' => $error,
            ]);
        }
    }
}

$listData = [];
try {
    $listData = fetchAllGedung($db);
} catch (PDOException $e) {
    $error = 'Gagal mengambil data gedung: ' . $e->getMessage();
}

include 'includes/header.php';
?>

<!-- Konten Utama -->
<div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
    <div>
        <h1 class="text-2xl font-bold text-slate-800">Data Gedung</h1>
        <p class="text-sm text-gray-600 mt-1">
            Kelola data gedung, jumlah lantai, dan status operasional kampus.
            <?php if (!$boleh_kelola): ?>
                <span class="inline-block ml-1 text-xs font-medium text-amber-700 bg-amber-50 border border-amber-200 px-2 py-0.5 rounded">
                    Mode hanya lihat<?= $user ? ' (role: ' . htmlspecialchars($user['role'], ENT_QUOTES, 'UTF-8') . ')' : ' — login sebagai Admin untuk mengelola data' ?>
                </span>
            <?php endif; ?>
        </p>
    </div>
    <?php if ($boleh_kelola): ?>
        <button type="button" onclick="bukaModalTambah()"
            class="inline-flex items-center justify-center gap-2 bg-blue-600 text-white px-4 py-2.5 rounded-lg text-sm font-medium shadow-sm hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-1 transition">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
            </svg>
            <span>Tambah Data</span>
        </button>
    <?php endif; ?>
</div>

<!-- Area Notifikasi Sukses / Gagal di Atas Tabel Data -->
<div id="notificationArea" aria-live="polite" class="mb-4">
<?php if ($success !== null): ?>
    <div id="initialNotification" data-type="success"
        class="flex items-center justify-between gap-3 rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800 shadow-sm"
        role="status">
        <div class="flex items-center gap-2.5">
            <svg class="w-5 h-5 text-green-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
            </svg>
            <span><?= htmlspecialchars($success, ENT_QUOTES, 'UTF-8') ?></span>
        </div>
        <button type="button" onclick="this.parentElement.remove()" class="text-green-600 hover:text-green-800 font-bold text-lg leading-none" aria-label="Tutup notifikasi">&times;</button>
    </div>
<?php elseif ($error !== null): ?>
    <div id="initialNotification" data-type="error"
        class="flex items-center justify-between gap-3 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800 shadow-sm"
        role="alert">
        <div class="flex items-center gap-2.5">
            <svg class="w-5 h-5 text-red-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
            </svg>
            <span><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></span>
        </div>
        <button type="button" onclick="this.parentElement.remove()" class="text-red-600 hover:text-red-800 font-bold text-lg leading-none" aria-label="Tutup notifikasi">&times;</button>
    </div>
<?php endif; ?>
</div>

<!-- Kartu Tabel Data -->
<div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
    <!-- Bar Filter & Pencarian -->
    <div class="p-4 border-b border-gray-200 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 bg-slate-50/60">
        <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2.5">
            <div class="relative">
                <input type="text" id="searchInput" placeholder="Cari kode atau nama gedung..."
                    class="w-full sm:w-64 pl-9 pr-3 py-2 text-sm border border-gray-300 rounded-lg bg-white focus:outline-none focus:ring-2 focus:ring-blue-500">
                <svg class="w-4 h-4 text-gray-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-4.35-4.35m0 0A7.5 7.5 0 104.5 4.5a7.5 7.5 0 0012.15 12.15z" />
                </svg>
            </div>
            <select id="statusFilter"
                class="px-3 py-2 text-sm border border-gray-300 rounded-lg bg-white focus:outline-none focus:ring-2 focus:ring-blue-500">
                <option value="all">Semua Status</option>
                <option value="aktif">Aktif</option>
                <option value="nonaktif">Nonaktif</option>
            </select>
        </div>
        <div id="totalDataLabel" class="text-xs font-medium text-gray-500">
            Menampilkan <?= count($listData) ?> dari <?= count($listData) ?> data
        </div>
    </div>

    <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse">
            <thead class="bg-slate-50 border-b border-gray-200 text-gray-600 text-xs uppercase tracking-wider">
                <tr>
                    <th class="px-4 py-3.5 font-semibold">No</th>
                    <th class="px-4 py-3.5 font-semibold">ID</th>
                    <th class="px-4 py-3.5 font-semibold">Kode Gedung</th>
                    <th class="px-4 py-3.5 font-semibold">Nama Gedung</th>
                    <th class="px-4 py-3.5 font-semibold">Jumlah Lantai</th>
                    <th class="px-4 py-3.5 font-semibold">Status</th>
                    <th class="px-4 py-3.5 font-semibold">Dibuat Pada</th>
                    <th class="px-4 py-3.5 font-semibold text-right">Aksi</th>
                </tr>
            </thead>
            <tbody id="gedungTableBody" class="divide-y divide-gray-200 text-sm text-gray-700">
                <?php if (!empty($listData)): ?>
                    <?php $no = 1; foreach ($listData as $row): ?>
                    <tr class="hover:bg-slate-50/80 transition">
                        <td class="px-4 py-3.5 text-gray-500"><?= $no++; ?></td>
                        <td class="px-4 py-3.5 text-gray-500">#<?= htmlspecialchars((string) $row['id'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td class="px-4 py-3.5">
                            <span class="inline-block bg-slate-100 text-slate-800 font-mono text-xs font-semibold px-2.5 py-1 rounded">
                                <?= htmlspecialchars($row['kode_gedung'], ENT_QUOTES, 'UTF-8') ?>
                            </span>
                        </td>
                        <td class="px-4 py-3.5 font-medium text-gray-900">
                            <?= htmlspecialchars($row['nama_gedung'], ENT_QUOTES, 'UTF-8') ?>
                        </td>
                        <td class="px-4 py-3.5"><?= htmlspecialchars((string) $row['jumlah_lantai'], ENT_QUOTES, 'UTF-8') ?> Lantai</td>
                        <td class="px-4 py-3.5">
                            <?php if ($row['status'] === 'aktif'): ?>
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-green-100 text-green-800">
                                    Aktif
                                </span>
                            <?php else: ?>
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-gray-100 text-gray-700">
                                    Nonaktif
                                </span>
                            <?php endif; ?>
                        </td>
                        <td class="px-4 py-3.5 text-gray-500 whitespace-nowrap">
                            <?= htmlspecialchars((string) $row['created_at'], ENT_QUOTES, 'UTF-8') ?>
                        </td>
                        <td class="px-4 py-3.5 text-right whitespace-nowrap">
                            <?php if ($boleh_kelola): ?>
                                <button type="button"
                                    onclick='bukaModalEdit(<?= json_encode($row, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>)'
                                    class="inline-flex items-center px-2.5 py-1.5 text-xs font-medium text-blue-700 bg-blue-50 rounded-md hover:bg-blue-100 transition">
                                    Edit
                                </button>
                                <button type="button"
                                    onclick='bukaModalHapus(<?= json_encode($row, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>)'
                                    class="inline-flex items-center px-2.5 py-1.5 text-xs font-medium text-red-700 bg-red-50 rounded-md hover:bg-red-100 transition ml-1.5">
                                    Hapus
                                </button>
                            <?php else: ?>
                                <span class="text-xs text-gray-400">Hanya lihat</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="8" class="px-4 py-8 text-center text-gray-500">Tidak ada data gedung.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php if ($boleh_kelola): ?>
<!-- MODAL TAMBAH / EDIT DATA (hanya dirender jika berhak mengelola) -->
<div id="modalForm" class="fixed inset-0 bg-black/50 hidden items-center justify-center z-50 p-4" role="dialog" aria-modal="true" aria-labelledby="modalJudul">
    <div class="bg-white rounded-xl shadow-xl w-full max-w-md p-6">
        <div class="flex justify-between items-center border-b border-gray-200 pb-3 mb-4">
            <h2 id="modalJudul" class="text-lg font-bold text-gray-800">Tambah Data Gedung</h2>
            <button type="button" onclick="tutupModal()" class="text-gray-400 hover:text-gray-700 text-2xl leading-none" aria-label="Tutup modal">&times;</button>
        </div>

        <div id="modalAlert" class="hidden mb-4 rounded-lg border border-red-200 bg-red-50 px-3.5 py-2.5 text-sm text-red-800" role="alert"></div>

        <form id="gedungForm" method="POST" action="" class="space-y-4">
            <input type="hidden" name="action" value="save">
            <!-- Kosong = Tambah, Berisi ID = Edit -->
            <input type="hidden" name="id" id="inputId">

            <div>
                <label for="inputKodeGedung" class="block text-sm font-medium text-gray-700 mb-1">Kode Gedung</label>
                <input type="text" name="kode_gedung" id="inputKodeGedung" maxlength="10" required
                    placeholder="Contoh: GD-A"
                    class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
            </div>

            <div>
                <label for="inputNamaGedung" class="block text-sm font-medium text-gray-700 mb-1">Nama Gedung</label>
                <input type="text" name="nama_gedung" id="inputNamaGedung" maxlength="100" required
                    placeholder="Contoh: Gedung Rektorat"
                    class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
            </div>

            <div>
                <label for="inputJumlahLantai" class="block text-sm font-medium text-gray-700 mb-1">Jumlah Lantai</label>
                <input type="number" name="jumlah_lantai" id="inputJumlahLantai" min="1" max="255" value="1" required
                    class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
            </div>

            <div>
                <label for="inputStatus" class="block text-sm font-medium text-gray-700 mb-1">Status</label>
                <select name="status" id="inputStatus" required
                    class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm bg-white focus:outline-none focus:ring-2 focus:ring-blue-500">
                    <option value="aktif">Aktif</option>
                    <option value="nonaktif">Nonaktif</option>
                </select>
            </div>

            <div class="flex justify-end gap-2 pt-3 border-t border-gray-200">
                <button type="button" onclick="tutupModal()"
                    class="px-4 py-2 text-sm font-medium rounded-lg border border-gray-300 text-gray-700 hover:bg-gray-50 transition">
                    Batal
                </button>
                <button type="submit" id="btnSimpan"
                    class="px-4 py-2 text-sm font-medium rounded-lg bg-blue-600 text-white hover:bg-blue-700 disabled:opacity-60 disabled:cursor-not-allowed transition">
                    Simpan
                </button>
            </div>
        </form>
    </div>
</div>

<!-- MODAL KONFIRMASI HAPUS (hanya dirender jika berhak mengelola) -->
<div id="modalDelete" class="fixed inset-0 bg-black/50 hidden items-center justify-center z-50 p-4" role="dialog" aria-modal="true" aria-labelledby="deleteModalTitle">
    <div class="bg-white rounded-xl shadow-xl w-full max-w-sm p-6">
        <div class="flex items-start gap-3 mb-4">
            <div class="w-10 h-10 rounded-full bg-red-100 text-red-600 flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                </svg>
            </div>
            <div>
                <h2 id="deleteModalTitle" class="text-base font-bold text-gray-800">Hapus Data Gedung</h2>
                <p id="deleteModalMessage" class="text-sm text-gray-600 mt-1">
                    Apakah Anda yakin ingin menghapus data gedung ini?
                </p>
            </div>
        </div>

        <form id="deleteForm" method="POST" action="">
            <input type="hidden" name="action" value="delete">
            <input type="hidden" name="id" id="deleteInputId">

            <div class="flex justify-end gap-2 pt-3 border-t border-gray-200">
                <button type="button" onclick="tutupModalHapus()"
                    class="px-4 py-2 text-sm font-medium rounded-lg border border-gray-300 text-gray-700 hover:bg-gray-50 transition">
                    Batal
                </button>
                <button type="submit" id="btnHapusConfirm"
                    class="px-4 py-2 text-sm font-medium rounded-lg bg-red-600 text-white hover:bg-red-700 disabled:opacity-60 disabled:cursor-not-allowed transition">
                    Ya, Hapus
                </button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<script>
let gedungData = <?= json_encode($listData, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?>;
const bolehKelola = <?= json_encode($boleh_kelola) ?>;
let notificationTimer = null;

const notificationArea = document.getElementById('notificationArea');
const tableBody = document.getElementById('gedungTableBody');
const searchInput = document.getElementById('searchInput');
const statusFilter = document.getElementById('statusFilter');
const totalDataLabel = document.getElementById('totalDataLabel');

const modal = document.getElementById('modalForm');
const modalJudul = document.getElementById('modalJudul');
const modalAlert = document.getElementById('modalAlert');
const gedungForm = document.getElementById('gedungForm');
const inputId = document.getElementById('inputId');
const inputKodeGedung = document.getElementById('inputKodeGedung');
const inputNamaGedung = document.getElementById('inputNamaGedung');
const inputJumlahLantai = document.getElementById('inputJumlahLantai');
const inputStatus = document.getElementById('inputStatus');
const btnSimpan = document.getElementById('btnSimpan');

const modalDelete = document.getElementById('modalDelete');
const deleteForm = document.getElementById('deleteForm');
const deleteInputId = document.getElementById('deleteInputId');
const deleteModalMessage = document.getElementById('deleteModalMessage');
const btnHapusConfirm = document.getElementById('btnHapusConfirm');

// Auto-hide notifikasi sukses awal dari server & bersihkan query param ?success=
const initialNotification = document.getElementById('initialNotification');
if (initialNotification && initialNotification.dataset.type === 'success') {
    notificationTimer = setTimeout(() => initialNotification.remove(), 4500);
    if (window.location.search.includes('success=')) {
        const cleanUrl = new URL(window.location.href);
        cleanUrl.searchParams.delete('success');
        window.history.replaceState({}, '', cleanUrl.toString());
    }
}

function showNotification(type, message) {
    if (notificationTimer) {
        clearTimeout(notificationTimer);
        notificationTimer = null;
    }

    const isSuccess = type === 'success';
    const box = document.createElement('div');
    box.className = isSuccess
        ? 'flex items-center justify-between gap-3 rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800 shadow-sm'
        : 'flex items-center justify-between gap-3 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800 shadow-sm';
    box.setAttribute('role', isSuccess ? 'status' : 'alert');

    const content = document.createElement('div');
    content.className = 'flex items-center gap-2.5';

    const icon = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
    icon.setAttribute('class', `w-5 h-5 shrink-0 ${isSuccess ? 'text-green-600' : 'text-red-600'}`);
    icon.setAttribute('fill', 'none');
    icon.setAttribute('stroke', 'currentColor');
    icon.setAttribute('viewBox', '0 0 24 24');
    icon.setAttribute('aria-hidden', 'true');

    const path = document.createElementNS('http://www.w3.org/2000/svg', 'path');
    path.setAttribute('stroke-linecap', 'round');
    path.setAttribute('stroke-linejoin', 'round');
    path.setAttribute('stroke-width', '2');
    path.setAttribute(
        'd',
        isSuccess
            ? 'M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z'
            : 'M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z'
    );
    icon.appendChild(path);

    const text = document.createElement('span');
    text.textContent = message;

    content.append(icon, text);

    const closeBtn = document.createElement('button');
    closeBtn.type = 'button';
    closeBtn.className = `${isSuccess ? 'text-green-600 hover:text-green-800' : 'text-red-600 hover:text-red-800'} font-bold text-lg leading-none`;
    closeBtn.setAttribute('aria-label', 'Tutup notifikasi');
    closeBtn.textContent = '×';
    closeBtn.addEventListener('click', () => box.remove());

    box.append(content, closeBtn);
    notificationArea.replaceChildren(box);

    if (isSuccess) {
        notificationTimer = setTimeout(() => box.remove(), 4500);
    }
}

function showModalAlert(message) {
    if (!modalAlert) return;
    modalAlert.textContent = message;
    modalAlert.classList.remove('hidden');
}

function hideModalAlert() {
    if (!modalAlert) return;
    modalAlert.textContent = '';
    modalAlert.classList.add('hidden');
}

function renderTable() {
    const keyword = searchInput.value.trim().toLowerCase();
    const statusSelected = statusFilter.value;

    const filtered = gedungData.filter((row) => {
        const matchesKeyword = !keyword
            || String(row.kode_gedung).toLowerCase().includes(keyword)
            || String(row.nama_gedung).toLowerCase().includes(keyword);
        const matchesStatus = statusSelected === 'all' || row.status === statusSelected;
        return matchesKeyword && matchesStatus;
    });

    totalDataLabel.textContent = `Menampilkan ${filtered.length} dari ${gedungData.length} data`;

    if (filtered.length === 0) {
        const emptyRow = document.createElement('tr');
        const emptyCell = document.createElement('td');
        emptyCell.colSpan = 8;
        emptyCell.className = 'px-4 py-8 text-center text-gray-500';
        emptyCell.textContent = gedungData.length === 0
            ? 'Tidak ada data gedung.'
            : 'Tidak ada data gedung yang sesuai dengan pencarian.';
        emptyRow.appendChild(emptyCell);
        tableBody.replaceChildren(emptyRow);
        return;
    }

    const fragment = document.createDocumentFragment();
    filtered.forEach((row, index) => {
        const tr = document.createElement('tr');
        tr.className = 'hover:bg-slate-50/80 transition';

        const tdNo = document.createElement('td');
        tdNo.className = 'px-4 py-3.5 text-gray-500';
        tdNo.textContent = String(index + 1);

        const tdId = document.createElement('td');
        tdId.className = 'px-4 py-3.5 text-gray-500';
        tdId.textContent = `#${row.id}`;

        const tdKode = document.createElement('td');
        tdKode.className = 'px-4 py-3.5';
        const kodeBadge = document.createElement('span');
        kodeBadge.className = 'inline-block bg-slate-100 text-slate-800 font-mono text-xs font-semibold px-2.5 py-1 rounded';
        kodeBadge.textContent = row.kode_gedung;
        tdKode.appendChild(kodeBadge);

        const tdNama = document.createElement('td');
        tdNama.className = 'px-4 py-3.5 font-medium text-gray-900';
        tdNama.textContent = row.nama_gedung;

        const tdLantai = document.createElement('td');
        tdLantai.className = 'px-4 py-3.5';
        tdLantai.textContent = `${row.jumlah_lantai} Lantai`;

        const tdStatus = document.createElement('td');
        tdStatus.className = 'px-4 py-3.5';
        const statusBadge = document.createElement('span');
        const isAktif = row.status === 'aktif';
        statusBadge.className = isAktif
            ? 'inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-green-100 text-green-800'
            : 'inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-gray-100 text-gray-700';
        statusBadge.textContent = isAktif ? 'Aktif' : 'Nonaktif';
        tdStatus.appendChild(statusBadge);

        const tdCreated = document.createElement('td');
        tdCreated.className = 'px-4 py-3.5 text-gray-500 whitespace-nowrap';
        tdCreated.textContent = row.created_at ?? '-';

        const tdAksi = document.createElement('td');
        tdAksi.className = 'px-4 py-3.5 text-right whitespace-nowrap';

        if (bolehKelola) {
            const editBtn = document.createElement('button');
            editBtn.type = 'button';
            editBtn.className = 'inline-flex items-center px-2.5 py-1.5 text-xs font-medium text-blue-700 bg-blue-50 rounded-md hover:bg-blue-100 transition';
            editBtn.textContent = 'Edit';
            editBtn.addEventListener('click', () => bukaModalEdit(row));

            const deleteBtn = document.createElement('button');
            deleteBtn.type = 'button';
            deleteBtn.className = 'inline-flex items-center px-2.5 py-1.5 text-xs font-medium text-red-700 bg-red-50 rounded-md hover:bg-red-100 transition ml-1.5';
            deleteBtn.textContent = 'Hapus';
            deleteBtn.addEventListener('click', () => bukaModalHapus(row));

            tdAksi.append(editBtn, deleteBtn);
        } else {
            const readOnlyLabel = document.createElement('span');
            readOnlyLabel.className = 'text-xs text-gray-400';
            readOnlyLabel.textContent = 'Hanya lihat';
            tdAksi.appendChild(readOnlyLabel);
        }

        tr.append(tdNo, tdId, tdKode, tdNama, tdLantai, tdStatus, tdCreated, tdAksi);
        fragment.appendChild(tr);
    });

    tableBody.replaceChildren(fragment);
}

async function postDataDenganJS(form, submitButton, loadingText, defaultText, options = {}) {
    submitButton.disabled = true;
    submitButton.textContent = loadingText;

    try {
        const formData = new FormData(form);
        formData.set('_ajax', '1');

        const response = await fetch(form.getAttribute('action') || window.location.href, {
            method: 'POST',
            body: formData,
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json',
            },
        });

        const responseType = (response.headers.get('content-type') || '').toLowerCase();
        if (!responseType.includes('application/json')) {
            throw new Error(`Server mengembalikan respons tidak valid (HTTP ${response.status}).`);
        }

        const result = await response.json();
        if (!response.ok || !result.success) {
            throw new Error(result.message || 'Gagal memproses data gedung.');
        }

        if (Array.isArray(result.data)) {
            gedungData = result.data;
            renderTable();
        }

        if (typeof options.onSuccess === 'function') {
            options.onSuccess(result);
        }

        showNotification('success', result.message);
    } catch (error) {
        const errorMessage = error.message || 'Terjadi kesalahan saat mengirim data.';
        if (typeof options.onError === 'function') {
            options.onError(errorMessage);
        }
        showNotification('error', errorMessage);
    } finally {
        submitButton.disabled = false;
        submitButton.textContent = defaultText;
    }
}

searchInput.addEventListener('input', renderTable);
statusFilter.addEventListener('change', renderTable);

if (gedungForm) {
    gedungForm.addEventListener('submit', function (event) {
        event.preventDefault();
        hideModalAlert();

        postDataDenganJS(this, btnSimpan, 'Menyimpan...', 'Simpan', {
            onSuccess: () => tutupModal(),
            onError: (message) => showModalAlert(message),
        });
    });
}

if (deleteForm) {
    deleteForm.addEventListener('submit', function (event) {
        event.preventDefault();

        postDataDenganJS(this, btnHapusConfirm, 'Menghapus...', 'Ya, Hapus', {
            onSuccess: () => tutupModalHapus(),
            onError: () => tutupModalHapus(),
        });
    });
}

function bukaModalTambah() {
    if (!modal) return;
    hideModalAlert();
    modalJudul.textContent = 'Tambah Data Gedung';
    inputId.value = '';
    inputKodeGedung.value = '';
    inputNamaGedung.value = '';
    inputJumlahLantai.value = '1';
    inputStatus.value = 'aktif';

    modal.classList.remove('hidden');
    modal.classList.add('flex');
    inputKodeGedung.focus();
}

function bukaModalEdit(data) {
    if (!modal) return;
    hideModalAlert();
    modalJudul.textContent = 'Edit Data Gedung';
    inputId.value = data.id;
    inputKodeGedung.value = data.kode_gedung;
    inputNamaGedung.value = data.nama_gedung;
    inputJumlahLantai.value = data.jumlah_lantai ?? 1;
    inputStatus.value = data.status ?? 'aktif';

    modal.classList.remove('hidden');
    modal.classList.add('flex');
    inputKodeGedung.focus();
}

function tutupModal() {
    if (!modal) return;
    modal.classList.add('hidden');
    modal.classList.remove('flex');
    hideModalAlert();
}

function bukaModalHapus(data) {
    if (!modalDelete) return;
    deleteInputId.value = data.id;
    deleteModalMessage.textContent = `Apakah Anda yakin ingin menghapus gedung "${data.nama_gedung}" (${data.kode_gedung})?`;

    modalDelete.classList.remove('hidden');
    modalDelete.classList.add('flex');
}

function tutupModalHapus() {
    if (!modalDelete) return;
    modalDelete.classList.add('hidden');
    modalDelete.classList.remove('flex');
    deleteInputId.value = '';
}

if (modal) {
    modal.addEventListener('click', (event) => {
        if (event.target === modal) {
            tutupModal();
        }
    });
}

if (modalDelete) {
    modalDelete.addEventListener('click', (event) => {
        if (event.target === modalDelete) {
            tutupModalHapus();
        }
    });
}

document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape') {
        if (modal && !modal.classList.contains('hidden')) {
            tutupModal();
        }
        if (modalDelete && !modalDelete.classList.contains('hidden')) {
            tutupModalHapus();
        }
    }
});
</script>

<?php
include 'includes/footer.php';
?>
