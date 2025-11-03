<?php
// Veritabanı bağlantısı ve oturum kontrolü
require_once '../includes/db_connect.php';
session_start();

// Admin yetkisi kontrolü ve yönlendirme

// Ticket ID alma
$ticket_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($ticket_id <= 0) {
    header('Location: admin_tickets.php');
    exit;
}

// Ticket bilgilerini getir
$ticket_query = "SELECT st.*, u.first_name, u.last_name, u.email, u.status as user_status
                FROM support_tickets st 
                LEFT JOIN users u ON st.user_id = u.id
                WHERE st.id = ?";

$ticket_stmt = $conn->prepare($ticket_query);
$ticket_stmt->bind_param('i', $ticket_id);
$ticket_stmt->execute();
$ticket_result = $ticket_stmt->get_result();

if ($ticket_result->num_rows === 0) {
    header('Location: admin_tickets.php');
    exit;
}

$ticket = $ticket_result->fetch_assoc();

// Durum etiketleri ve renkleri
$statusColors = [
    'open' => 'bg-green-100 text-green-800',
    'in_progress' => 'bg-blue-100 text-blue-800',
    'closed' => 'bg-gray-100 text-gray-800',
    'answered' => 'bg-purple-100 text-purple-800'
];

$statusLabels = [
    'open' => 'Açık',
    'in_progress' => 'İşlemde',
    'closed' => 'Kapalı',
    'answered' => 'Yanıtlandı'
];

// Öncelik etiketleri ve renkleri
$priorityColors = [
    'low' => 'bg-gray-100 text-gray-800',
    'medium' => 'bg-blue-100 text-blue-800',
    'high' => 'bg-orange-100 text-orange-800'
];

$priorityLabels = [
    'low' => 'Düşük',
    'medium' => 'Orta',
    'high' => 'Yüksek'
];

// Kategori etiketleri
$categoryLabels = [
    'technical' => 'Teknik',
    'billing' => 'Ödeme',
    'account' => 'Hesap',
    'other' => 'Diğer'
];

// Ticket yanıtlarını getir
$replies_query = "SELECT r.*, u.first_name, u.last_name, u.email, u.status as user_status 
                 FROM support_replies r
                 LEFT JOIN users u ON r.user_id = u.id
                 WHERE r.ticket_id = ?
                 ORDER BY r.created_at ASC";

$replies_stmt = $conn->prepare($replies_query);
$replies_stmt->bind_param('i', $ticket_id);
$replies_stmt->execute();
$replies_result = $replies_stmt->get_result();
$replies = $replies_result->fetch_all(MYSQLI_ASSOC);

// Dosya eklerini getir
$attachments_query = "SELECT * FROM support_attachments WHERE ticket_id = ?";
$attachments_stmt = $conn->prepare($attachments_query);
$attachments_stmt->bind_param('i', $ticket_id);
$attachments_stmt->execute();
$ticket_attachments_result = $attachments_stmt->get_result();
$ticket_attachments = $ticket_attachments_result->fetch_all(MYSQLI_ASSOC);

// Yanıt eklentilerini getir
$reply_attachments = [];
foreach ($replies as $reply) {
    $reply_attachments_query = "SELECT * FROM support_attachments WHERE reply_id = ?";
    $reply_attachments_stmt = $conn->prepare($reply_attachments_query);
    $reply_attachments_stmt->bind_param('i', $reply['id']);
    $reply_attachments_stmt->execute();
    $result = $reply_attachments_stmt->get_result();
    $reply_attachments[$reply['id']] = $result->fetch_all(MYSQLI_ASSOC);
}

// Formu işle - Durum Güncelleme
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    $new_status = $_POST['status'];
    $new_priority = $_POST['priority'];
    $new_category = $_POST['category'];
    
    $update_query = "UPDATE support_tickets SET status = ?, priority = ?, category = ?, updated_at = NOW() WHERE id = ?";
    $update_stmt = $conn->prepare($update_query);
    $update_stmt->bind_param('sssi', $new_status, $new_priority, $new_category, $ticket_id);
    
    if ($update_stmt->execute()) {
        // Kapatma işlemi ise closed_at alanını güncelle
        if ($new_status === 'closed') {
            $close_query = "UPDATE support_tickets SET closed_at = NOW() WHERE id = ?";
            $close_stmt = $conn->prepare($close_query);
            $close_stmt->bind_param('i', $ticket_id);
            $close_stmt->execute();
        }
        
        // Yönlendirme ile sayfayı yenile
        header('Location: admin_ticket_detail.php?id=' . $ticket_id . '&updated=true');
        exit;
    }
}

