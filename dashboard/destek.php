<?php
// Veritabanı bağlantısı ve oturum kontrolü
require_once '../includes/db_connect.php';
session_start();


// Oturum kontrolü
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// Kullanıcı bilgilerini al
$user_id = $_SESSION['user_id'];
$user_name = $_SESSION['user_name'];
$user_role = $_SESSION['user_role'];

// Kullanıcı bilgilerini veritabanından güncelle
$query = "SELECT * FROM users WHERE id = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();

// Şirket seçimi ve session yönetimi
// Şirket ID'si kontrol edilip, session'a kaydedilir
if (isset($_GET['company_id']) && is_numeric($_GET['company_id'])) {
    $_SESSION['selected_company_id'] = $_GET['company_id'];
    
    // Seçilen şirketin detaylarını al ve session'a kaydet
    $selectedCompanyQuery = "SELECT cr.id, cr.first_name, cr.last_name, cd.company_name, cd.company_type, cd.state, 
                           cs.status as application_status, cs.current_step, cs.estimated_completion, cs.notes
                           FROM company_registrations cr 
                           LEFT JOIN company_details cd ON cr.id = cd.registration_id
                           LEFT JOIN company_status cs ON cr.id = cs.registration_id
                           WHERE cr.id = ? AND cr.user_id = ?";
    
    $selectedCompanyStmt = $conn->prepare($selectedCompanyQuery);
    $selectedCompanyStmt->bind_param("ii", $_GET['company_id'], $_SESSION['user_id']);
    $selectedCompanyStmt->execute();
    $selectedCompanyResult = $selectedCompanyStmt->get_result();
    
    if ($selectedCompanyResult->num_rows > 0) {
        $_SESSION['selected_company'] = $selectedCompanyResult->fetch_assoc();
    }
    
    // Şu anki URL'den company_id parametresini kaldırıp yönlendirme yap
    $redirectUrl = strtok($_SERVER["REQUEST_URI"], '?');
    header("Location: $redirectUrl");
    exit();
}
// Kullanıcı bilgilerini al
$user_id = $_SESSION['user_id'];

// Şirket listesini al
$companiesQuery = "SELECT cr.id, COALESCE(cd.company_name, CONCAT(cr.first_name, ' ', cr.last_name)) as name, cd.company_type, cd.state 
                 FROM company_registrations cr 
                 LEFT JOIN company_details cd ON cr.id = cd.registration_id 
                 WHERE cr.user_id = ?";

$companiesStmt = $conn->prepare($companiesQuery);
$companiesStmt->bind_param("i", $user_id);
$companiesStmt->execute();
$companiesResult = $companiesStmt->get_result();
$companies = [];

while ($row = $companiesResult->fetch_assoc()) {
    $companies[] = $row;
}

// Yeni destek talebi oluşturma işlemi
$ticketError = '';
$ticketSuccess = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_ticket'])) {
    $subject = trim($_POST['subject']);
    $message = trim($_POST['message']);
    $category = $_POST['category'];
    $priority = $_POST['priority'];
    $company_id = !empty($_POST['company_id']) ? (int)$_POST['company_id'] : null;
    
    // Validasyon
    if (empty($subject) || empty($message)) {
        $ticketError = "Konu ve mesaj alanları doldurulmalıdır.";
    } else {
        // Destek talebi oluştur
        $insertQuery = "INSERT INTO support_tickets 
                       (user_id, company_id, subject, message, status, priority, category) 
                       VALUES (?, ?, ?, ?, 'open', ?, ?)";
        
        $insertStmt = $conn->prepare($insertQuery);
        $insertStmt->bind_param("iissss", $user_id, $company_id, $subject, $message, $priority, $category);
        
        if ($insertStmt->execute()) {
            $ticket_id = $conn->insert_id;
            
            // Dosya yükleme işlemi
            if (!empty($_FILES['attachment']['name'])) {
                $targetDir = "uploads/support/";
                
                // Klasör yoksa oluştur
                if (!file_exists($targetDir)) {
                    mkdir($targetDir, 0777, true);
                }
                
                $fileName = basename($_FILES["attachment"]["name"]);
                $targetFilePath = $targetDir . $fileName;
                $fileType = pathinfo($targetFilePath, PATHINFO_EXTENSION);
                
                // Dosya türünü kontrol et (sadece belirli dosya türlerine izin ver)
                $allowTypes = array('jpg', 'png', 'jpeg', 'gif', 'pdf', 'doc', 'docx', 'zip', 'txt');
                if (in_array($fileType, $allowTypes)) {
                    // Dosyayı yükle
                    if (move_uploaded_file($_FILES["attachment"]["tmp_name"], $targetFilePath)) {
                        // Dosya bilgilerini veritabanına kaydet
                        $fileInsertQuery = "INSERT INTO support_attachments 
                                          (ticket_id, file_name, file_path, file_type, file_size) 
                                          VALUES (?, ?, ?, ?, ?)";
                        
                        $fileSize = $_FILES["attachment"]["size"];
                        
                        $fileInsertStmt = $conn->prepare($fileInsertQuery);
                        $fileInsertStmt->bind_param("isssi", $ticket_id, $fileName, $targetFilePath, $fileType, $fileSize);
                        $fileInsertStmt->execute();
                    }
                }
            }
            
            $ticketSuccess = "Destek talebiniz başarıyla oluşturuldu. Takip numarası: #" . $ticket_id;
            
            // Formu temizle - sayfayı yönlendir
            header("Location: destek.php?success=1&ticket_id=" . $ticket_id);
            exit();
        } else {
            $ticketError = "Destek talebi oluşturulurken bir hata oluştu. Lütfen tekrar deneyin.";
        }
    }
}

