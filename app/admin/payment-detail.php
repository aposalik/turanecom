<?php
session_start();


require_once '../includes/db_config.php';

$payment_id = $_GET['id'] ?? 0;

// Ödeme detaylarını çek
$stmt = $pdo->prepare("
    SELECT t.*, u.first_name, u.last_name, u.email, u.phone,
           p.name as package_name, p.description as package_description,
           ca.company_name_1, ca.company_type, ca.state_code, ca.id as application_id
    FROM transactions t
    JOIN users u ON t.user_id = u.id
    LEFT JOIN packages p ON t.package_id = p.id
    LEFT JOIN company_applications ca ON t.id = ca.transaction_id
    WHERE t.id = ?
");
$stmt->execute([$payment_id]);
$payment = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$payment) {
    header('Location: payments.php');
    exit;
}

// İlişkili banka bilgilerini getir
$payment_details = json_decode($payment['payment_details'], true);

// Dekont varsa göster
$receipt_path = $payment_details['receipt_path'] ?? null;

$pageTitle = "Ödeme Detayı";
$current_page = 'payments';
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
                    <a href="payments.php" class="mr-4 text-gray-400 hover:text-gray-600">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path>
                        </svg>
                    </a>
                    <h1 class="text-xl lg:text-2xl font-semibold text-gray-900">
                        Ödeme Detayı - TRN<?= date('Y', strtotime($payment['created_at'])) ?><?= str_pad($payment['id'], 6, '0', STR_PAD_LEFT) ?>
                    </h1>
                </div>
                <div class="flex items-center space-x-4">
                    <?php if ($payment['status'] === 'pending' && $payment['payment_method'] === 'bank_transfer'): ?>
                    <button onclick="openApprovalModal()" class="px-4 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700">
                        Onayla
                    </button>
                    <button onclick="openRejectionModal()" class="px-4 py-2 bg-red-600 text-white rounded-lg hover:bg-red-700">
                        Reddet
                    </button>
                    <?php endif; ?>
                </div>
            </div>
        </header>

        <div class="p-4 lg:p-8">
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                <!-- Sol Kolon - Ödeme Detayları -->
                <div class="lg:col-span-2 space-y-6">
                    <!-- Ödeme Bilgileri -->
                    <div class="bg-white rounded-2xl shadow-sm">
                        <div class="px-6 py-4 border-b border-gray-100 bg-gradient-to-r from-gray-50 to-gray-100">
                            <h3 class="text-lg font-semibold text-gray-900">Ödeme Bilgileri</h3>
                        </div>
                        <div class="p-6">
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                <div>
                                    <label class="block text-xs font-medium text-gray-500 mb-1">İşlem Numarası</label>
                                    <p class="text-sm font-medium text-gray-900">
                                        TRN<?= date('Y', strtotime($payment['created_at'])) ?><?= str_pad($payment['id'], 6, '0', STR_PAD_LEFT) ?>
                                    </p>
                                </div>
                                <div>
                                    <label class="block text-xs font-medium text-gray-500 mb-1">Durum</label>
                                    <?php
                                    $status_colors = [
                                        'pending' => 'bg-yellow-100 text-yellow-800',
                                        'processing' => 'bg-blue-100 text-blue-800',
                                        'completed' => 'bg-green-100 text-green-800',
                                        'cancelled' => 'bg-red-100 text-red-800',
                                        'failed' => 'bg-red-100 text-red-800'
                                    ];
                                    $status_texts = [
                                        'pending' => 'Bekliyor',
                                        'processing' => 'İşleniyor',
                                        'completed' => 'Tamamlandı',
                                        'cancelled' => 'İptal',
                                        'failed' => 'Başarısız'
                                    ];
                                    ?>
                                    <span class="px-3 py-1 inline-flex text-xs leading-5 font-semibold rounded-full <?= $status_colors[$payment['status']] ?>">
                                        <?= $status_texts[$payment['status']] ?>
                                    </span>
                                </div>
                                <div>
                                    <label class="block text-xs font-medium text-gray-500 mb-1">Tutar</label>
                                    <p class="text-lg font-bold text-gray-900">
                                        $<?= number_format($payment['amount'], 2) ?> <?= $payment['currency'] ?>
                                    </p>
                                </div>
                                <div>
                                    <label class="block text-xs font-medium text-gray-500 mb-1">Ödeme Yöntemi</label>
                                    <p class="text-sm font-medium text-gray-900">
                                        <?php
                                        $payment_methods = [
                                            'bank_transfer' => 'Banka Havalesi',
                                            'credit_card' => 'Kredi Kartı',
                                            'paypal' => 'PayPal',
                                            'pending' => 'Bekliyor'
                                        ];
                                        echo $payment_methods[$payment['payment_method']] ?? $payment['payment_method'];
                                        ?>
                                    </p>
                                </div>
                                <div>
                                    <label class="block text-xs font-medium text-gray-500 mb-1">Ödeme Tarihi</label>
                                    <p class="text-sm text-gray-900">
                                        <?= date('d.m.Y H:i', strtotime($payment['created_at'])) ?>
                                    </p>
                                </div>
                                <div>
                                    <label class="block text-xs font-medium text-gray-500 mb-1">Güncellenme Tarihi</label>
                                    <p class="text-sm text-gray-900">
                                        <?= date('d.m.Y H:i', strtotime($payment['updated_at'])) ?>
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Müşteri Bilgileri -->
                    <div class="bg-white rounded-2xl shadow-sm">
                        <div class="px-6 py-4 border-b border-gray-100 bg-gradient-to-r from-gray-50 to-gray-100">
                            <h3 class="text-lg font-semibold text-gray-900">Müşteri Bilgileri</h3>
                        </div>
                        <div class="p-6">
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                <div>
                                    <label class="block text-xs font-medium text-gray-500 mb-1">Ad Soyad</label><p class="text-sm font-medium text-gray-900">
                                    <?= $payment['first_name'] . ' ' . $payment['last_name'] ?>
                                </p>
                            </div>
                            <div>
                                <label class="block text-xs font-medium text-gray-500 mb-1">E-posta</label>
                                <p class="text-sm text-gray-900"><?= $payment['email'] ?></p>
                            </div>
                            <div>
                                <label class="block text-xs font-medium text-gray-500 mb-1">Telefon</label>
                                <p class="text-sm text-gray-900"><?= $payment['phone'] ?></p>
                            </div>
                            <?php if ($payment['company_name_1']): ?>
                            <div>
                                <label class="block text-xs font-medium text-gray-500 mb-1">Başvuru ID</label>
                                <a href="application-detail.php?id=<?= $payment['application_id'] ?>" 
                                   class="text-sm text-blue-600 hover:text-blue-700">
                                    #<?= str_pad($payment['application_id'], 6, '0', STR_PAD_LEFT) ?>
                                </a>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- Dekont ve Ödeme Detayları -->
                <?php if ($payment['payment_method'] === 'bank_transfer' && $receipt_path): ?>
                <div class="bg-white rounded-2xl shadow-sm">
                    <div class="px-6 py-4 border-b border-gray-100 bg-gradient-to-r from-gray-50 to-gray-100">
                        <h3 class="text-lg font-semibold text-gray-900">Dekont</h3>
                    </div>
                    <div class="p-6">
                        <div class="mb-4">
                            <label class="block text-xs font-medium text-gray-500 mb-1">Yüklenen Dekont</label>
                            <div class="border border-gray-200 rounded-lg p-4">
                                <div class="flex items-center justify-between mb-4">
                                    <div class="flex items-center">
                                        <svg class="w-8 h-8 text-gray-400 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"></path>
                                        </svg>
                                        <div>
                                            <p class="text-sm font-medium text-gray-900">Dekont Dosyası</p>
                                            <p class="text-xs text-gray-500">Yüklenme: <?= date('d.m.Y H:i', strtotime($payment_details['created_at'] ?? $payment['created_at'])) ?></p>
                                        </div>
                                    </div>
                                    <a href="../<?= $receipt_path ?>" target="_blank" 
                                       class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 text-sm">
                                        Dekontu Görüntüle
                                    </a>
                                </div>
                            </div>
                        </div>
                        
                        <?php
                        // Banka hesap bilgilerini getir
                        $stmt = $pdo->prepare("SELECT * FROM bank_accounts WHERE is_active = 1 AND currency = ?");
                        $stmt->execute([$payment['currency']]);
                        $bank_accounts = $stmt->fetchAll(PDO::FETCH_ASSOC);
                        ?>
                        
                        <?php if (!empty($bank_accounts)): ?>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-3">Banka Hesapları</label>
                            <div class="space-y-3">
                                <?php foreach ($bank_accounts as $account): ?>
                                <div class="border border-gray-200 rounded-lg p-4">
                                    <div class="flex items-center justify-between">
                                        <div>
                                            <p class="font-medium text-gray-900"><?= $account['bank_name'] ?></p>
                                            <p class="text-sm text-gray-600"><?= $account['account_name'] ?></p>
                                            <?php if ($account['iban']): ?>
                                            <p class="text-sm text-gray-600">IBAN: <?= $account['iban'] ?></p>
                                            <?php endif; ?>
                                            <?php if ($account['swift']): ?>
                                            <p class="text-sm text-gray-600">SWIFT: <?= $account['swift'] ?></p>
                                            <?php endif; ?>
                                        </div>
                                        <span class="px-3 py-1 text-xs font-medium rounded-full bg-gray-100 text-gray-800">
                                            <?= $account['currency'] ?>
                                        </span>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endif; ?>
            </div>

            <!-- Sağ Kolon - Durum ve İşlemler -->
            <div class="space-y-6">
                <!-- Durum Kartı -->
                <div class="bg-white rounded-2xl shadow-sm">
                    <div class="px-6 py-4 border-b border-gray-100 bg-gradient-to-r from-gray-50 to-gray-100">
                        <h3 class="text-lg font-semibold text-gray-900">Ödeme Durumu</h3>
                    </div>
                    <div class="p-6">
                        <div class="flex items-center justify-center mb-6">
                            <?php
                            $status_icons = [
                                'pending' => '<svg class="w-16 h-16 text-yellow-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>',
                                'processing' => '<svg class="w-16 h-16 text-blue-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"></path></svg>',
                                'completed' => '<svg class="w-16 h-16 text-green-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>',
                                'cancelled' => '<svg class="w-16 h-16 text-red-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>',
                                'failed' => '<svg class="w-16 h-16 text-red-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>'
                            ];
                            echo $status_icons[$payment['status']] ?? $status_icons['pending'];
                            ?>
                        </div>
                        <div class="text-center mb-6">
                            <span class="px-4 py-2 text-sm font-semibold rounded-full <?= $status_colors[$payment['status']] ?>">
                                <?= $status_texts[$payment['status']] ?>
                            </span>
                        </div>
                        
                        <?php if ($payment['status'] === 'pending'): ?>
                        <div class="space-y-3">
                            <button onclick="openApprovalModal()" 
                                    class="w-full px-4 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700">
                                Ödemeyi Onayla
                            </button>
                            <button onclick="openRejectionModal()" 
                                    class="w-full px-4 py-2 bg-red-600 text-white rounded-lg hover:bg-red-700">
                                Ödemeyi Reddet
                            </button>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Paket/Şirket Bilgileri -->
                <div class="bg-white rounded-2xl shadow-sm">
                    <div class="px-6 py-4 border-b border-gray-100 bg-gradient-to-r from-gray-50 to-gray-100">
                        <h3 class="text-lg font-semibold text-gray-900">
                            <?= $payment['company_name_1'] ? 'Şirket Bilgileri' : 'Paket Bilgileri' ?>
                        </h3>
                    </div>
                    <div class="p-6">
                        <?php if ($payment['company_name_1']): ?>
                            <div class="space-y-3">
                                <div>
                                    <label class="block text-xs font-medium text-gray-500">Şirket Adı</label>
                                    <p class="text-sm font-medium text-gray-900"><?= $payment['company_name_1'] ?></p>
                                </div>
                                <div>
                                    <label class="block text-xs font-medium text-gray-500">Şirket Tipi</label>
                                    <p class="text-sm text-gray-900"><?= $payment['company_type'] ?></p>
                                </div>
                                <div>
                                    <label class="block text-xs font-medium text-gray-500">Eyalet</label>
                                    <p class="text-sm text-gray-900"><?= $payment['state_code'] ?></p>
                                </div>
                            </div>
                        <?php else: ?>
                            <div class="space-y-3">
                                <div>
                                    <label class="block text-xs font-medium text-gray-500">Paket Adı</label>
                                    <p class="text-sm font-medium text-gray-900"><?= $payment['package_name'] ?></p>
                                </div>
                                <div>
                                    <label class="block text-xs font-medium text-gray-500">Açıklama</label>
                                    <p class="text-sm text-gray-600"><?= $payment['package_description'] ?></p>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>