// Formu işle - Yanıt Ekleme
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_reply'])) {
    $reply_message = trim($_POST['reply_message']);
    $admin_id = $_SESSION['user_id']; // Admin user ID
    $is_admin = 1; // Admin yanıtı
    
    if (!empty($reply_message)) {
        // Yanıtı veritabanına ekle
        $add_reply_query = "INSERT INTO support_replies (ticket_id, user_id, message, is_admin, created_at) VALUES (?, ?, ?, ?, NOW())";
        $add_reply_stmt = $conn->prepare($add_reply_query);
        $add_reply_stmt->bind_param('iisi', $ticket_id, $admin_id, $reply_message, $is_admin);
        
        if ($add_reply_stmt->execute()) {
            $reply_id = $conn->insert_id;
            
            // Ticketın durumunu "answered" olarak güncelle
            $update_status_query = "UPDATE support_tickets SET status = 'answered', updated_at = NOW(), last_response_at = NOW() WHERE id = ?";
            $update_status_stmt = $conn->prepare($update_status_query);
            $update_status_stmt->bind_param('i', $ticket_id);
            $update_status_stmt->execute();
            
            // Dosya eklerini işle
            if (isset($_FILES['attachments']) && !empty($_FILES['attachments']['name'][0])) {
                $upload_dir = '../uploads/tickets/';
                
                // Dosya yükleme klasörünün varlığını kontrol et
                if (!file_exists($upload_dir)) {
                    mkdir($upload_dir, 0777, true);
                }
                
                foreach ($_FILES['attachments']['name'] as $key => $name) {
                    if ($_FILES['attachments']['error'][$key] === UPLOAD_ERR_OK) {
                        $tmp_name = $_FILES['attachments']['tmp_name'][$key];
                        $file_type = $_FILES['attachments']['type'][$key];
                        $file_size = $_FILES['attachments']['size'][$key];
                        
                        // Güvenli dosya adı oluştur
                        $file_name = time() . '_' . preg_replace('/[^a-zA-Z0-9._-]/', '', $name);
                        $file_path = $upload_dir . $file_name;
                        
                        if (move_uploaded_file($tmp_name, $file_path)) {
                            // Dosya bilgilerini veritabanına ekle
                            $add_attachment_query = "INSERT INTO support_attachments (ticket_id, reply_id, file_name, file_path, file_type, file_size, created_at) VALUES (?, ?, ?, ?, ?, ?, NOW())";
                            $add_attachment_stmt = $conn->prepare($add_attachment_query);
                            $add_attachment_stmt->bind_param('iisssi', $ticket_id, $reply_id, $name, $file_path, $file_type, $file_size);
                            $add_attachment_stmt->execute();
                        }
                    }
                }
            }
            
            // Yönlendirme ile sayfayı yenile
            header('Location: admin_ticket_detail.php?id=' . $ticket_id . '&replied=true');
            exit;
        }
    }
}

// Sayfa başlığı
$pageTitle = "Destek Talebi #" . $ticket_id;
include "header.php";
?>

