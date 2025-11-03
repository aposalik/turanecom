<?php
// Veritabanı bağlantısı
require_once '../includes/db_connect.php';
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// Kullanıcı rolüne göre erişim kontrolü
$allowedRoles = ['admin', 'manager', 'dealer'];
if (!in_array($_SESSION['user_role'], $allowedRoles)) {
    // Yetkisiz erişim durumunda hata sayfasına yönlendir
    header("Location: unauthorized.php");
    exit();
}

// Rol bazlı istatistik ve içerik sorguları
switch ($_SESSION['user_role']) {
    case 'admin':
    case 'manager':
        // Tüm istatistikler ve genel dashboard
        $recentRegistrationsQuery = "SELECT cr.id, cr.first_name, cr.last_name, cr.created_at, cd.company_name, cs.status
                               FROM company_registrations cr 
                               LEFT JOIN company_details cd ON cr.id = cd.registration_id
                               LEFT JOIN company_status cs ON cr.id = cs.registration_id
                               ORDER BY cr.created_at DESC 
                               LIMIT 5";
        $recentRegistrations = $conn->query($recentRegistrationsQuery)->fetch_all(MYSQLI_ASSOC);

        // Onay bekleyen belgeleri getir
        $pendingDocumentsQuery = "SELECT cd.id, cd.document_name, cd.document_type, cd.created_at, cr.first_name, cr.last_name, cr.id as registration_id
                                 FROM company_documents cd
                                 JOIN company_registrations cr ON cd.registration_id = cr.id
                                 WHERE cd.status = 'pending'
                                 ORDER BY cd.created_at DESC
                                 LIMIT 5";
        $pendingDocuments = $conn->query($pendingDocumentsQuery)->fetch_all(MYSQLI_ASSOC);

        // Onay bekleyen ödemeleri getir
        $pendingPaymentsQuery = "SELECT cp.id, cp.amount, cp.created_at, cp.payment_method, cr.first_name, cr.last_name, cr.id as registration_id
                                FROM company_payments cp
                                JOIN company_registrations cr ON cp.registration_id = cr.id
                                WHERE cp.status = 'pending'
                                ORDER BY cp.created_at DESC
                                LIMIT 5";
        $pendingPayments = $conn->query($pendingPaymentsQuery)->fetch_all(MYSQLI_ASSOC);

        // İstatistikleri getir
        $totalRegistrationsQuery = "SELECT COUNT(*) as total FROM company_registrations";
        $totalRegistrations = $conn->query($totalRegistrationsQuery)->fetch_assoc()['total'];

        $activeRegistrationsQuery = "SELECT COUNT(*) as total FROM company_registrations WHERE is_completed = 0";
        $activeRegistrations = $conn->query($activeRegistrationsQuery)->fetch_assoc()['total'];

        $totalPaymentsQuery = "SELECT SUM(amount) as total FROM company_payments WHERE status = 'completed'";
        $result = $conn->query($totalPaymentsQuery);
        $totalPayments = $result->fetch_assoc()['total'] ?? 0;

        $totalPostsQuery = "SELECT COUNT(*) as total FROM blog_posts";
        $totalPosts = $conn->query($totalPostsQuery)->fetch_assoc()['total'] ?? 0;

        break;

    case 'dealer':
        // Bayiye atanmış başvuruları getir
        $recentRegistrationsQuery = "SELECT cr.id, cr.first_name, cr.last_name, cr.created_at, cd.company_name, cs.status
                               FROM company_registrations cr 
                               LEFT JOIN company_details cd ON cr.id = cd.registration_id
                               LEFT JOIN company_status cs ON cr.id = cs.registration_id
                               WHERE cr.created_by = ? OR cs.assigned_to = ?
                               ORDER BY cr.created_at DESC 
                               LIMIT 5";
        $stmt = $conn->prepare($recentRegistrationsQuery);
        $stmt->bind_param("ii", $_SESSION['user_id'], $_SESSION['user_id']);
        $stmt->execute();
        $recentRegistrations = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

        // Bayinin kendi belgelerini getir
        $pendingDocumentsQuery = "SELECT cd.id, cd.document_name, cd.document_type, cd.created_at, cr.first_name, cr.last_name, cr.id as registration_id
                                 FROM company_documents cd
                                 JOIN company_registrations cr ON cd.registration_id = cr.id
                                 WHERE cd.status = 'pending' AND (cr.created_by = ? OR cr.user_id = ?)
                                 ORDER BY cd.created_at DESC
                                 LIMIT 5";
        $stmt = $conn->prepare($pendingDocumentsQuery);
        $stmt->bind_param("ii", $_SESSION['user_id'], $_SESSION['user_id']);
        $stmt->execute();
        $pendingDocuments = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

        // Bayinin kendi ödemelerini getir
        $pendingPaymentsQuery = "SELECT cp.id, cp.amount, cp.created_at, cp.payment_method, cr.first_name, cr.last_name, cr.id as registration_id
                                FROM company_payments cp
                                JOIN company_registrations cr ON cp.registration_id = cr.id
                                WHERE cp.status = 'pending' AND (cr.created_by = ? OR cr.user_id = ?)
                                ORDER BY cp.created_at DESC
                                LIMIT 5";
        $stmt = $conn->prepare($pendingPaymentsQuery);
        $stmt->bind_param("ii", $_SESSION['user_id'], $_SESSION['user_id']);
        $stmt->execute();
        $pendingPayments = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

        // Bayi için özel istatistikler
        $totalRegistrationsQuery = "SELECT COUNT(*) as total FROM company_registrations WHERE created_by = ? OR user_id = ?";
        $stmt = $conn->prepare($totalRegistrationsQuery);
        $stmt->bind_param("ii", $_SESSION['user_id'], $_SESSION['user_id']);
        $stmt->execute();
        $totalRegistrations = $stmt->get_result()->fetch_assoc()['total'];

        $activeRegistrationsQuery = "SELECT COUNT(*) as total FROM company_registrations WHERE is_completed = 0 AND (created_by = ? OR user_id = ?)";
        $stmt = $conn->prepare($activeRegistrationsQuery);
        $stmt->bind_param("ii", $_SESSION['user_id'], $_SESSION['user_id']);
        $stmt->execute();
        $activeRegistrations = $stmt->get_result()->fetch_assoc()['total'];

        // Diğer istatistikler boş veya sınırlı
        $totalPayments = 0;
        $totalPosts = 0;
        break;
}

