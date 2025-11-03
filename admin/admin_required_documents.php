<?php
session_start();
require_once '../includes/db_connect.php'; // $conn (mysqli)

// Basit rol kontrolü: sadece admin/dealer/super_admin
if (!isset($_SESSION['user_id']) || !isset($_SESSION['user_role']) || !in_array($_SESSION['user_role'], ['admin','dealer','super_admin'])) {
    header('Location: login.php');
    exit;
}

// Tablo oluştur (idempotent)
$conn->query("CREATE TABLE IF NOT EXISTS required_document_types (
  id INT AUTO_INCREMENT PRIMARY KEY,
  document_type VARCHAR(100) NOT NULL,
  document_name VARCHAR(255) NOT NULL,
  description TEXT,
  delivery_hint VARCHAR(255),
  is_required TINYINT(1) DEFAULT 1,
  is_active TINYINT(1) DEFAULT 1,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
)");

$error = '';
$success = '';

// Create / Update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    if ($action === 'create') {
        $document_type = trim($_POST['document_type'] ?? '');
        $document_name = trim($_POST['document_name'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $delivery_hint = trim($_POST['delivery_hint'] ?? '');
        $is_required = isset($_POST['is_required']) ? 1 : 0;
        $is_active = isset($_POST['is_active']) ? 1 : 0;
        if ($document_type && $document_name) {
            $stmt = $conn->prepare("INSERT INTO required_document_types (document_type, document_name, description, delivery_hint, is_required, is_active) VALUES (?,?,?,?,?,?)");
            $stmt->bind_param('ssssii', $document_type, $document_name, $description, $delivery_hint, $is_required, $is_active);
            if ($stmt->execute()) { $success = 'Kayıt eklendi.'; } else { $error = 'Ekleme başarısız.'; }
        } else { $error = 'Tür ve ad zorunlu.'; }
    } elseif ($action === 'update') {
        $id = intval($_POST['id'] ?? 0);
        $document_type = trim($_POST['document_type'] ?? '');
        $document_name = trim($_POST['document_name'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $delivery_hint = trim($_POST['delivery_hint'] ?? '');
        $is_required = isset($_POST['is_required']) ? 1 : 0;
        $is_active = isset($_POST['is_active']) ? 1 : 0;
        if ($id && $document_type && $document_name) {
            $stmt = $conn->prepare("UPDATE required_document_types SET document_type=?, document_name=?, description=?, delivery_hint=?, is_required=?, is_active=? WHERE id=?");
            $stmt->bind_param('ssssiii', $document_type, $document_name, $description, $delivery_hint, $is_required, $is_active, $id);
            if ($stmt->execute()) { $success = 'Kayıt güncellendi.'; } else { $error = 'Güncelleme başarısız.'; }
        } else { $error = 'Tür, ad ve ID zorunlu.'; }
    } elseif ($action === 'delete') {
        $id = intval($_POST['id'] ?? 0);
        if ($id) {
            $stmt = $conn->prepare("DELETE FROM required_document_types WHERE id=?");
            $stmt->bind_param('i', $id);
            if ($stmt->execute()) { $success = 'Kayıt silindi.'; } else { $error = 'Silme başarısız.'; }
        }
    } elseif ($action === 'assign_all') {
        // Eksik olan kullanıcılara bu tip için requested_documents ekle
        $type_id = intval($_POST['type_id'] ?? 0);
        if ($type_id) {
            $res = $conn->prepare("SELECT document_type, document_name, description FROM required_document_types WHERE id=? AND is_active=1");
            $res->bind_param('i', $type_id);
            $res->execute();
            $row = $res->get_result()->fetch_assoc();
            if ($row) {
                // Aktif kullanıcılar için ekle (varsayım: users.is_active)
                $users = $conn->query("SELECT id FROM users WHERE is_active = 1");
                $added = 0;
                while ($u = $users->fetch_assoc()) {
                    $check = $conn->prepare("SELECT id FROM requested_documents WHERE user_id=? AND document_type=? AND is_uploaded=0 LIMIT 1");
                    $check->bind_param('is', $u['id'], $row['document_type']);
                    $check->execute();
                    if ($check->get_result()->num_rows === 0) {
                        $ins = $conn->prepare("INSERT INTO requested_documents (user_id, document_type, document_name, description, related_type, is_required, is_uploaded, requested_by, requested_at) VALUES (?,?,?,?, 'general', 1, 0, ?, NOW())");
                        $admin_id = $_SESSION['user_id'];
                        $ins->bind_param('isssi', $u['id'], $row['document_type'], $row['document_name'], $row['description'], $admin_id);
                        if ($ins->execute()) { $added++; }
                    }
                }
                $success = "Atama tamamlandı. Eklenen kayıt: $added";
            } else { $error = 'Geçersiz tip veya pasif.'; }
        }
    }
}

// Varsayılan iki tip yoksa ekle (ilk kurulum kolaylığı)
$defaults = [
    ['kimlik_pasaport','Kimlik / Pasaport','Kimlik belgesi veya pasaport fotokopisi','PDF veya yüksek çözünürlüklü görsel'],
    ['ikametgah','İkametgah Belgesi','Son 3 ay içinde alınmış ikametgah belgesi','PDF veya e-Devlet çıktısı'],
];
foreach ($defaults as $d) {
    $stmt = $conn->prepare("SELECT id FROM required_document_types WHERE document_type=? LIMIT 1");
    $stmt->bind_param('s', $d[0]);
    $stmt->execute();
    if ($stmt->get_result()->num_rows === 0) {
        $ins = $conn->prepare("INSERT INTO required_document_types (document_type, document_name, description, delivery_hint, is_required, is_active) VALUES (?,?,?,?,1,1)");
        $ins->bind_param('ssss', $d[0], $d[1], $d[2], $d[3]);
        $ins->execute();
    }
}

$rows = $conn->query("SELECT * FROM required_document_types ORDER BY id DESC");
$pageTitle = 'Gerekli Döküman Tipleri';
include 'header.php';
?>

<div class="p-6">
    <div class="mb-6 flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">Gerekli Döküman Tipleri</h1>
            <p class="text-gray-600">Müşterilerden istenecek döküman tiplerini yönetin</p>
        </div>
        <button onclick="document.getElementById('createForm').classList.toggle('hidden')" class="rounded-lg bg-success-500 px-4 py-2 text-sm font-medium text-white hover:bg-success-600 transition">Yeni Ekle</button>
    </div>

        <?php if ($error): ?>
            <div class="mb-4 p-3 bg-red-50 text-red-700 border border-red-200 rounded"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>
        <?php if ($success): ?>
            <div class="mb-4 p-3 bg-green-50 text-green-700 border border-green-200 rounded"><?= htmlspecialchars($success) ?></div>
        <?php endif; ?>

        <div id="createForm" class="hidden bg-white rounded-lg p-4 border mb-6">
            <form method="post" class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <input type="hidden" name="action" value="create">
                <div>
                    <label class="block text-sm text-gray-700 mb-1">Döküman Türü (anahtar)</label>
                    <input name="document_type" class="w-full border rounded px-3 py-2" placeholder="kimlik_pasaport" required>
                </div>
                <div>
                    <label class="block text-sm text-gray-700 mb-1">Döküman Adı</label>
                    <input name="document_name" class="w-full border rounded px-3 py-2" placeholder="Kimlik / Pasaport" required>
                </div>
                <div class="md:col-span-2">
                    <label class="block text-sm text-gray-700 mb-1">Açıklama</label>
                    <input name="description" class="w-full border rounded px-3 py-2" placeholder="Kısa açıklama">
                </div>
                <div class="md:col-span-2">
                    <label class="block text-sm text-gray-700 mb-1">Teslim Formatı İpucu</label>
                    <input name="delivery_hint" class="w-full border rounded px-3 py-2" placeholder="PDF veya yüksek çözünürlüklü görsel">
                </div>
                <div class="flex items-center gap-4 md:col-span-2">
                    <label class="inline-flex items-center gap-2"><input type="checkbox" name="is_required" checked> Zorunlu</label>
                    <label class="inline-flex items-center gap-2"><input type="checkbox" name="is_active" checked> Aktif</label>
                </div>
                <div class="md:col-span-2">
                    <button class="px-4 py-2 bg-green-600 text-white rounded">Kaydet</button>
                </div>
            </form>
        </div>

        <div class="bg-white rounded-lg border border-gray-200 shadow-sm overflow-hidden">
            <table class="min-w-full">
                <thead class="bg-gray-100 text-xs text-gray-600 uppercase">
                    <tr>
                        <th class="px-4 py-2 text-left">ID</th>
                        <th class="px-4 py-2 text-left">Tür</th>
                        <th class="px-4 py-2 text-left">Ad</th>
                        <th class="px-4 py-2 text-left">Teslim İpucu</th>
                        <th class="px-4 py-2 text-left">Durum</th>
                        <th class="px-4 py-2 text-left">İşlemler</th>
                    </tr>
                </thead>
                <tbody class="text-sm divide-y">
                    <?php while ($r = $rows->fetch_assoc()): ?>
                    <tr>
                        <td class="px-4 py-2"><?= $r['id'] ?></td>
                        <td class="px-4 py-2 font-mono text-xs"><?= htmlspecialchars($r['document_type']) ?></td>
                        <td class="px-4 py-2"><?= htmlspecialchars($r['document_name']) ?></td>
                        <td class="px-4 py-2"><?= htmlspecialchars($r['delivery_hint']) ?></td>
                        <td class="px-4 py-2">
                            <span class="px-2 py-0.5 rounded text-xs <?= $r['is_active'] ? 'bg-green-100 text-green-700' : 'bg-gray-100 text-gray-600' ?>"><?= $r['is_active'] ? 'Aktif' : 'Pasif' ?></span>
                        </td>
                        <td class="px-4 py-2">
                            <details class="inline-block mr-2">
                                <summary class="px-3 py-1 border rounded cursor-pointer inline-block">Düzenle</summary>
                                <form method="post" class="mt-2 p-3 border rounded bg-gray-50 space-y-2">
                                    <input type="hidden" name="action" value="update">
                                    <input type="hidden" name="id" value="<?= $r['id'] ?>">
                                    <div>
                                        <label class="block text-xs text-gray-600">Tür</label>
                                        <input name="document_type" class="w-full border rounded px-2 py-1" value="<?= htmlspecialchars($r['document_type']) ?>" required>
                                    </div>
                                    <div>
                                        <label class="block text-xs text-gray-600">Ad</label>
                                        <input name="document_name" class="w-full border rounded px-2 py-1" value="<?= htmlspecialchars($r['document_name']) ?>" required>
                                    </div>
                                    <div>
                                        <label class="block text-xs text-gray-600">Açıklama</label>
                                        <input name="description" class="w-full border rounded px-2 py-1" value="<?= htmlspecialchars($r['description']) ?>">
                                    </div>
                                    <div>
                                        <label class="block text-xs text-gray-600">Teslim İpucu</label>
                                        <input name="delivery_hint" class="w-full border rounded px-2 py-1" value="<?= htmlspecialchars($r['delivery_hint']) ?>">
                                    </div>
                                    <div class="flex items-center gap-4">
                                        <label class="inline-flex items-center gap-1 text-xs"><input type="checkbox" name="is_required" <?= $r['is_required'] ? 'checked' : '' ?>> Zorunlu</label>
                                        <label class="inline-flex items-center gap-1 text-xs"><input type="checkbox" name="is_active" <?= $r['is_active'] ? 'checked' : '' ?>> Aktif</label>
                                    </div>
                                    <button class="px-3 py-1 bg-blue-600 text-white rounded text-sm">Güncelle</button>
                                </form>
                            </details>

                            <form method="post" class="inline" onsubmit="return confirm('Silinsin mi?');">
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="id" value="<?= $r['id'] ?>">
                                <button class="px-3 py-1 bg-red-600 text-white rounded text-sm">Sil</button>
                            </form>

                            <form method="post" class="inline ml-2" onsubmit="return confirm('Tüm aktif kullanıcılara atansın mı?');">
                                <input type="hidden" name="action" value="assign_all">
                                <input type="hidden" name="type_id" value="<?= $r['id'] ?>">
                                <button class="px-3 py-1 bg-green-600 text-white rounded text-sm">Eksik Kullanıcılara Ata</button>
                            </form>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>

<?php include 'admin_footer.php'; ?>