<div class="p-6">
    <!-- Navigasyon ve Başlık -->
    <div class="mb-6">
        <div class="flex items-center mb-2">
            <a href="admin_tickets.php" class="text-gray-500 hover:text-gray-700">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor">
                    <path fill-rule="evenodd" d="M12.707 5.293a1 1 0 010 1.414L9.414 10l3.293 3.293a1 1 0 01-1.414 1.414l-4-4a1 1 0 010-1.414l4-4a1 1 0 011.414 0z" clip-rule="evenodd" />
                </svg>
            </a>
            <span class="mx-2 text-gray-400">/</span>
            <h1 class="text-xl font-bold text-gray-800">Destek Talebi #<?php echo $ticket_id; ?></h1>
        </div>
        <h2 class="text-2xl font-bold text-gray-800"><?php echo htmlspecialchars($ticket['subject']); ?></h2>
    </div>
    
    <?php if (isset($_GET['updated']) && $_GET['updated'] === 'true'): ?>
    <div class="mb-4 p-4 bg-green-50 border border-green-200 rounded-lg text-green-800">
        <div class="flex items-center">
            <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 mr-3" viewBox="0 0 20 20" fill="currentColor">
                <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd" />
            </svg>
            <p>Destek talebi başarıyla güncellendi.</p>
        </div>
    </div>
    <?php endif; ?>
    
    <?php if (isset($_GET['replied']) && $_GET['replied'] === 'true'): ?>
    <div class="mb-4 p-4 bg-green-50 border border-green-200 rounded-lg text-green-800">
        <div class="flex items-center">
            <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 mr-3" viewBox="0 0 20 20" fill="currentColor">
                <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd" />
            </svg>
            <p>Yanıtınız başarıyla gönderildi.</p>
        </div>
    </div>
    <?php endif; ?>
    
    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
        <!-- Ana İçerik - Mesajlar -->
        <div class="md:col-span-2">
            <!-- Orijinal Talep -->
            <div class="bg-white rounded-lg border border-gray-200 shadow-sm mb-6 overflow-hidden">
                <div class="px-6 py-4">
                    <div class="flex justify-between items-start mb-4">
                        <div class="flex items-center">
                            <div class="w-10 h-10 rounded-full bg-gray-200 flex items-center justify-center text-gray-600 font-semibold">
                                <?php echo strtoupper(substr($ticket['first_name'], 0, 1) . substr($ticket['last_name'], 0, 1)); ?>
                            </div>
                            <div class="ml-3">
                                <h3 class="text-sm font-medium text-gray-900"><?php echo htmlspecialchars($ticket['first_name'] . ' ' . $ticket['last_name']); ?></h3>
                                <p class="text-xs text-gray-500"><?php echo htmlspecialchars($ticket['email']); ?></p>
                            </div>
                        </div>
                        <div class="text-sm text-gray-500">
                            <?php echo date('d.m.Y H:i', strtotime($ticket['created_at'])); ?>
                        </div>
                    </div>
                    <div class="prose max-w-none text-gray-800">
                        <p><?php echo nl2br(htmlspecialchars($ticket['message'])); ?></p>
                    </div>
                    
                    <?php if (count($ticket_attachments) > 0): ?>
                    <div class="mt-4 pt-4 border-t border-gray-100">
                        <p class="text-sm font-medium text-gray-700 mb-2">Dosya Ekleri (<?php echo count($ticket_attachments); ?>)</p>
                        <div class="space-y-2">
                            <?php foreach ($ticket_attachments as $attachment): ?>
                            <div class="flex items-center p-2 rounded border border-gray-200">
                                <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 text-gray-400 mr-2" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.172 7l-6.586 6.586a2 2 0 102.828 2.828l6.414-6.586a4 4 0 00-5.656-5.656l-6.415 6.585a6 6 0 108.486 8.486L20.5 13" />
                                </svg>
                                <div class="flex-1 min-w-0">
                                    <p class="text-sm font-medium text-gray-900 truncate">
                                        <?php echo htmlspecialchars($attachment['file_name']); ?>
                                    </p>
                                    <p class="text-xs text-gray-500">
                                        <?php echo formatFileSize($attachment['file_size']); ?>
                                    </p>
                                </div>
                                <a href="../app/<?php echo $attachment['file_path']; ?>" download class="ml-2 text-success-600 hover:text-success-800 text-sm font-medium">
                                    İndir
                                </a>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Yanıtlar -->
            <?php if (count($replies) > 0): ?>
            <div class="mb-6">
                <h3 class="text-lg font-medium text-gray-900 mb-4">Yanıtlar (<?php echo count($replies); ?>)</h3>
                <div class="space-y-4">
                    <?php foreach ($replies as $reply): ?>
                    <div class="bg-white rounded-lg border border-gray-200 shadow-sm overflow-hidden <?php echo $reply['is_admin'] ? 'border-l-4 border-l-success-500' : ''; ?>">
                        <div class="px-6 py-4">
                            <div class="flex justify-between items-start mb-4">
                                <div class="flex items-center">
                                    <div class="w-10 h-10 rounded-full <?php echo $reply['is_admin'] ? 'bg-success-100 text-success-800' : 'bg-gray-200 text-gray-600'; ?> flex items-center justify-center font-semibold">
                                        <?php echo strtoupper(substr($reply['first_name'], 0, 1) . substr($reply['last_name'], 0, 1)); ?>
                                    </div>
                                    <div class="ml-3">
                                        <h3 class="text-sm font-medium text-gray-900 flex items-center">
                                            <?php echo htmlspecialchars($reply['first_name'] . ' ' . $reply['last_name']); ?>
                                            <?php if ($reply['is_admin']): ?>
                                            <span class="ml-2 inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-success-100 text-success-800">
                                                Ekip Üyesi
                                            </span>
                                            <?php endif; ?>
                                        </h3>
                                        <p class="text-xs text-gray-500"><?php echo htmlspecialchars($reply['email']); ?></p>
                                    </div>
                                </div>
                                <div class="text-sm text-gray-500">
                                    <?php echo date('d.m.Y H:i', strtotime($reply['created_at'])); ?>
                                </div>
                            </div>
                            <div class="prose max-w-none text-gray-800">
                                <p><?php echo nl2br(htmlspecialchars($reply['message'])); ?></p>
                            </div>
                            
                            <?php if (isset($reply_attachments[$reply['id']]) && count($reply_attachments[$reply['id']]) > 0): ?>
                            <div class="mt-4 pt-4 border-t border-gray-100">
                                <p class="text-sm font-medium text-gray-700 mb-2">Dosya Ekleri (<?php echo count($reply_attachments[$reply['id']]); ?>)</p>
                                <div class="space-y-2">
                                    <?php foreach ($reply_attachments[$reply['id']] as $attachment): ?>
                                    <div class="flex items-center p-2 rounded border border-gray-200">
                                        <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 text-gray-400 mr-2" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.172 7l-6.586 6.586a2 2 0 102.828 2.828l6.414-6.586a4 4 0 00-5.656-5.656l-6.415 6.585a6 6 0 108.486 8.486L20.5 13" />
                                        </svg>
                                        <div class="flex-1 min-w-0">
                                            <p class="text-sm font-medium text-gray-900 truncate">
                                                <?php echo htmlspecialchars($attachment['file_name']); ?>
                                            </p>
                                            <p class="text-xs text-gray-500">
                                                <?php echo formatFileSize($attachment['file_size']); ?>
                                            </p>
                                        </div>
                                        <a href="<?php echo $attachment['file_path']; ?>" download class="ml-2 text-success-600 hover:text-success-800 text-sm font-medium">
                                            İndir
                                        </a>
                                    </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>
            
            <!-- Yanıt Ekle Formu -->
            <?php if ($ticket['status'] !== 'closed'): ?>
            <div class="bg-white rounded-lg border border-gray-200 shadow-sm overflow-hidden">
                <div class="px-6 py-4">
                    <h3 class="text-lg font-medium text-gray-900 mb-4">Yanıt Ekle</h3>
                    <form action="" method="POST" enctype="multipart/form-data">
                        <div class="mb-4">
                            <textarea id="reply_message" name="reply_message" rows="6" class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-success-500 focus:ring-0" placeholder="Yanıtınızı buraya yazın..." required></textarea>
                        </div>
                        <div class="mb-6">
                            <label for="attachments" class="block text-sm font-medium text-gray-700 mb-1">Dosya Ekleri (isteğe bağlı)</label>
                            <input type="file" id="attachments" name="attachments[]" multiple class="w-full text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-sm file:font-semibold file:bg-success-50 file:text-success-700 hover:file:bg-success-100">
                            <p class="mt-1 text-xs text-gray-500">Her bir dosya en fazla 5MB olabilir. İzin verilen formatlar: jpg, jpeg, png, pdf, doc, docx, xls, xlsx.</p>
                        </div>
                        <div class="flex justify-end">
                            <button type="submit" name="add_reply" class="rounded-lg bg-success-500 px-4 py-2 text-sm font-medium text-white hover:bg-success-600 transition">
                                Yanıtı Gönder
                            </button>
                        </div>
                    </form>
                </div>
            </div>
            <?php else: ?>
            <div class="bg-gray-50 border border-gray-200 rounded-lg p-4 text-center text-gray-700">
                <p>Bu destek talebi kapatılmıştır. Yeniden açmak için yan paneldeki "Durum" alanını değiştirebilirsiniz.</p>
            </div>
            <?php endif; ?>
        </div>
        
        <!-- Sağ Panel - Talep Bilgileri -->
        <div class="md:col-span-1">
            <!-- Müşteri Bilgileri -->
            <div class="bg-white rounded-lg border border-gray-200 shadow-sm mb-6 overflow-hidden">
                <div class="px-6 py-4">
                    <h3 class="text-lg font-medium text-gray-900 mb-4">Müşteri Bilgileri</h3>
                    <div class="flex items-center mb-4">
                        <div class="w-12 h-12 rounded-full bg-gray-200 flex items-center justify-center text-gray-600 font-semibold">
                            <?php echo strtoupper(substr($ticket['first_name'], 0, 1) . substr($ticket['last_name'], 0, 1)); ?>
                        </div>
                        <div class="ml-3">
                            <h4 class="text-sm font-medium text-gray-900"><?php echo htmlspecialchars($ticket['first_name'] . ' ' . $ticket['last_name']); ?></h4>
                            <p class="text-xs text-gray-500"><?php echo htmlspecialchars($ticket['email']); ?></p>
                        </div>
                    </div>
                    
                    <div class="border-t border-gray-100 pt-4">
                        <div class="space-y-3">
                            <div class="flex justify-between">
                                <span class="text-sm text-gray-500">Hesap Durumu</span>
                                <span class="text-sm font-medium text-gray-900">
                                    <?php echo $ticket['user_status'] === 'active' ? 'Aktif' : 'Pasif'; ?>
                                </span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-sm text-gray-500">Toplam Talepler</span>
                                <?php
                                // Müşterinin toplam talep sayısını getir
                                $total_tickets_query = "SELECT COUNT(*) as count FROM support_tickets WHERE user_id = ?";
                                $total_tickets_stmt = $conn->prepare($total_tickets_query);
                                $total_tickets_stmt->bind_param('i', $ticket['user_id']);
                                $total_tickets_stmt->execute();
                                $total_tickets_result = $total_tickets_stmt->get_result();
                                $total_tickets = $total_tickets_result->fetch_assoc()['count'];
                                ?>
                                <span class="text-sm font-medium text-gray-900"><?php echo $total_tickets; ?></span>
                            </div>
                        </div>
                    </div>
                    
                    <div class="mt-4">
                        <a href="admin_customer_detail.php?id=<?php echo $ticket['user_id']; ?>" class="inline-flex items-center text-sm text-success-600 hover:text-success-700">
                            <span>Müşteri Detayları</span>
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 ml-1" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                            </svg>
                        </a>
                    </div>
                </div>
            </div>
            
            <!-- Talep Durumu ve Bilgileri -->
            <div class="bg-white rounded-lg border border-gray-200 shadow-sm mb-6 overflow-hidden">
                <div class="px-6 py-4">
                    <h3 class="text-lg font-medium text-gray-900 mb-4">Talep Bilgileri</h3>
                    
                    <form action="" method="POST">
                        <div class="space-y-4">
                            <!-- Durum -->
                            <div>
                                <label for="status" class="block text-sm font-medium text-gray-700 mb-1">Durum</label>
                                <select id="status" name="status" class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-success-500 focus:ring-0">
                                    <?php foreach ($statusLabels as $key => $label): ?>
                                        <option value="<?php echo $key; ?>" <?php echo $ticket['status'] === $key ? 'selected' : ''; ?>>
                                            <?php echo $label; ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <!-- Öncelik -->
                            <div>
                                <label for="priority" class="block text-sm font-medium text-gray-700 mb-1">Öncelik</label>
                                <select id="priority" name="priority" class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-success-500 focus:ring-0">
                                    <?php foreach ($priorityLabels as $key => $label): ?>
                                        <option value="<?php echo $key; ?>" <?php echo $ticket['priority'] === $key ? 'selected' : ''; ?>>
                                            <?php echo $label; ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <!-- Kategori -->
                            <div>
                                <label for="category" class="block text-sm font-medium text-gray-700 mb-1">Kategori</label>
                                <select id="category" name="category" class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-success-500 focus:ring-0">
                                    <?php foreach ($categoryLabels as $key => $label): ?>
                                        <option value="<?php echo $key; ?>" <?php echo $ticket['category'] === $key ? 'selected' : ''; ?>>
                                            <?php echo $label; ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <div class="flex justify-end pt-2">
                                <button type="submit" name="update_status" class="rounded-lg bg-success-500 px-4 py-2 text-sm font-medium text-white hover:bg-success-600 transition">
                                    Güncelle
                                </button>
                            </div>
                        </div>
                    </form>
                    
                    <div class="border-t border-gray-100 mt-6 pt-4">
                        <div class="space-y-3">
                            <div class="flex justify-between">
                                <span class="text-sm text-gray-500">Talep No</span>
                                <span class="text-sm font-medium text-gray-900">#<?php echo $ticket['id']; ?></span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-sm text-gray-500">Oluşturulma Tarihi</span>
                                <span class="text-sm font-medium text-gray-900">
                                    <?php echo date('d.m.Y H:i', strtotime($ticket['created_at'])); ?>
                                </span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-sm text-gray-500">Son Güncelleme</span>
                                <span class="text-sm font-medium text-gray-900">
                                    <?php echo date('d.m.Y H:i', strtotime($ticket['updated_at'])); ?>
                                </span>
                            </div>
                            <?php if (!empty($ticket['last_response_at'])): ?>
                            <div class="flex justify-between">
                                <span class="text-sm text-gray-500">Son Yanıt</span>
                                <span class="text-sm font-medium text-gray-900">
                                    <?php echo date('d.m.Y H:i', strtotime($ticket['last_response_at'])); ?>
                                </span>
                            </div>
                            <?php endif; ?>
                            <?php if (!empty($ticket['closed_at'])): ?>
                            <div class="flex justify-between">
                                <span class="text-sm text-gray-500">Kapanış Tarihi</span>
                                <span class="text-sm font-medium text-gray-900">
                                    <?php echo date('d.m.Y H:i', strtotime($ticket['closed_at'])); ?>
                                </span>
                            </div>
                            <?php endif; ?>
                            <div class="flex justify-between">
                                <span class="text-sm text-gray-500">Şirket ID</span>
                                <span class="text-sm font-medium text-gray-900">
                                    <?php 
                                    if (!empty($ticket['company_id'])) {
                                        echo '<a href="admin_company_detail.php?id=' . $ticket['company_id'] . '" class="text-success-600 hover:text-success-700">' . $ticket['company_id'] . '</a>';
                                    } else {
                                        echo '-';
                                    }
                                    ?>
                                </span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Hızlı İşlemler -->
            <div class="bg-white rounded-lg border border-gray-200 shadow-sm overflow-hidden">
                <div class="px-6 py-4">
                    <h3 class="text-lg font-medium text-gray-900 mb-4">Hızlı İşlemler</h3>
                    <div class="space-y-3">
                        <?php if ($ticket['status'] !== 'closed'): ?>
                        <a href="admin_ticket_detail.php?id=<?php echo $ticket_id; ?>&action=close" onclick="return confirm('Bu talebi kapatmak istediğinize emin misiniz?');" class="flex items-center text-sm text-red-600 hover:text-red-800">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 mr-2" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                            <span>Talebi Kapat</span>
                        </a>
                        <?php else: ?>
                        <a href="admin_ticket_detail.php?id=<?php echo $ticket_id; ?>&action=reopen" class="flex items-center text-sm text-green-600 hover:text-green-800">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 mr-2" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                            </svg>
                            <span>Talebi Yeniden Aç</span>
                        </a>
                        <?php endif; ?>
                        
                        <a href="admin_tickets.php?user_id=<?php echo $ticket['user_id']; ?>" class="flex items-center text-sm text-blue-600 hover:text-blue-800">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 mr-2" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z" />
                            </svg>
                            <span>Müşterinin Tüm Talepleri</span>
                        </a>
                        
                        <a href="mailto:<?php echo $ticket['email']; ?>" class="flex items-center text-sm text-gray-600 hover:text-gray-800">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 mr-2" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                            </svg>
                            <span>E-posta Gönder</span>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php