// Destek talebine cevap verildiğinde
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reply_ticket'])) {
    $ticket_id = (int)$_POST['ticket_id'];
    $reply_message = trim($_POST['reply_message']);
    
    if (empty($reply_message)) {
        $ticketError = "Cevap mesajı boş olamaz.";
    } else {
        // Cevabı ekle
        $replyQuery = "INSERT INTO support_replies 
                      (ticket_id, user_id, message, is_admin) 
                      VALUES (?, ?, ?, 0)";
        
        $replyStmt = $conn->prepare($replyQuery);
        $replyStmt->bind_param("iis", $ticket_id, $user_id, $reply_message);
        
        if ($replyStmt->execute()) {
            // Destek talebi durumunu güncelle
            $updateTicketQuery = "UPDATE support_tickets 
                                 SET status = 'open', last_response_at = NOW() 
                                 WHERE id = ?";
            
            $updateStmt = $conn->prepare($updateTicketQuery);
            $updateStmt->bind_param("i", $ticket_id);
            $updateStmt->execute();
            
            // Dosya yükleme işlemi
            if (!empty($_FILES['reply_attachment']['name'])) {
                $targetDir = "uploads/support/";
                
                // Klasör yoksa oluştur
                if (!file_exists($targetDir)) {
                    mkdir($targetDir, 0777, true);
                }
                
                $fileName = basename($_FILES["reply_attachment"]["name"]);
                $targetFilePath = $targetDir . $fileName;
                $fileType = pathinfo($targetFilePath, PATHINFO_EXTENSION);
                
                // Dosya türünü kontrol et (sadece belirli dosya türlerine izin ver)
                $allowTypes = array('jpg', 'png', 'jpeg', 'gif', 'pdf', 'doc', 'docx', 'zip', 'txt');
                if (in_array($fileType, $allowTypes)) {
                    // Dosyayı yükle
                    if (move_uploaded_file($_FILES["reply_attachment"]["tmp_name"], $targetFilePath)) {
                        // Dosya bilgilerini veritabanına kaydet
                        $reply_id = $conn->insert_id;
                        $fileInsertQuery = "INSERT INTO support_attachments 
                                          (ticket_id, reply_id, file_name, file_path, file_type, file_size) 
                                          VALUES (?, ?, ?, ?, ?, ?)";
                        
                        $fileSize = $_FILES["reply_attachment"]["size"];
                        
                        $fileInsertStmt = $conn->prepare($fileInsertQuery);
                        $fileInsertStmt->bind_param("iisssi", $ticket_id, $reply_id, $fileName, $targetFilePath, $fileType, $fileSize);
                        $fileInsertStmt->execute();
                    }
                }
            }
            
            $ticketSuccess = "Cevabınız başarıyla gönderildi.";
            
            // Formu temizle - sayfayı yönlendir
            header("Location: destek.php?view=" . $ticket_id . "&reply_success=1");
            exit();
        } else {
            $ticketError = "Cevap gönderilirken bir hata oluştu. Lütfen tekrar deneyin.";
        }
    }
}

// Aktif destek taleplerini al
$activeTicketsQuery = "SELECT st.id, st.subject, st.status, st.priority, st.category, 
                      st.created_at, st.last_response_at, st.updated_at,
                      COALESCE(cd.company_name, 'Genel') as company_name
                      FROM support_tickets st
                      LEFT JOIN company_registrations cr ON st.company_id = cr.id
                      LEFT JOIN company_details cd ON cr.id = cd.registration_id
                      WHERE st.user_id = ? AND st.status != 'closed'
                      ORDER BY 
                        CASE 
                            WHEN st.status = 'answered' THEN 1
                            WHEN st.status = 'open' THEN 2
                            WHEN st.status = 'in_progress' THEN 3
                            ELSE 4
                        END,
                        st.created_at DESC";

$activeTicketsStmt = $conn->prepare($activeTicketsQuery);
$activeTicketsStmt->bind_param("i", $user_id);
$activeTicketsStmt->execute();
$activeTicketsResult = $activeTicketsStmt->get_result();
$activeTickets = [];

while ($row = $activeTicketsResult->fetch_assoc()) {
    $activeTickets[] = $row;
}

// Tamamlanan destek taleplerini al
$closedTicketsQuery = "SELECT st.id, st.subject, st.status, st.priority, st.category, 
                      st.created_at, st.closed_at, 
                      COALESCE(cd.company_name, 'Genel') as company_name
                      FROM support_tickets st
                      LEFT JOIN company_registrations cr ON st.company_id = cr.id
                      LEFT JOIN company_details cd ON cr.id = cd.registration_id
                      WHERE st.user_id = ? AND st.status = 'closed'
                      ORDER BY st.closed_at DESC
                      LIMIT 10";

$closedTicketsStmt = $conn->prepare($closedTicketsQuery);
$closedTicketsStmt->bind_param("i", $user_id);
$closedTicketsStmt->execute();
$closedTicketsResult = $closedTicketsStmt->get_result();
$closedTickets = [];

while ($row = $closedTicketsResult->fetch_assoc()) {
    $closedTickets[] = $row;
}

// Belirli bir destek talebi görüntüleniyor mu kontrol et
$viewTicket = false;
$ticketDetails = null;
$ticketReplies = [];

