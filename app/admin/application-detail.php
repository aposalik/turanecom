<?php
session_start();


require_once '../includes/db_config.php';

$application_id = $_GET['id'] ?? 0;

// Başvuru bilgilerini çek
$stmt = $pdo->prepare("
    SELECT ca.*, u.first_name, u.last_name, u.email, u.phone, 
           s.state_name, cn.name as country_name,
           t.status as payment_status, t.amount as paid_amount
    FROM company_applications ca
    JOIN users u ON ca.user_id = u.id
    LEFT JOIN states s ON ca.state_code = s.state_code
    LEFT JOIN countries cn ON cn.code = 'US'
    LEFT JOIN transactions t ON ca.transaction_id = t.id
    WHERE ca.id = ?
");
$stmt->execute([$application_id]);
$application = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$application) {
    header('Location: applications.php');
    exit;
}

// Seçili paketleri çek
$selected_packages = json_decode($application['selected_packages'], true);
$package_ids = array_column($selected_packages, 'id');
$placeholders = str_repeat('?,', count($package_ids) - 1) . '?';

$stmt = $pdo->prepare("SELECT * FROM packages WHERE id IN ($placeholders)");
$stmt->execute($package_ids);
$packages = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Belgeleri çek
$stmt = $pdo->prepare("
    SELECT rd.*, ud.file_path, ud.uploaded_at
    FROM requested_documents rd
    LEFT JOIN user_documents ud ON rd.id = ud.id
    WHERE rd.user_id = ? AND rd.related_type = 'company_application' AND rd.related_id = ?
");
$stmt->execute([$application['user_id'], $application_id]);
$documents = $stmt->fetchAll(PDO::FETCH_ASSOC);

$pageTitle = "Başvuru Detayı";
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $pageTitle ?> - Admin Panel</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Inter', sans-serif; }
    </style>
</head>
<body class="bg-gray-50">
<div class="flex h-screen overflow-hidden">
    <!-- Sol Menü -->
    <?php include 'includes/admin-sidebar.php'; ?>

    <!-- Ana İçerik -->
    <main class="flex-1 overflow-auto">
        <!-- Üst Bar -->
        <header class="bg-white border-b border-gray-100 sticky top-0 z-10">
            <div class="flex items-center justify-between px-4 lg:px-8 py-4">
                <div class="flex items-center">
                    <h1 class="text-xl lg:text-2xl font-semibold text-gray-900">Başvuru Detayı #<?= str_pad($application['id'], 6, '0', STR_PAD_LEFT) ?></h1>
                </div>
                <div class="flex items-center space-x-4">
                    <button onclick="openStatusModal()" class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700">
                        Durum Güncelle
                    </button>
                </div>
            </div>
        </header>

        <div class="p-4 lg:p-8">
            <!-- Başvuru Durumu ve Bilgiler -->
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-8">
                <!-- Müşteri Bilgileri -->
                <div class="lg:col-span-2 bg-white rounded-2xl shadow-sm">
                   <div class="px-6 py-4 border-b border-gray-100 bg-gradient-to-r from-gray-50 to-gray-100">
                       <h3 class="text-lg font-semibold text-gray-900">Müşteri ve Şirket Bilgileri</h3>
                   </div>
                   <div class="p-6">
                       <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                           <div>
                               <h4 class="text-sm font-medium text-gray-500 mb-4">Müşteri Bilgileri</h4>
                               <div class="space-y-3">
                                   <div>
                                       <label class="block text-xs font-medium text-gray-500">Ad Soyad</label>
                                       <p class="text-sm font-medium text-gray-900"><?= $application['first_name'] . ' ' . $application['last_name'] ?></p>
                                   </div>
                                   <div>
                                       <label class="block text-xs font-medium text-gray-500">E-posta</label>
                                       <p class="text-sm font-medium text-gray-900"><?= $application['email'] ?></p>
                                   </div>
                                   <div>
                                       <label class="block text-xs font-medium text-gray-500">Telefon</label>
                                       <p class="text-sm font-medium text-gray-900"><?= $application['phone'] ?></p>
                                   </div>
                               </div>
                           </div>
                           <div>
                               <h4 class="text-sm font-medium text-gray-500 mb-4">Şirket Bilgileri</h4>
                               <div class="space-y-3">
                                   <div>
                                       <label class="block text-xs font-medium text-gray-500">Şirket Adı</label>
                                       <p class="text-sm font-medium text-gray-900"><?= $application['company_name_1'] ?></p>
                                   </div>
                                   <div>
                                       <label class="block text-xs font-medium text-gray-500">Şirket Tipi</label>
                                       <p class="text-sm font-medium text-gray-900"><?= $application['company_type'] ?></p>
                                   </div>
                                   <div>
                                       <label class="block text-xs font-medium text-gray-500">Eyalet</label>
                                       <p class="text-sm font-medium text-gray-900"><?= $application['state_name'] ?></p>
                                   </div>
                               </div>
                           </div>
                       </div>
                   </div>
               </div>

               <!-- Durum Kartı -->
               <div class="bg-white rounded-2xl shadow-sm">
                   <div class="px-6 py-4 border-b border-gray-100 bg-gradient-to-r from-gray-50 to-gray-100">
                       <h3 class="text-lg font-semibold text-gray-900">Başvuru Durumu</h3>
                   </div>
                   <div class="p-6">
                       <div class="flex items-center justify-center mb-6">
                           <?php
                           $status_colors = [
                               'draft' => 'bg-gray-100 text-gray-800',
                               'pending_payment' => 'bg-yellow-100 text-yellow-800',
                               'paid' => 'bg-green-100 text-green-800',
                               'processing' => 'bg-blue-100 text-blue-800',
                               'completed' => 'bg-green-100 text-green-800',
                               'cancelled' => 'bg-red-100 text-red-800'
                           ];
                           $status_texts = [
                               'draft' => 'Taslak',
                               'pending_payment' => 'Ödeme Bekliyor',
                               'paid' => 'Ödendi',
                               'processing' => 'İşlemde',
                               'completed' => 'Tamamlandı',
                               'cancelled' => 'İptal'
                           ];
                           ?>
                           <span class="px-4 py-2 text-sm font-semibold rounded-full <?= $status_colors[$application['status']] ?> text-center">
                               <?= $status_texts[$application['status']] ?>
                           </span>
                       </div>
                       
                       <div class="space-y-4">
                           <div>
                               <label class="block text-xs font-medium text-gray-500">Toplam Tutar</label>
                               <p class="text-lg font-bold text-gray-900">$<?= number_format($application['final_amount'], 2) ?></p>
                           </div>
                           
                           <?php if ($application['payment_status']): ?>
                           <div>
                               <label class="block text-xs font-medium text-gray-500">Ödeme Durumu</label>
                               <span class="px-2 py-1 text-xs font-semibold rounded-full <?= $application['payment_status'] == 'completed' ? 'bg-green-100 text-green-800' : 'bg-yellow-100 text-yellow-800' ?>">
                                   <?= $application['payment_status'] == 'completed' ? 'Ödendi' : 'Bekliyor' ?>
                               </span>
                           </div>
                           <?php endif; ?>
                           
                           <div>
                               <label class="block text-xs font-medium text-gray-500">Başvuru Tarihi</label>
                               <p class="text-sm text-gray-900"><?= date('d.m.Y H:i', strtotime($application['created_at'])) ?></p>
                           </div>
                       </div>
                       
                       <div class="mt-6 space-y-3">
                           <button onclick="openDocumentRequestModal()" class="w-full px-4 py-2 bg-orange-600 text-white rounded-lg hover:bg-orange-700">
                               Belge Talep Et
                           </button>
                           <button onclick="openNoteModal()" class="w-full px-4 py-2 border border-gray-300 text-gray-700 rounded-lg hover:bg-gray-50">
                               Not Ekle
                           </button>
                       </div>
                   </div>
               </div>
           </div>

           <!-- Seçili Paketler -->
<!-- Seçili Paketler bölümünü güncelleyelim -->
<div class="bg-white rounded-2xl shadow-sm mb-8">
    <div class="px-6 py-4 border-b border-gray-100 bg-gradient-to-r from-gray-50 to-gray-100">
        <h3 class="text-lg font-semibold text-gray-900">Seçili Paketler</h3>
    </div>
    <div class="p-6">
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
            <?php foreach ($packages as $package): ?>
            <?php
            // Paketin durumunu kontrol et
            $purchased = $pdo->prepare("
                SELECT pp.id as purchased_id, pp.status 
                FROM purchased_packages pp
                WHERE pp.user_id = ? AND pp.package_id = ? AND pp.transaction_id = ?
            ");
            $purchased->execute([$application['user_id'], $package['id'], $application['transaction_id']]);
            $package_info = $purchased->fetch();
            $package_status = $package_info['status'] ?? 'pending_payment';
            $purchased_package_id = $package_info['purchased_id'] ?? null;
            ?>
            <div class="border border-gray-200 rounded-lg p-4">
                <h4 class="font-semibold text-gray-900 mb-2"><?= $package['name'] ?></h4>
                <p class="text-sm text-gray-600 mb-3"><?= $package['description'] ?></p>
                <div class="flex justify-between items-center mb-3">
                    <span class="text-lg font-bold text-gray-900">$<?= number_format($package['price'], 2) ?></span>
                    <span class="px-2 py-1 text-xs font-semibold rounded-full <?= $status_colors[$package_status] ?>">
                        <?= $status_texts[$package_status] ?>
                    </span>
                </div>
                <?php if ($purchased_package_id): ?>
                <button onclick="openPackageStatusModal(<?= $purchased_package_id ?>, '<?= $package['name'] ?>', '<?= $package_status ?>')" 
                        class="w-full px-3 py-1.5 bg-blue-600 text-white text-sm rounded-lg hover:bg-blue-700 mt-2">
                    Durum Güncelle
                </button>
                <?php endif; ?>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>

           <!-- Belgeler -->
           <div class="bg-white rounded-2xl shadow-sm mb-8">
               <div class="px-6 py-4 border-b border-gray-100 bg-gradient-to-r from-gray-50 to-gray-100">
                   <h3 class="text-lg font-semibold text-gray-900">Belgeler</h3>
               </div>
               <div class="p-6">
                   <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                       <?php foreach ($documents as $doc): ?>
                       <div class="border border-gray-200 rounded-lg p-4">
                           <div class="flex items-center justify-between mb-3">
                               <h4 class="font-medium text-gray-900"><?= $doc['document_name'] ?></h4>
                               <?php if ($doc['is_uploaded']): ?>
                                   <span class="px-2 py-1 text-xs font-semibold rounded-full bg-green-100 text-green-800">
                                       Yüklendi
                                   </span>
                               <?php else: ?>
                                   <span class="px-2 py-1 text-xs font-semibold rounded-full bg-orange-100 text-orange-800">
                                       Bekleniyor
                                   </span>
                               <?php endif; ?>
                           </div>
                           <p class="text-sm text-gray-600 mb-3"><?= $doc['description'] ?></p>
                           <?php if ($doc['is_uploaded']): ?>
                               <a href="../<?= $doc['file_path'] ?>" target="_blank" class="text-blue-600 hover:text-blue-700 text-sm">
                                   Belgeyi Görüntüle
                               </a>
                           <?php endif; ?>
                       </div>
                       <?php endforeach; ?>
                   </div>
               </div>
           </div>

           <!-- İşlem Geçmişi -->
           <div class="bg-white rounded-2xl shadow-sm">
               <div class="px-6 py-4 border-b border-gray-100 bg-gradient-to-r from-gray-50 to-gray-100">
                   <h3 class="text-lg font-semibold text-gray-900">İşlem Geçmişi</h3>
               </div>
               <div class="p-6">
                   <?php
                   $stmt = $pdo->prepare("
                       SELECT al.*, u.first_name, u.last_name
                       FROM application_logs al
                       LEFT JOIN users u ON al.admin_id = u.id
                       WHERE al.application_id = ?
                       ORDER BY al.created_at DESC
                   ");
                   $stmt->execute([$application_id]);
                   $logs = $stmt->fetchAll(PDO::FETCH_ASSOC);
                   ?>
                   
                   <div class="flow-root">
                       <ul class="-mb-8">
                           <?php foreach ($logs as $index => $log): ?>
                           <li>
                               <div class="relative pb-8">
                                   <?php if ($index < count($logs) - 1): ?>
                                   <span class="absolute top-4 left-4 -ml-px h-full w-0.5 bg-gray-200"></span>
                                   <?php endif; ?>
                                   <div class="relative flex space-x-3">
                                       <div>
                                           <span class="h-8 w-8 rounded-full bg-blue-100 flex items-center justify-center">
                                               <svg class="h-5 w-5 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                   <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                               </svg>
                                           </span>
                                       </div>
                                       <div class="min-w-0 flex-1 pt-1.5 flex justify-between space-x-4">
                                           <div>
                                               <p class="text-sm text-gray-900"><?= $log['action_details'] ?></p>
                                               <?php if ($log['admin_id']): ?>
                                               <p class="text-xs text-gray-500">
                                                   <?= $log['first_name'] . ' ' . $log['last_name'] ?> tarafından
                                               </p>
                                               <?php endif; ?>
                                           </div>
                                           <div class="text-right text-sm whitespace-nowrap text-gray-500">
                                               <?= date('d.m.Y H:i', strtotime($log['created_at'])) ?>
                                           </div>
                                       </div>
                                   </div>
                               </div>
                           </li>
                           <?php endforeach; ?>
                       </ul>
                   </div>
               </div>
           </div>
       </div>
   </main>
</div>

<!-- Durum Güncelleme Modal -->
<div id="statusModal" class="fixed inset-0 bg-gray-500 bg-opacity-75 hidden z-50">
   <div class="flex items-center justify-center min-h-screen p-4">
       <div class="bg-white rounded-lg max-w-md w-full p-6">
           <h3 class="text-lg font-semibold mb-4">Durum Güncelle</h3>
           <form id="statusForm">
               <input type="hidden" name="application_id" value="<?= $application_id ?>">
               <div class="mb-4">
                   <label class="block text-sm font-medium text-gray-700 mb-2">Yeni Durum</label>
                   <select name="status" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                       <option value="draft" <?= $application['status'] == 'draft' ? 'selected' : '' ?>>Taslak</option>
                       <option value="pending_payment" <?= $application['status'] == 'pending_payment' ? 'selected' : '' ?>>Ödeme Bekliyor</option>
                       <option value="paid" <?= $application['status'] == 'paid' ? 'selected' : '' ?>>Ödendi</option>
                       <option value="processing" <?= $application['status'] == 'processing' ? 'selected' : '' ?>>İşlemde</option>
                       <option value="completed" <?= $application['status'] == 'completed' ? 'selected' : '' ?>>Tamamlandı</option>
                       <option value="cancelled" <?= $application['status'] == 'cancelled' ? 'selected' : '' ?>>İptal</option>
                   </select>
               </div>
               <div class="mb-4">
                   <label class="block text-sm font-medium text-gray-700 mb-2">Not</label>
                   <textarea name="note" rows="3" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500"></textarea>
               </div>
               <div class="flex justify-end space-x-3">
                   <button type="button" onclick="closeStatusModal()" class="px-4 py-2 border border-gray-300 rounded-lg text-gray-700 hover:bg-gray-50">
                       İptal
                   </button>
                   <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700">
                       Güncelle
                   </button>
               </div>
           </form>
       </div>
   </div>
</div>

<!-- Belge Talep Modal -->
<div id="documentRequestModal" class="fixed inset-0 bg-gray-500 bg-opacity-75 hidden z-50">
   <div class="flex items-center justify-center min-h-screen p-4">
       <div class="bg-white rounded-lg max-w-md w-full p-6">
           <h3 class="text-lg font-semibold mb-4">Belge Talep Et</h3>
           <form id="documentRequestForm">
               <input type="hidden" name="user_id" value="<?= $application['user_id'] ?>">
               <input type="hidden" name="application_id" value="<?= $application_id ?>">
               <div class="mb-4">
                   <label class="block text-sm font-medium text-gray-700 mb-2">Belge Türü</label>
                   <select name="document_type" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                       <option value="identity">Kimlik Belgesi</option>
                       <option value="residence">İkametgah Belgesi</option>
                       <option value="tax">Vergi Levhası</option>
                       <option value="signature">İmza Sirküleri</option>
                       <option value="other">Diğer</option>
                   </select>
               </div>
               <div class="mb-4">
                   <label class="block text-sm font-medium text-gray-700 mb-2">Belge Adı</label>
                   <input type="text" name="document_name" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500" required>
               </div>
               <div class="mb-4">
                   <label class="block text-sm font-medium text-gray-700 mb-2">Açıklama</label>
                   <textarea name="description" rows="3" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500"></textarea>
               </div>
               <div class="mb-4">
                   <label class="block text-sm font-medium text-gray-700 mb-2">Son Tarih</label>
                   <input type="date" name="deadline" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
               </div>
               <div class="flex justify-end space-x-3">
                   <button type="button" onclick="closeDocumentRequestModal()" class="px-4 py-2 border border-gray-300 rounded-lg text-gray-700 hover:bg-gray-50">
                       İptal
                   </button>
                   <button type="submit" class="px-4 py-2 bg-orange-600 text-white rounded-lg hover:bg-orange-700">
                       Talep Et
                   </button>
               </div>
           </form>
       </div>
   </div>
</div>


<!-- Paket Durum Güncelleme Modal -->
<div id="packageStatusModal" class="fixed inset-0 bg-gray-500 bg-opacity-75 hidden z-50">
    <div class="flex items-center justify-center min-h-screen p-4">
        <div class="bg-white rounded-lg max-w-md w-full p-6">
            <h3 class="text-lg font-semibold mb-4">Paket Durumu Güncelle</h3>
            <p class="text-sm text-gray-600 mb-4" id="packageNameDisplay"></p>
            <form id="packageStatusForm">
                <input type="hidden" name="purchased_package_id" id="purchased_package_id">
                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700 mb-2">Yeni Durum</label>
                    <select name="status" id="packageStatusSelect" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                        <option value="pending_payment">Ödeme Bekleniyor</option>
                        <option value="in_progress">İşlemde</option>
                        <option value="waiting_documents">Evrak Bekleniyor</option>
                        <option value="completed">Tamamlandı</option>
                        <option value="cancelled">İptal</option>
                    </select>
                </div>
                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700 mb-2">Not</label>
                    <textarea name="note" rows="3" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500"></textarea>
                </div>
                <div class="flex justify-end space-x-3">
                    <button type="button" onclick="closePackageStatusModal()" class="px-4 py-2 border border-gray-300 rounded-lg text-gray-700 hover:bg-gray-50">
                        İptal
                    </button>
                    <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700">
                        Güncelle
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
// Mevcut script'lerin yanına bunları ekleyin:

function openPackageStatusModal(packageId, packageName, currentStatus) {
    document.getElementById('packageStatusModal').classList.remove('hidden');
    document.getElementById('purchased_package_id').value = packageId;
    document.getElementById('packageNameDisplay').textContent = packageName;
    document.getElementById('packageStatusSelect').value = currentStatus;
}

function closePackageStatusModal() {
    document.getElementById('packageStatusModal').classList.add('hidden');
}

// Paket durumu güncelleme form handler
document.getElementById('packageStatusForm').addEventListener('submit', async function(e) {
    e.preventDefault();
    
    const formData = new FormData(this);
    
    try {
        const response = await fetch('ajax/update_package_status.php', {
            method: 'POST',
            body: formData
        });
        
        const result = await response.json();
        
        if (result.success) {
            alert(result.message);
            window.location.reload();
        } else {
            alert('Hata: ' + result.message);
        }
    } catch (error) {
        console.error('Hata:', error);
        alert('Bir hata oluştu: ' + error.message);
    }
});
</script>


<script>
function openStatusModal() {
   document.getElementById('statusModal').classList.remove('hidden');
}

function closeStatusModal() {
   document.getElementById('statusModal').classList.add('hidden');
}

function openDocumentRequestModal() {
   document.getElementById('documentRequestModal').classList.remove('hidden');
}

function closeDocumentRequestModal() {
   document.getElementById('documentRequestModal').classList.add('hidden');
}

function openNoteModal() {
   // Not ekleme modal implementasyonu
}

// Form submit handlers
document.getElementById('statusForm').addEventListener('submit', async function(e) {
    e.preventDefault();
    
    const formData = new FormData(this);
    
    try {
        const response = await fetch('ajax/update_application_status.php', {
            method: 'POST',
            body: formData
        });
        
        const result = await response.json();
        
        if (result.success) {
            alert(result.message);
            window.location.reload();
        } else {
            alert('Hata: ' + result.message);
        }
    } catch (error) {
        console.error('Hata:', error);
        alert('Bir hata oluştu: ' + error.message);
    }
});

document.getElementById('documentRequestForm').addEventListener('submit', async function(e) {
   e.preventDefault();
   
   const formData = new FormData(this);
   
   try {
       const response = await fetch('ajax/request_document.php', {
           method: 'POST',
           body: formData
       });
       
       const result = await response.json();
       
       if (result.success) {
           alert('Belge talebi oluşturuldu!');
           window.location.reload();
       } else {
           alert('Hata: ' + result.message);
       }
   } catch (error) {
       alert('Bir hata oluştu!');
   }
});
</script>
</body>
</html>