// Dosya boyutunu formatla
function formatFileSize($bytes) {
    if ($bytes >= 1073741824) {
        return number_format($bytes / 1073741824, 2) . ' GB';
    } elseif ($bytes >= 1048576) {
        return number_format($bytes / 1048576, 2) . ' MB';
    } elseif ($bytes >= 1024) {
        return number_format($bytes / 1024, 2) . ' KB';
    }
    return $bytes . ' B';
}

// Talep Kapatma/Yeniden Açma İşlemleri
if (isset($_GET['action']) && in_array($_GET['action'], ['close', 'reopen'])) {
    $action = $_GET['action'];
    $new_status = $action === 'close' ? 'closed' : 'open';
    
    $action_query = "UPDATE support_tickets SET status = ?, updated_at = NOW()";
    
    // Eğer talep kapatılıyorsa closed_at alanını güncelle
    if ($action === 'close') {
        $action_query .= ", closed_at = NOW()";
    }
    
    $action_query .= " WHERE id = ?";
    
    $action_stmt = $conn->prepare($action_query);
    $action_stmt->bind_param('si', $new_status, $ticket_id);
    
    if ($action_stmt->execute()) {
        $action_message = $action === 'close' ? 'kapatıldı' : 'yeniden açıldı';
        header('Location: admin_ticket_detail.php?id=' . $ticket_id . '&' . $action . '=true');
        exit;
    }
}

include "admin_footer.php";
?>