if (isset($_GET['view']) && is_numeric($_GET['view'])) {
    $ticket_id = (int)$_GET['view'];
    
    // Destek talebi detaylarını al
    $ticketQuery = "SELECT st.*, 
                   COALESCE(cd.company_name, 'Genel') as company_name,
                   u.first_name, u.last_name, u.email
                   FROM support_tickets st
                   LEFT JOIN company_registrations cr ON st.company_id = cr.id
                   LEFT JOIN company_details cd ON cr.id = cd.registration_id
                   JOIN users u ON st.user_id = u.id
                   WHERE st.id = ? AND st.user_id = ?";
    
    $ticketStmt = $conn->prepare($ticketQuery);
    $ticketStmt->bind_param("ii", $ticket_id, $user_id);
    $ticketStmt->execute();
    $ticketResult = $ticketStmt->get_result();
    
    if ($ticketResult->num_rows > 0) {
        $viewTicket = true;
        $ticketDetails = $ticketResult->fetch_assoc();
        
        // Destek talebi eklerini al
        $attachmentsQuery = "SELECT * FROM support_attachments WHERE ticket_id = ? AND reply_id IS NULL";
        $attachmentsStmt = $conn->prepare($attachmentsQuery);
        $attachmentsStmt->bind_param("i", $ticket_id);
        $attachmentsStmt->execute();
        $attachmentsResult = $attachmentsStmt->get_result();
        $ticketDetails['attachments'] = [];
        
        while ($attachment = $attachmentsResult->fetch_assoc()) {
            $ticketDetails['attachments'][] = $attachment;
        }
        
        // Destek talebi cevaplarını al
        $repliesQuery = "SELECT sr.*, 
                        u.first_name, u.last_name, u.email, u.role
                        FROM support_replies sr
                        JOIN users u ON sr.user_id = u.id
                        WHERE sr.ticket_id = ?
                        ORDER BY sr.created_at ASC";
        
        $repliesStmt = $conn->prepare($repliesQuery);
        $repliesStmt->bind_param("i", $ticket_id);
        $repliesStmt->execute();
        $repliesResult = $repliesStmt->get_result();
        
        while ($reply = $repliesResult->fetch_assoc()) {
            // Cevap eklerini al
            $replyAttachmentsQuery = "SELECT * FROM support_attachments WHERE reply_id = ?";
            $replyAttachmentsStmt = $conn->prepare($replyAttachmentsQuery);
            $replyAttachmentsStmt->bind_param("i", $reply['id']);
            $replyAttachmentsStmt->execute();
            $replyAttachmentsResult = $replyAttachmentsStmt->get_result();
            $reply['attachments'] = [];
            
            while ($attachment = $replyAttachmentsResult->fetch_assoc()) {
                $reply['attachments'][] = $attachment;
            }
            
            $ticketReplies[] = $reply;
        }
    }
}

// Sayfa başlığı
$pageTitle = 'Destek Taleplerim';

include "header.php";
?>