</div>

<!-- Onaylama Modal -->
<div id="approvalModal" class="fixed inset-0 bg-gray-500 bg-opacity-75 hidden z-50">
    <div class="flex items-center justify-center min-h-screen p-4">
        <div class="bg-white rounded-lg max-w-md w-full p-6">
            <h3 class="text-lg font-semibold mb-4">Ödemeyi Onayla</h3>
            <p class="text-gray-600 mb-6">
                Bu ödemeyi onaylamak istediğinizden emin misiniz? Bu işlem geri alınamaz.
            </p>
            <form id="approvalForm">
                <input type="hidden" name="payment_id" value="<?= $payment_id ?>">
                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700 mb-2">Not (Opsiyonel)</label>
                    <textarea name="note" rows="3" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500"></textarea>
                </div>
                <div class="flex justify-end space-x-3">
                    <button type="button" onclick="closeApprovalModal()" 
                            class="px-4 py-2 border border-gray-300 rounded-lg text-gray-700 hover:bg-gray-50">
                        İptal
                    </button>
                    <button type="submit" 
                            class="px-4 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700">
                        Onayla
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Reddetme Modal -->
<div id="rejectionModal" class="fixed inset-0 bg-gray-500 bg-opacity-75 hidden z-50">
    <div class="flex items-center justify-center min-h-screen p-4">
        <div class="bg-white rounded-lg max-w-md w-full p-6">
            <h3 class="text-lg font-semibold mb-4">Ödemeyi Reddet</h3>
            <p class="text-gray-600 mb-6">
                Bu ödemeyi reddetmek istediğinizden emin misiniz?
            </p>
            <form id="rejectionForm">
                <input type="hidden" name="payment_id" value="<?= $payment_id ?>">
                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700 mb-2">Red Nedeni</label>
                    <textarea name="reason" rows="3" required 
                              class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-red-500"
                              placeholder="Red nedenini belirtin..."></textarea>
                </div>
                <div class="flex justify-end space-x-3">
                    <button type="button" onclick="closeRejectionModal()" 
                            class="px-4 py-2 border border-gray-300 rounded-lg text-gray-700 hover:bg-gray-50">
                        İptal
                    </button>
                    <button type="submit" 
                            class="px-4 py-2 bg-red-600 text-white rounded-lg hover:bg-red-700">
                        Reddet
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function openApprovalModal() {
    document.getElementById('approvalModal').classList.remove('hidden');
}