// Ortak değişkenler ve etiketler
$statusColors = [
    'pending' => 'bg-yellow-100 text-yellow-800',
    'payment_required' => 'bg-orange-100 text-orange-800',
    'documents_required' => 'bg-purple-100 text-purple-800',
    'in_progress' => 'bg-blue-100 text-blue-800',
    'completed' => 'bg-green-100 text-green-800',
    'rejected' => 'bg-red-100 text-red-800',
    'cancelled' => 'bg-gray-100 text-gray-800'
];

$statusLabels = [
    'pending' => 'Belge Bekliyor',
    'payment_required' => 'Ödeme Bekliyor',
    'documents_required' => 'Belgeler İnceleniyor',
    'in_progress' => 'İşlemde',
    'completed' => 'Tamamlandı',
    'rejected' => 'Reddedildi',
    'cancelled' => 'İptal Edildi'
];

$docTypeLabels = [
    'identity' => 'Kimlik Belgesi',
    'address_proof' => 'Adres Kanıtı',
    'company_formation' => 'Şirket Kuruluş',
    'tax' => 'Vergi Belgesi',
    'bank_info' => 'Banka Bilgileri',
    'other' => 'Diğer'
];

$pageTitle = "Kontrol Paneli";
include "header.php";
?>

<main class="w-full px-6 pb-6 pt-[40px] sm:pt-[56px] xl:px-12 xl:pb-12">
    <!-- İstatistik Kartları -->
    <div class="mb-6 grid grid-cols-1 gap-6 sm:grid-cols-2 xl:grid-cols-4">
        <!-- Toplam Başvuru Kartı -->
        <div class="rounded-lg border border-bgray-200 bg-white p-6 text-center shadow-lg">
            <div class="mb-4 flex h-16 w-16 flex-col items-center justify-center rounded-full bg-success-50 p-4 mx-auto">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-8 h-8 text-success-500">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M18 7.5v3m0 0v3m0-3h3m-3 0h-3m-2.25-4.125a3.375 3.375 0 1 1-6.75 0 3.375 3.375 0 0 1 6.75 0ZM3 19.235v-.11a6.375 6.375 0 0 1 12.75 0v.109A12.318 12.318 0 0 1 9.374 21c-2.331 0-4.512-.645-6.374-1.766Z" />
                </svg>
            </div>
            <h3 class="text-2xl font-bold text-bgray-900"><?php echo number_format($totalRegistrations); ?></h3>
            <p class="text-sm font-medium text-bgray-600">
                <?php 
                echo $_SESSION['user_role'] === 'dealer' ? 'Benim Başvurularım' : 'Toplam Başvuru'; 
                ?>
            </p>
        </div>
        
        <!-- Aktif Başvuru Kartı -->
        <div class="rounded-lg border border-bgray-200 bg-white p-6 text-center shadow-lg">
            <div class="mb-4 flex h-16 w-16 flex-col items-center justify-center rounded-full bg-blue-50 p-4 mx-auto">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-8 h-8 text-blue-500">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9.594 3.94c.09-.542.56-.94 1.11-.94h2.593c.55 0 1.02.398 1.11.94l.213 1.281c.063.374.313.686.645.87.074.04.147.083.22.127.325.196.72.257 1.075.124l1.217-.456a1.125 1.125 0 0 1 1.37.49l1.296 2.247a1.125 1.125 0 0 1-.26 1.431l-1.003.827c-.293.241-.438.613-.43.992a7.723 7.723 0 0 1 0 .255c-.008.378.137.75.43.991l1.004.827c.424.35.534.955.26 1.43l-1.298 2.247a1.125 1.125 0 0 1-1.369.491l-1.217-.456c-.355-.133-.75-.072-1.076.124a6.47 6.47 0 0 1-.22.128c-.331.183-.581.495-.644.869l-.213 1.281c-.09.543-.56.94-1.11.94h-2.594c-.55 0-1.02-.398-1.11-.94l-.213-1.281c-.062-.374-.312-.686-.644-.87a6.52 6.52 0 0 1-.22-.127c-.325-.196-.72-.257-1.076-.124l-1.217.456a1.125 1.125 0 0 1-1.369-.49l-1.297-2.247a1.125 1.125 0 0 1 .26-1.431l1.004-.827c.292-.24.437-.613.43-.991a6.932 6.932 0 0 1 0-.255c.007-.38-.138-.751-.43-.992l-1.004-.827a1.125 1.125 0 0 1-.26-1.43l1.297-2.247a1.125 1.125 0 0 1 1.37-.491l1.216.456c.356.133.751.072 1.076-.124.072-.044.146-.087.22-.128.332-.183.582-.495.644-.869l.214-1.281Z" />
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                </svg>
            </div>
            <h3 class="text-2xl font-bold text-bgray-900"><?php echo number_format($activeRegistrations); ?></h3>
            <p class="text-sm font-medium text-bgray-600">
                <?php 
                echo $_SESSION['user_role'] === 'dealer' ? 'Devam Eden Başvurularım' : 'Aktif Başvuru'; 
                ?>
            </p>
        </div>
        
        <?php if ($_SESSION['user_role'] !== 'dealer'): ?>
        <!-- Toplam Ödeme Kartı -->
        <div class="rounded-lg border border-bgray-200 bg-white p-6 text-center shadow-lg">
            <div class="mb-4 flex h-16 w-16 flex-col items-center justify-center rounded-full bg-green-50 p-4 mx-auto">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke=""currentColor" class="w-8 h-8 text-green-500">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 18.75a60.07 60.07 0 0 1 15.797 2.101c.727.198 1.453-.342 1.453-1.096V18.75M3.75 4.5v.75A.75.75 0 0 1 3 6h-.75m0 0v-.375c0-.621.504-1.125 1.125-1.125H20.25M2.25 6v9m18-10.5v.75c0 .414.336.75.75.75h.75m-1.5-1.5h.375c.621 0 1.125.504 1.125 1.125v9.75c0 .621-.504 1.125-1.125 1.125h-.375m1.5-1.5H21a.75.75 0 0 0-.75.75v.75m0 0H3.75m0 0h-.375a1.125 1.125 0 0 1-1.125-1.125V15m1.5 1.5v-.75A.75.75 0 0 0 3 15h-.75M15 10.5a3 3 0 1 1-6 0 3 3 0 0 1 6 0Zm3 0h.008v.008H18V10.5Zm-12 0h.008v.008H6V10.5Z" />
                </svg>
            </div>
            <h3 class="text-2xl font-bold text-bgray-900">$<?php echo number_format($totalPayments, 2); ?></h3>
            <p class="text-sm font-medium text-bgray-600">Toplam Ödeme</p>
        </div>
        
        <!-- Blog Yazısı Kartı -->
        <div class="rounded-lg border border-bgray-200 bg-white p-6 text-center shadow-lg">
            <div class="mb-4 flex h-16 w-16 flex-col items-center justify-center rounded-full bg-purple-50 p-4 mx-auto">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-8 h-8 text-purple-500">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 7.5h1.5m-1.5 3h1.5m-7.5 3h7.5m-7.5 3h7.5m3-9h3.375c.621 0 1.125.504 1.125 1.125V18a2.25 2.25 0 0 1-2.25 2.25M16.5 7.5V18a2.25 2.25 0 0 0 2.25 2.25M16.5 7.5V4.875c0-.621-.504-1.125-1.125-1.125H4.125C3.504 3.75 3 4.254 3 4.875V18a2.25 2.25 0 0 0 2.25 2.25h13.5M6 7.5h3v3H6v-3Z" />
                </svg>
            </div>
            <h3 class="text-2xl font-bold text-bgray-900"><?php echo number_format($totalPosts); ?></h3>
            <p class="text-sm font-medium text-bgray-600">Blog Yazısı</p>
        </div>
        <?php endif; ?>
    </div>
    
    <!-- Ana İçerik Bölümü -->
    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
        <!-- Son Başvurular -->
        <div class="lg:col-span-2">
            <div class="rounded-lg border border-bgray-200 bg-white p-6 shadow-lg">
                <div class="flex items-center justify-between border-b border-bgray-200 pb-4">
                    <h4 class="text-lg font-semibold text-bgray-900">
                        <?php 
                        echo $_SESSION['user_role'] === 'dealer' ? 'Son Başvurularım' : 'Son Başvurular'; 
                        ?>
                    </h4>
                    <a href="admin_orders.php" class="text-sm font-medium text-success-500 hover:underline">Tümünü Gör</a>
                </div>
                
                <div class="max-w-full overflow-x-auto">
                    <?php if (count($recentRegistrations) > 0): ?>
                    <table class="w-full table-auto">
                        <thead>
                            <tr class="border-b border-bgray-300">
                                <th class="pb-3 pt-5 text-left text-xs font-medium text-bgray-500">ID</th>
                                <th class="pb-3 pt-5 text-left text-xs font-medium text-bgray-500">İsim</th>
                                <th class="pb-3 pt-5 text-left text-xs font-medium text-bgray-500">Şirket</th>
                                <th class="pb-3 pt-5 text-left text-xs font-medium text-bgray-500">Tarih</th>
                                <th class="pb-3 pt-5 text-left text-xs font-medium text-bgray-500">Durum</th>
                                <th class="pb-3 pt-5 text-left text-xs font-medium text-bgray-500">İşlem</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recentRegistrations as $registration): ?>
                            <tr class="border-b border-bgray-300 last:border-b-0">
                                <td class="py-3 text-sm font-medium text-bgray-900">#<?php echo $registration['id']; ?></td>
                                <td class="py-3 text-sm text-bgray-900">
                                    <?php echo htmlspecialchars($registration['first_name'] . ' ' . $registration['last_name']); ?>
                                </td>
                                <td class="py-3 text-sm text-bgray-900">
                                    <?php echo !empty($registration['company_name']) ? htmlspecialchars($registration['company_name']) : '—'; ?>
                                </td>
                                <td class="py-3 text-sm text-bgray-900">
                                    <?php echo date('d.m.Y', strtotime($registration['created_at'])); ?>
                                </td>
                                <td class="py-3">
                                    <?php
                                    $status = $registration['status'] ?? 'pending';
                                    $statusClass = $statusColors[$status] ?? 'bg-gray-100 text-gray-800';
                                    $statusLabel = $statusLabels[$status] ?? 'Beklemede';
                                    ?>
                                    <span class="inline-block whitespace-nowrap rounded-full px-2 py-1 text-xs font-medium <?php echo $statusClass; ?>">
                                        <?php echo $statusLabel; ?>
                                    </span>
                                </td>
                                <td class="py-3">
                                    <a href="admin_order_detail.php?id=<?php echo $registration['id']; ?>" class="text-sm font-medium text-success-500 hover:underline">
                                        Detay
                                    </a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                    <?php else: ?>
                    <div class="my-6 text-center text-bgray-500">
                        <p>
                            <?php 
                            echo $_SESSION['user_role'] === 'dealer' 
                                ? 'Henüz bir başvurunuz bulunmamaktadır.' 
                                : 'Henüz başvuru bulunmamaktadır.'; 
                            ?>
                        </p>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        
        <!-- Bekleyen İşlemler -->
        <div class="lg:col-span-1">
            <!-- Onay Bekleyen Belgeler -->
            <div class="mb-6 rounded-lg border border-bgray-200 bg-white p-6 shadow-lg">
                <div class="mb-4 flex items-center justify-between border-b border-bgray-200 pb-4">
                    <h4 class="text-lg font-semibold text-bgray-900">
                        <?php 
                        echo $_SESSION['user_role'] === 'dealer' 
                            ? 'Onay Bekleyen Belgelerim' 
                            : 'Onay Bekleyen Belgeler'; 
                        ?>
                    </h4>
                    <span class="flex h-6 w-6 items-center justify-center rounded-full bg-red-50 text-xs font-medium text-red-500">
                        <?php 
                        echo count($pendingDocuments);
                        ?>
                    </span>
                </div>
                
                <?php if (count($pendingDocuments) > 0): ?>
                <div class="space-y-4">
                    <?php foreach ($pendingDocuments as $document): ?>
                    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-bgray-200 pb-3 last:border-b-0 last:pb-0">
                        <div>
                            <h5 class="text-sm font-medium text-bgray-900">
                                <?php echo htmlspecialchars($document['document_name']); ?>
                            </h5>
                            <p class="text-xs text-bgray-600">
                                <?php 
                                $documentType = isset($docTypeLabels[$document['document_type']]) ? 
                                    $docTypeLabels[$document['document_type']] : 
                                    ucfirst($document['document_type']); 
                                echo $documentType . ' - ' . 
                                    htmlspecialchars($document['first_name'] . ' ' . $document['last_name']);
                                ?>
                            </p>
                            <p class="text-xs text-bgray-500">
                                <?php echo date('d.m.Y H:i', strtotime($document['created_at'])); ?>
                            </p>
                        </div>
                        <a href="admin_order_detail.php?id=<?php echo $document['registration_id']; ?>" class="whitespace-nowrap rounded-md bg-success-50 px-3 py-1 text-xs font-medium text-success-500 hover:bg-success-100 transition">
                            İncele
                        </a>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php else: ?>
                <div class="my-6 text-center text-bgray-500">
                    <p>
                        <?php 
                        echo $_SESSION['user_role'] === 'dealer' 
                            ? 'Onay bekleyen belgeniz bulunmamaktadır.' 
                            : 'Onay bekleyen belge bulunmamaktadır.'; 
                        ?>
                    </p>
                </div>
                <?php endif; ?>
            </div>
            
            <!-- Onay Bekleyen Ödemeler -->
            <div class="rounded-lg border border-bgray-200 bg-white p-6 shadow-lg">
                <div class="mb-4 flex items-center justify-between border-b border-bgray-200 pb-4">
                    <h4 class="text-lg font-semibold text-bgray-900">
                        <?php 
                        echo $_SESSION['user_role'] === 'dealer' 
                            ? 'Onay Bekleyen Ödemelerim' 
                            : 'Onay Bekleyen Ödemeler'; 
                        ?>
                    </h4>
                    <span class="flex h-6 w-6 items-center justify-center rounded-full bg-yellow-50 text-xs font-medium text-yellow-500">
                        <?php echo count($pendingPayments); ?>
                    </span>
                </div>
                
                <?php if (count($pendingPayments) > 0): ?>
                <div class="space-y-4">
                    <?php foreach ($pendingPayments as $payment): ?>
                    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-bgray-200 pb-3 last:border-b-0 last:pb-0">
                        <div>
                            <h5 class="text-sm font-medium text-bgray-900">
                                $<?php echo number_format($payment['amount'], 2); ?>
                            </h5>
                            <p class="text-xs text-bgray-600">
                                <?php 
                                $paymentMethod = $payment['payment_method'] === 'credit_card' ? 'Kredi Kartı' : 
                                    ($payment['payment_method'] === 'bank_transfer' ? 'Banka Transferi' : ucfirst($payment['payment_method']));
                                echo $paymentMethod . ' - ' . 
                                    htmlspecialchars($payment['first_name'] . ' ' . $payment['last_name']);
                                ?>
                            </p>
                            <p class="text-xs text-bgray-500">
                                <?php echo date('d.m.Y H:i', strtotime($payment['created_at'])); ?>
                            </p>
                        </div>
                        <a href="admin_order_detail.php?id=<?php echo $payment['registration_id']; ?>" class="whitespace-nowrap rounded-md bg-success-50 px-3 py-1 text-xs font-medium text-success-500 hover:bg-success-100 transition">
                            İncele
                        </a>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php else: ?>
                <div class="my-6 text-center text-bgray-500">
                    <p>
                        <?php 
                        echo $_SESSION['user_role'] === 'dealer' 
                            ? 'Onay bekleyen ödemeniz bulunmamaktadır.' 
                            : 'Onay bekleyen ödeme bulunmamaktadır.'; 
                        ?>
                    </p>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</main>

<?php include "admin_footer.php"; ?>