<main class="w-full px-6 pb-6 pt-[100px] sm:pt-[156px] xl:px-12 xl:pb-12">
    <div class="2xl:flex 2xl:space-x-[48px]">
        <div class="w-full">
            <!-- Başlık ve Butonlar -->
            <div class="mb-6 flex flex-wrap items-center justify-between gap-4">
                <h2 class="text-2xl font-bold text-bgray-900 dark:text-white">Destek Taleplerim</h2>
                
                <?php if (!$viewTicket): ?>
                <button data-modal="createTicketModal" class="modal-open flex items-center justify-center gap-2.5 rounded-lg bg-success-500 py-3 px-6 text-white hover:bg-success-600 transition duration-300">
                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <line x1="12" y1="5" x2="12" y2="19"></line>
                        <line x1="5" y1="12" x2="19" y2="12"></line>
                    </svg>
                    <span class="text-sm font-semibold">Yeni Destek Talebi</span>
                </button>
                <?php else: ?>
                <a href="destek.php" class="flex items-center justify-center gap-2.5 rounded-lg bg-bgray-50 py-3 px-6 text-bgray-900 hover:bg-bgray-100 dark:bg-darkblack-500 dark:text-white dark:hover:bg-darkblack-400 transition duration-300">
                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <line x1="19" y1="12" x2="5" y2="12"></line>
                        <polyline points="12 19 5 12 12 5"></polyline>
                    </svg>
                    <span class="text-sm font-semibold">Tüm Talepler</span>
                </a>
                <?php endif; ?>
            </div>
            
            <?php if (isset($_GET['success']) && $_GET['success'] == 1): ?>
            <div class="mb-6 rounded-lg bg-success-50 p-4 text-success-500">
                <div class="flex items-center gap-2">
                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
                        <polyline points="22 4 12 14.01 9 11.01"></polyline>
                    </svg>
                    <span class="text-sm font-medium">Destek talebiniz başarıyla oluşturuldu. Takip numarası: #<?php echo $_GET['ticket_id']; ?></span>
                </div>
            </div>
            <?php endif; ?>
            
            <?php if (isset($_GET['reply_success']) && $_GET['reply_success'] == 1): ?>
            <div class="mb-6 rounded-lg bg-success-50 p-4 text-success-500">
                <div class="flex items-center gap-2">
                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
                        <polyline points="22 4 12 14.01 9 11.01"></polyline>
                    </svg>
                    <span class="text-sm font-medium">Cevabınız başarıyla gönderildi.</span>
                </div>
            </div>
            <?php endif; ?>
            
            <?php if (!empty($ticketError)): ?>
            <div class="mb-6 rounded-lg bg-red-50 p-4 text-red-500">
                <div class="flex items-center gap-2">
                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="12" cy="12" r="10"></circle>
                        <line x1="12" y1="8" x2="12" y2="12"></line>
                        <line x1="12" y1="16" x2="12.01" y2="16"></line>
                    </svg>
                    <span class="text-sm font-medium"><?php echo $ticketError; ?></span>
                </div>
            </div>
            <?php endif; ?>
            
            <?php if ($viewTicket && $ticketDetails): ?>
            <!-- Destek Talebi Detayı -->
            <div class="mb-6">
                <div class="rounded-lg bg-white p-6 shadow-sm dark:bg-darkblack-600">
                    <div class="mb-6 flex flex-wrap items-center justify-between gap-4 border-b border-bgray-300 pb-6 dark:border-darkblack-400">
                        <div>
                            <h3 class="text-xl font-bold text-bgray-900 dark:text-white">
                                #<?php echo $ticketDetails['id']; ?> - <?php echo htmlspecialchars($ticketDetails['subject']); ?>
                            </h3>
                            <p class="mt-1 text-sm font-medium text-bgray-600 dark:text-bgray-50">
                                <?php echo date('d.m.Y H:i', strtotime($ticketDetails['created_at'])); ?> tarihinde oluşturuldu
                            </p>
                        </div>
                        <div class="flex items-center gap-3">
                            <?php
                            // Durum etiketi
                            $statusLabels = [
                                'open' => ['text' => 'Açık', 'class' => 'text-blue-500 bg-blue-50'],
                                'in_progress' => ['text' => 'İşleniyor', 'class' => 'text-yellow-500 bg-yellow-50'],
                                'answered' => ['text' => 'Cevaplandı', 'class' => 'text-purple-500 bg-purple-50'],
                                'closed' => ['text' => 'Kapalı', 'class' => 'text-red-500 bg-red-50']
                            ];
                            
                            $priorityLabels = [
                                'low' => ['text' => 'Düşük', 'class' => 'text-green-500 bg-green-50'],
                                'medium' => ['text' => 'Orta', 'class' => 'text-yellow-500 bg-yellow-50'],
                                'high' => ['text' => 'Yüksek', 'class' => 'text-red-500 bg-red-50']
                            ];
                            
                            $categoryLabels = [
                                'technical' => 'Teknik Destek',
                                'billing' => 'Ödeme/Fatura',
                                'account' => 'Hesap İşlemleri',
                                'other' => 'Diğer'
                            ];
                            
                            $statusInfo = $statusLabels[$ticketDetails['status']] ?? ['text' => ucfirst($ticketDetails['status']), 'class' => 'text-gray-500 bg-gray-50'];
                            $priorityInfo = $priorityLabels[$ticketDetails['priority']] ?? ['text' => ucfirst($ticketDetails['priority']), 'class' => 'text-gray-500 bg-gray-50'];
                            ?>
                            <span class="inline-block rounded-full px-3 py-1 text-xs font-medium <?php echo $statusInfo['class']; ?>">
                                <?php echo $statusInfo['text']; ?>
                            </span>
                            <span class="inline-block rounded-full px-3 py-1 text-xs font-medium <?php echo $priorityInfo['class']; ?>">
                                <?php echo $priorityInfo['text']; ?>
                            </span>
                        </div>
                    </div>
                    
                    <div class="mb-6">
                        <div class="mb-4 flex items-start gap-4">
                            <div class="flex-shrink-0">
                                <div class="flex h-10 w-10 items-center justify-center rounded-full bg-blue-100 text-blue-600">
                                    <span class="font-bold"><?php echo substr($ticketDetails['first_name'], 0, 1) . substr($ticketDetails['last_name'], 0, 1); ?></span>
                                </div>
                            </div>
                            <div class="flex-grow">
                                <div class="mb-1 flex items-center justify-between">
                                    <h4 class="text-base font-semibold text-bgray-900 dark:text-white">
                                        <?php echo htmlspecialchars($ticketDetails['first_name'] . ' ' . $ticketDetails['last_name']); ?>
                                    </h4>
                                    <span class="text-xs text-bgray-500 dark:text-bgray-400">
                                        <?php echo date('d.m.Y H:i', strtotime($ticketDetails['created_at'])); ?>
                                    </span>
                                </div>
                                <div class="rounded-lg bg-bgray-50 p-4 dark:bg-darkblack-500">
                                    <p class="text-sm text-bgray-600 dark:text-bgray-50 whitespace-pre-wrap">
                                        <?php echo nl2br(htmlspecialchars($ticketDetails['message'])); ?>
                                    </p>
                                    
                                    <?php if (!empty($ticketDetails['attachments'])): ?>
                                    <div class="mt-4 border-t border-dashed border-bgray-300 pt-4 dark:border-darkblack-400">
                                        <p class="mb-2 text-xs font-medium text-bgray-500 dark:text-bgray-400">Ekler:</p>
                                        <div class="flex flex-wrap gap-2">
                                            <?php foreach ($ticketDetails['attachments'] as $attachment): ?>
                                            <a href="<?php echo $attachment['file_path']; ?>" target="_blank" class="inline-flex items-center gap-1 rounded-md bg-white px-2 py-1 text-xs text-bgray-600 shadow-sm transition hover:bg-bgray-50 dark:bg-darkblack-600 dark:text-bgray-200 dark:hover:bg-darkblack-500">
                                                <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                                <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
                                                    <polyline points="7 10 12 15 17 10"></polyline>
                                                    <line x1="12" y1="15" x2="12" y2="3"></line>
                                                </svg>
                                                <?php echo htmlspecialchars($attachment['file_name']); ?>
                                            </a>
                                            <?php endforeach; ?>
                                        </div>
                                    </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Cevaplar -->
                        <?php foreach ($ticketReplies as $reply): ?>
                        <div class="mb-4 flex items-start gap-4 <?php echo $reply['is_admin'] ? 'flex-row-reverse' : ''; ?>">
                            <div class="flex-shrink-0">
                                <div class="flex h-10 w-10 items-center justify-center rounded-full <?php echo $reply['is_admin'] ? 'bg-purple-100 text-purple-600' : 'bg-blue-100 text-blue-600'; ?>">
                                    <span class="font-bold"><?php echo substr($reply['first_name'], 0, 1) . substr($reply['last_name'], 0, 1); ?></span>
                                </div>
                            </div>
                            <div class="flex-grow">
                                <div class="mb-1 flex items-center justify-between <?php echo $reply['is_admin'] ? 'flex-row-reverse' : ''; ?>">
                                    <h4 class="text-base font-semibold text-bgray-900 dark:text-white">
                                        <?php 
                                        echo htmlspecialchars($reply['first_name'] . ' ' . $reply['last_name']);
                                        if ($reply['is_admin']) {
                                            echo ' <span class="text-xs font-medium text-purple-500">(Destek Ekibi)</span>';
                                        }
                                        ?>
                                    </h4>
                                    <span class="text-xs text-bgray-500 dark:text-bgray-400">
                                        <?php echo date('d.m.Y H:i', strtotime($reply['created_at'])); ?>
                                    </span>
                                </div>
                                <div class="rounded-lg <?php echo $reply['is_admin'] ? 'bg-purple-50 text-purple-900' : 'bg-bgray-50 text-bgray-600'; ?> p-4 dark:bg-darkblack-500 dark:text-bgray-50">
                                    <p class="text-sm whitespace-pre-wrap">
                                        <?php echo nl2br(htmlspecialchars($reply['message'])); ?>
                                    </p>
                                    
                                    <?php if (!empty($reply['attachments'])): ?>
                                    <div class="mt-4 border-t border-dashed border-bgray-300 pt-4 dark:border-darkblack-400">
                                        <p class="mb-2 text-xs font-medium text-bgray-500 dark:text-bgray-400">Ekler:</p>
                                        <div class="flex flex-wrap gap-2">
                                            <?php foreach ($reply['attachments'] as $attachment): ?>
                                            <a href="<?php echo $attachment['file_path']; ?>" target="_blank" class="inline-flex items-center gap-1 rounded-md bg-white px-2 py-1 text-xs text-bgray-600 shadow-sm transition hover:bg-bgray-50 dark:bg-darkblack-600 dark:text-bgray-200 dark:hover:bg-darkblack-500">
                                                <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                                    <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
                                                    <polyline points="7 10 12 15 17 10"></polyline>
                                                    <line x1="12" y1="15" x2="12" y2="3"></line>
                                                </svg>
                                                <?php echo htmlspecialchars($attachment['file_name']); ?>
                                            </a>
                                            <?php endforeach; ?>
                                        </div>
                                    </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    
                    <?php if ($ticketDetails['status'] != 'closed'): ?>
                    <!-- Cevap Formu -->
                    <div class="border-t border-bgray-300 pt-6 dark:border-darkblack-400">
                        <h3 class="mb-4 text-lg font-bold text-bgray-900 dark:text-white">Cevap Gönder</h3>
                        
                        <form action="destek.php" method="POST" enctype="multipart/form-data">
                            <input type="hidden" name="ticket_id" value="<?php echo $ticketDetails['id']; ?>">
                            
                            <div class="mb-4">
                                <textarea name="reply_message" rows="4" class="w-full rounded-lg border border-bgray-300 bg-transparent px-4 py-3 text-sm placeholder:text-bgray-500 focus:outline-none focus:ring-2 focus:ring-blue-500 dark:border-darkblack-400 dark:placeholder:text-bgray-400" placeholder="Mesajınız..."><?php echo isset($_POST['reply_message']) ? htmlspecialchars($_POST['reply_message']) : ''; ?></textarea>
                            </div>
                            
                            <div class="mb-6">
                                <label class="mb-1 block text-sm font-medium text-bgray-600 dark:text-bgray-50">
                                    Dosya Ekle (isteğe bağlı)
                                </label>
                                <input type="file" name="reply_attachment" class="block w-full cursor-pointer rounded-lg border border-bgray-300 text-sm focus:outline-none dark:border-darkblack-400 dark:text-bgray-50">
                                <p class="mt-1 text-xs text-bgray-500 dark:text-bgray-400">
                                    Max 5MB. İzin verilen dosya türleri: JPG, PNG, PDF, DOC, DOCX, ZIP, TXT
                                </p>
                            </div>
                            
                            <div class="flex justify-end">
                                <button type="submit" name="reply_ticket" class="flex items-center justify-center gap-2 rounded-lg bg-success-500 py-3 px-6 text-white transition duration-300 hover:bg-success-600">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                        <line x1="22" y1="2" x2="11" y2="13"></line>
                                        <polygon points="22 2 15 22 11 13 2 9 22 2"></polygon>
                                    </svg>
                                    <span class="text-sm font-semibold">Cevap Gönder</span>
                                </button>
                            </div>
                        </form>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
            
            <?php else: ?>
            <!-- Aktif Destek Talepleri Tablosu -->
            <div class="mb-6 rounded-lg bg-white p-6 shadow-sm dark:bg-darkblack-600">
                <h3 class="mb-4 text-lg font-bold text-bgray-900 dark:text-white">Aktif Destek Talepleri</h3>
                
                <?php if (empty($activeTickets)): ?>
                <div class="rounded-lg bg-bgray-50 p-6 text-center dark:bg-darkblack-500">
                    <div class="mb-3">
                        <svg xmlns="http://www.w3.org/2000/svg" width="30" height="30" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="mx-auto text-bgray-400 dark:text-bgray-500">
                            <circle cx="12" cy="12" r="10"></circle>
                            <path d="M8 15h8"></path>
                            <path d="M9 9h.01"></path>
                            <path d="M15 9h.01"></path>
                        </svg>
                    </div>
                    <p class="text-sm text-bgray-600 dark:text-bgray-50">Aktif destek talebiniz bulunmuyor.</p>
                    <button data-modal="createTicketModal" class="modal-open mt-4 inline-flex items-center justify-center gap-2 rounded-lg bg-success-500 py-2 px-4 text-sm text-white transition duration-300 hover:bg-success-600">
                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <line x1="12" y1="5" x2="12" y2="19"></line>
                            <line x1="5" y1="12" x2="19" y2="12"></line>
                        </svg>
                        <span>Yeni Destek Talebi</span>
                    </button>
                </div>
                <?php else: ?>
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[640px] table-auto">
                        <thead>
                            <tr class="border-b border-bgray-300 dark:border-darkblack-400">
                                <th class="pb-3 text-left text-sm font-medium text-bgray-600 dark:text-bgray-50">#ID</th>
                                <th class="pb-3 text-left text-sm font-medium text-bgray-600 dark:text-bgray-50">Konu</th>
                                <th class="pb-3 text-left text-sm font-medium text-bgray-600 dark:text-bgray-50">Şirket</th>
                                <th class="pb-3 text-left text-sm font-medium text-bgray-600 dark:text-bgray-50">Kategori</th>
                                <th class="pb-3 text-center text-sm font-medium text-bgray-600 dark:text-bgray-50">Durum</th>
                                <th class="pb-3 text-left text-sm font-medium text-bgray-600 dark:text-bgray-50">Tarih</th>
                                <th class="pb-3 text-center text-sm font-medium text-bgray-600 dark:text-bgray-50">İşlem</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($activeTickets as $ticket): ?>
                            <tr class="border-b border-bgray-300 last:border-b-0 dark:border-darkblack-400">
                                <td class="py-4 text-base font-medium text-bgray-900 dark:text-white">
                                    #<?php echo $ticket['id']; ?>
                                </td>
                                <td class="py-4 text-base text-bgray-600 dark:text-bgray-50">
                                    <a href="destek.php?view=<?php echo $ticket['id']; ?>" class="hover:text-blue-500 hover:underline transition">
                                        <?php echo htmlspecialchars($ticket['subject']); ?>
                                    </a>
                                </td>
                                <td class="py-4 text-base text-bgray-600 dark:text-bgray-50">
                                    <?php echo htmlspecialchars($ticket['company_name']); ?>
                                </td>
                                <td class="py-4 text-base text-bgray-600 dark:text-bgray-50">
                                    <?php 
                                    $categoryLabels = [
                                        'technical' => 'Teknik Destek',
                                        'billing' => 'Ödeme/Fatura',
                                        'account' => 'Hesap İşlemleri',
                                        'other' => 'Diğer'
                                    ];
                                    echo isset($categoryLabels[$ticket['category']]) ? $categoryLabels[$ticket['category']] : ucfirst($ticket['category']);
                                    ?>
                                </td>
                                <td class="py-4 text-center">
                                    <?php
                                    $statusLabels = [
                                        'open' => ['text' => 'Açık', 'class' => 'text-blue-500 bg-blue-50'],
                                        'in_progress' => ['text' => 'İşleniyor', 'class' => 'text-yellow-500 bg-yellow-50'],
                                        'answered' => ['text' => 'Cevaplandı', 'class' => 'text-purple-500 bg-purple-50'],
                                        'closed' => ['text' => 'Kapalı', 'class' => 'text-red-500 bg-red-50']
                                    ];
                                    
                                    $statusInfo = $statusLabels[$ticket['status']] ?? ['text' => ucfirst($ticket['status']), 'class' => 'text-gray-500 bg-gray-50'];
                                    ?>
                                    <span class="inline-block rounded-full px-3 py-1 text-xs font-medium <?php echo $statusInfo['class']; ?>">
                                        <?php echo $statusInfo['text']; ?>
                                    </span>
                                </td>
                                <td class="py-4 text-base text-bgray-600 dark:text-bgray-50">
                                    <?php echo date('d.m.Y', strtotime($ticket['created_at'])); ?>
                                </td>
                                <td class="py-4 text-center">
                                    <div class="flex justify-center space-x-2">
                                        <a href="destek.php?view=<?php echo $ticket['id']; ?>" class="inline-flex h-8 w-8 items-center justify-center rounded-md bg-bgray-100 hover:bg-bgray-200 dark:bg-darkblack-500 dark:hover:bg-darkblack-400" title="Görüntüle">
                                            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="text-bgray-600 dark:text-bgray-50">
                                                <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                                                <circle cx="12" cy="12" r="3"></circle>
                                            </svg>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php endif; ?>
            </div>
            
            <!-- Kapalı Destek Talepleri Tablosu -->
            <div class="rounded-lg bg-white p-6 shadow-sm dark:bg-darkblack-600">
                <h3 class="mb-4 text-lg font-bold text-bgray-900 dark:text-white">Tamamlanan Destek Talepleri</h3>
                
                <?php if (empty($closedTickets)): ?>
                <div class="rounded-lg bg-bgray-50 p-6 text-center dark:bg-darkblack-500">
                    <p class="text-sm text-bgray-600 dark:text-bgray-50">Tamamlanan destek talebiniz bulunmuyor.</p>
                </div>
                <?php else: ?>
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[640px] table-auto">
                        <thead>
                            <tr class="border-b border-bgray-300 dark:border-darkblack-400">
                                <th class="pb-3 text-left text-sm font-medium text-bgray-600 dark:text-bgray-50">#ID</th>
                                <th class="pb-3 text-left text-sm font-medium text-bgray-600 dark:text-bgray-50">Konu</th>
                                <th class="pb-3 text-left text-sm font-medium text-bgray-600 dark:text-bgray-50">Şirket</th>
                                <th class="pb-3 text-left text-sm font-medium text-bgray-600 dark:text-bgray-50">Kategori</th>
                                <th class="pb-3 text-left text-sm font-medium text-bgray-600 dark:text-bgray-50">Oluşturma</th>
                                <th class="pb-3 text-left text-sm font-medium text-bgray-600 dark:text-bgray-50">Kapatma</th>
                                <th class="pb-3 text-center text-sm font-medium text-bgray-600 dark:text-bgray-50">İşlem</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($closedTickets as $ticket): ?>
                            <tr class="border-b border-bgray-300 last:border-b-0 dark:border-darkblack-400">
                                <td class="py-4 text-base font-medium text-bgray-900 dark:text-white">
                                    #<?php echo $ticket['id']; ?>
                                </td>
                                <td class="py-4 text-base text-bgray-600 dark:text-bgray-50">
                                    <a href="destek.php?view=<?php echo $ticket['id']; ?>" class="hover:text-blue-500 hover:underline transition">
                                        <?php echo htmlspecialchars($ticket['subject']); ?>
                                    </a>
                                </td>
                                <td class="py-4 text-base text-bgray-600 dark:text-bgray-50">
                                    <?php echo htmlspecialchars($ticket['company_name']); ?>
                                </td>
                                <td class="py-4 text-base text-bgray-600 dark:text-bgray-50">
                                    <?php 
                                    $categoryLabels = [
                                        'technical' => 'Teknik Destek',
                                        'billing' => 'Ödeme/Fatura',
                                        'account' => 'Hesap İşlemleri',
                                        'other' => 'Diğer'
                                    ];
                                    echo isset($categoryLabels[$ticket['category']]) ? $categoryLabels[$ticket['category']] : ucfirst($ticket['category']);
                                    ?>
                                </td>
                                <td class="py-4 text-base text-bgray-600 dark:text-bgray-50">
                                    <?php echo date('d.m.Y', strtotime($ticket['created_at'])); ?>
                                </td>
                                <td class="py-4 text-base text-bgray-600 dark:text-bgray-50">
                                    <?php echo date('d.m.Y', strtotime($ticket['closed_at'])); ?>
                                </td>
                                <td class="py-4 text-center">
                                    <div class="flex justify-center space-x-2">
                                        <a href="destek.php?view=<?php echo $ticket['id']; ?>" class="inline-flex h-8 w-8 items-center justify-center rounded-md bg-bgray-100 hover:bg-bgray-200 dark:bg-darkblack-500 dark:hover:bg-darkblack-400" title="Görüntüle">
                                            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="text-bgray-600 dark:text-bgray-50">
                                                <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                                                <circle cx="12" cy="12" r="3"></circle>
                                            </svg>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php endif; ?>
            </div>
            <?php endif; ?>
        </div>
    </div>