function closeApprovalModal() {
    document.getElementById('approvalModal').classList.add('hidden');
}

function openRejectionModal() {
    document.getElementById('rejectionModal').classList.remove('hidden');
}

function closeRejectionModal() {
    document.getElementById('rejectionModal').classList.add('hidden');
}

// Onaylama form submit
document.getElementById('approvalForm').addEventListener('submit', async function(e) {
    e.preventDefault();
    
    const formData = new FormData(this);
    formData.append('action', 'approve');
    
    try {
        const response = await fetch('ajax/process_payment.php', {
            method: 'POST',
            body: formData
        });
        
        const result = await response.json();
        
        if (result.success) {
            alert('Ödeme başarıyla onaylandı!');
            window.location.reload();
        } else {
            alert('Hata: ' + result.message);
        }
    } catch (error) {
        alert('Bir hata oluştu: ' + error.message);
    }
});

// Reddetme form submit
document.getElementById('rejectionForm').addEventListener('submit', async function(e) {
    e.preventDefault();
    
    const formData = new FormData(this);
    formData.append('action', 'reject');
    
    try {
        const response = await fetch('ajax/process_payment.php', {
            method: 'POST',
            body: formData
        });
        
        const result = await response.json();
        
        if (result.success) {
            alert('Ödeme reddedildi!');
            window.location.reload();
        } else {
            alert('Hata: ' + result.message);
        }
    } catch (error) {
        alert('Bir hata oluştu: ' + error.message);
    }
});
</script>
</body>
</html>