</main>

<!-- Yeni Destek Talebi Oluşturma Modal -->
<div id="createTicketModal" class="modal fixed inset-0 z-50 flex items-center justify-center hidden">
    <div class="modal-overlay absolute inset-0 bg-black opacity-50"></div>
    
    <div class="modal-container relative bg-white dark:bg-darkblack-600 w-full max-w-lg mx-auto rounded-lg shadow-lg z-50 overflow-y-auto">
        <div class="modal-close absolute top-0 right-0 cursor-pointer flex flex-col items-center mt-4 mr-4 text-bgray-500 hover:text-bgray-800">
            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
            </svg>
        </div>
        
        <div class="p-6">
            <h3 class="text-xl font-bold text-bgray-900 dark:text-white mb-4">Yeni Destek Talebi Oluştur</h3>
            
            <form action="destek.php" method="POST" enctype="multipart/form-data">
                <div class="mb-4">
                    <label for="subject" class="mb-1 block text-sm font-medium text-bgray-600 dark:text-bgray-50">
                        Konu
                    </label>
                    <input type="text" id="subject" name="subject" required class="w-full rounded-lg border border-bgray-300 bg-transparent px-4 py-3 text-sm placeholder:text-bgray-500 focus:outline-none focus:ring-2 focus:ring-blue-500 dark:border-darkblack-400 dark:placeholder:text-bgray-400" placeholder="Destek talebinizin konusu" value="<?php echo isset($_POST['subject']) ? htmlspecialchars($_POST['subject']) : ''; ?>">
                </div>
                
                <?php if (!empty($companies)): ?>
                <div class="mb-4">
                    <label for="company_id" class="mb-1 block text-sm font-medium text-bgray-600 dark:text-bgray-50">
                        İlgili Şirket (isteğe bağlı)
                    </label>
                    <select id="company_id" name="company_id" class="w-full rounded-lg border border-bgray-300 bg-transparent px-4 py-3 text-sm placeholder:text-bgray-500 focus:outline-none focus:ring-2 focus:ring-blue-500 dark:border-darkblack-400 dark:placeholder:text-bgray-400">
                        <option value="">Genel / Şirket Seçilmedi</option>
                        <?php foreach ($companies as $company): ?>
                        <option value="<?php echo $company['id']; ?>" <?php echo (isset($_POST['company_id']) && $_POST['company_id'] == $company['id']) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($company['name']); ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <?php endif; ?>
                
                <div class="mb-4">
                    <label for="category" class="mb-1 block text-sm font-medium text-bgray-600 dark:text-bgray-50">
                        Kategori
                    </label>
                    <select id="category" name="category" required class="w-full rounded-lg border border-bgray-300 bg-transparent px-4 py-3 text-sm placeholder:text-bgray-500 focus:outline-none focus:ring-2 focus:ring-blue-500 dark:border-darkblack-400 dark:placeholder:text-bgray-400">
                        <option value="technical" <?php echo (isset($_POST['category']) && $_POST['category'] == 'technical') ? 'selected' : ''; ?>>Teknik Destek</option>
                        <option value="billing" <?php echo (isset($_POST['category']) && $_POST['category'] == 'billing') ? 'selected' : ''; ?>>Ödeme/Fatura</option>
                        <option value="account" <?php echo (isset($_POST['category']) && $_POST['category'] == 'account') ? 'selected' : ''; ?>>Hesap İşlemleri</option>
                        <option value="other" <?php echo (isset($_POST['category']) && $_POST['category'] == 'other') ? 'selected' : ''; ?>>Diğer</option>
                    </select>
                </div>
                
                <div class="mb-4">
                    <label for="priority" class="mb-1 block text-sm font-medium text-bgray-600 dark:text-bgray-50">
                        Öncelik
                    </label>
                    <select id="priority" name="priority" required class="w-full rounded-lg border border-bgray-300 bg-transparent px-4 py-3 text-sm placeholder:text-bgray-500 focus:outline-none focus:ring-2 focus:ring-blue-500 dark:border-darkblack-400 dark:placeholder:text-bgray-400">
                        <option value="low" <?php echo (isset($_POST['priority']) && $_POST['priority'] == 'low') ? 'selected' : ''; ?>>Düşük</option>
                        <option value="medium" <?php echo (isset($_POST['priority']) && $_POST['priority'] == 'medium') ? 'selected' : (isset($_POST['priority']) ? '' : 'selected'); ?>>Orta</option>
                        <option value="high" <?php echo (isset($_POST['priority']) && $_POST['priority'] == 'high') ? 'selected' : ''; ?>>Yüksek</option>
                    </select>
                </div>
                
                <div class="mb-4">
                    <label for="message" class="mb-1 block text-sm font-medium text-bgray-600 dark:text-bgray-50">
                        Mesaj
                    </label>
                    <textarea id="message" name="message" rows="4" required class="w-full rounded-lg border border-bgray-300 bg-transparent px-4 py-3 text-sm placeholder:text-bgray-500 focus:outline-none focus:ring-2 focus:ring-blue-500 dark:border-darkblack-400 dark:placeholder:text-bgray-400" placeholder="Sorununuzu detaylı bir şekilde açıklayın"><?php echo isset($_POST['message']) ? htmlspecialchars($_POST['message']) : ''; ?></textarea>
                </div>
                
                <div class="mb-6">
                    <label for="attachment" class="mb-1 block text-sm font-medium text-bgray-600 dark:text-bgray-50">
                        Dosya Ekle (isteğe bağlı)
                    </label>
                    <input type="file" id="attachment" name="attachment" class="block w-full cursor-pointer rounded-lg border border-bgray-300 text-sm focus:outline-none dark:border-darkblack-400 dark:text-bgray-50">
                    <p class="mt-1 text-xs text-bgray-500 dark:text-bgray-400">
                        Max 5MB. İzin verilen dosya türleri: JPG, PNG, PDF, DOC, DOCX, ZIP, TXT
                    </p>
                </div>
                
                <div class="flex justify-end">
                    <button type="button" class="modal-close inline-flex items-center justify-center gap-2 rounded-lg border border-bgray-300 bg-transparent py-3 px-6 text-bgray-900 transition hover:bg-bgray-50 dark:border-darkblack-400 dark:text-white dark:hover:bg-darkblack-500">
                        <span class="text-sm font-semibold">İptal</span>
                    </button>
                    <button type="submit" name="create_ticket" class="ml-3 inline-flex items-center justify-center gap-2 rounded-lg bg-success-500 py-3 px-6 text-white transition duration-300 hover:bg-success-600">
                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="12" cy="12" r="10"></circle>
                            <line x1="12" y1="8" x2="12" y2="16"></line>
                            <line x1="8" y1="12" x2="16" y2="12"></line>
                        </svg>
                        <span class="text-sm font-semibold">Talep Oluştur</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    // Modal işlemleri
    document.addEventListener('DOMContentLoaded', function() {
        // DOM yüklendikten sonra çalışacak fonksiyon
        document.documentElement.classList.remove('dark');
        
        // Ayrıca gelecekte dark sınıfının eklenmesini engellemek için
        // bir gözlemci (MutationObserver) ekleyebiliriz
        const observer = new MutationObserver(function(mutations) {
          mutations.forEach(function(mutation) {
            if (mutation.attributeName === 'class' && 
                document.documentElement.classList.contains('dark')) {
              document.documentElement.classList.remove('dark');
            }
          });
        });
        
        // HTML elementini gözlemlemeye başla
        observer.observe(document.documentElement, { attributes: true });
        
        // Modal açma butonları
        const modalOpenButtons = document.querySelectorAll('.modal-open');
        
        modalOpenButtons.forEach(button => {
            button.addEventListener('click', function() {
                const modalId = this.dataset.modal;
                const modal = document.getElementById(modalId);
                
                if (modal) {
                    modal.classList.remove('hidden');
                    document.body.classList.add('overflow-hidden');
                }
            });
        });
        
        // Modal kapatma butonları
        const modalCloseButtons = document.querySelectorAll('.modal-close');
        
        modalCloseButtons.forEach(button => {
            button.addEventListener('click', function() {
                const modal = this.closest('.modal');
                
                if (modal) {
                    modal.classList.add('hidden');
                    document.body.classList.remove('overflow-hidden');
                }
            });
        });
        
        // Modal arka planına tıklandığında kapatma
        const modalOverlays = document.querySelectorAll('.modal-overlay');
        
        modalOverlays.forEach(overlay => {
            overlay.addEventListener('click', function() {
                const modal = this.closest('.modal');
                
                if (modal) {
                    modal.classList.add('hidden');
                    document.body.classList.remove('overflow-hidden');
                }
            });
        });
    });
</script>

<?php include "footer.php"; ?>
<?php include "script.php"; ?>
