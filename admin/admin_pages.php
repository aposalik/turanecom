<?php
// Veritabanı bağlantısı ve oturum kontrolü
require_once '../includes/db_connect.php';
session_start();

// Kullanıcı giriş kontrolü
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] != 'admin') {
    header("Location: login.php");
    exit();
}

// Sayfa tablosu kontrolü
$tableCheckQuery = "SHOW TABLES LIKE 'pages'";
$tableExists = $conn->query($tableCheckQuery)->num_rows > 0;

if (!$tableExists) {
    // Sayfa tablosunu oluştur
    $createTableQuery = "CREATE TABLE pages (
        id INT(11) AUTO_INCREMENT PRIMARY KEY,
        page_slug VARCHAR(255) NOT NULL UNIQUE,
        page_title VARCHAR(255) NOT NULL,
        meta_description TEXT,
        content LONGTEXT,
        layout_settings JSON,
        is_active TINYINT(1) DEFAULT 1,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    )";
    $conn->query($createTableQuery);
    
    // Sayfa bölümleri tablosunu oluştur
    $createSectionsTable = "CREATE TABLE page_sections (
        id INT(11) AUTO_INCREMENT PRIMARY KEY,
        page_id INT(11) NOT NULL,
        section_type VARCHAR(50) NOT NULL,
        section_title VARCHAR(255),
        section_content LONGTEXT,
        section_settings JSON,
        order_index INT(11) DEFAULT 0,
        is_active TINYINT(1) DEFAULT 1,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (page_id) REFERENCES pages(id) ON DELETE CASCADE
    )";
    $conn->query($createSectionsTable);
}

// Mesajlar
$success = '';
$error = '';

// Sayfa silme işlemi
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $pageId = (int)$_GET['delete'];
    
    // Önce sayfa dosyasını bul ve sil
    $getPageQuery = "SELECT page_slug FROM pages WHERE id = ?";
    $getPageStmt = $conn->prepare($getPageQuery);
    $getPageStmt->bind_param("i", $pageId);
    $getPageStmt->execute();
    $pageResult = $getPageStmt->get_result();
    
    if ($pageResult->num_rows > 0) {
        $pageSlug = $pageResult->fetch_assoc()['page_slug'];
        $pageFileName = "../" . $pageSlug . ".php";
        
        // Dosya varsa sil
        if (file_exists($pageFileName)) {
            unlink($pageFileName);
        }
        
        // Veritabanından sayfayı sil
        $deleteQuery = "DELETE FROM pages WHERE id = ?";
        $deleteStmt = $conn->prepare($deleteQuery);
        $deleteStmt->bind_param("i", $pageId);
        
        if ($deleteStmt->execute()) {
            $success = "Sayfa başarıyla silindi.";
        } else {
            $error = "Sayfa silinirken bir hata oluştu: " . $conn->error;
        }
    }
}

// Sayfa aktif/pasif yapma
if (isset($_GET['toggle']) && isset($_GET['id']) && is_numeric($_GET['id'])) {
    $pageId = (int)$_GET['id'];
    $newStatus = ($_GET['toggle'] === 'activate') ? 1 : 0;
    
    $toggleQuery = "UPDATE pages SET is_active = ? WHERE id = ?";
    $toggleStmt = $conn->prepare($toggleQuery);
    $toggleStmt->bind_param("ii", $newStatus, $pageId);
    
    if ($toggleStmt->execute()) {
        $statusText = ($newStatus === 1) ? "aktifleştirildi" : "pasifleştirildi";
        $success = "Sayfa başarıyla " . $statusText . ".";
    } else {
        $error = "Sayfa durumu değiştirilirken bir hata oluştu.";
    }
}

// Tüm sayfaları getir
$pagesQuery = "SELECT * FROM pages ORDER BY created_at DESC";
$pagesResult = $conn->query($pagesQuery);
$pages = [];

if ($pagesResult) {
    $pages = $pagesResult->fetch_all(MYSQLI_ASSOC);
}

$pageTitle = "Sayfa Yönetimi";
include "header.php";
?>

<div class="p-6">
    <!-- Sayfa Başlığı -->
    <div class="mb-6 flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold text-gray-800">Sayfa Yönetimi</h1>
            <p class="text-gray-600">Sitenizdeki sayfaları görüntüleyin, ekleyin ve düzenleyin</p>
        </div>
        <a href="admin_page_edit.php" class="rounded-lg bg-success-500 px-4 py-2 text-sm font-medium text-white hover:bg-success-600 transition">
            Yeni Sayfa Ekle
        </a>
    </div>
    
    <!-- Başarılı/Hata Mesajları -->
    <?php if (!empty($success)): ?>
    <div class="mb-6 bg-green-50 border border-green-200 text-green-700 px-4 py-3 rounded">
        <p><?php echo $success; ?></p>
    </div>
    <?php endif; ?>
    
    <?php if (!empty($error)): ?>
    <div class="mb-6 bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded">
        <p><?php echo $error; ?></p>
    </div>
    <?php endif; ?>
    
    <!-- Sayfa Tablosu -->
    <div class="bg-white rounded-lg border border-gray-200 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <?php if (count($pages) > 0): ?>
            <table class="w-full table-auto">
                <thead>
                    <tr class="bg-gray-50">
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Sayfa Başlığı</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">URL</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Oluşturma Tarihi</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Durum</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">İşlemler</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200">
                    <?php foreach ($pages as $page): ?>
                    <tr class="hover:bg-gray-50">
                        <td class="px-4 py-3 text-sm font-medium text-gray-900">
                            <?php echo htmlspecialchars($page['page_title']); ?>
                        </td>
                        <td class="px-4 py-3 text-sm text-gray-600">
                            <a href="../<?php echo htmlspecialchars($page['page_slug']); ?>.php" target="_blank" class="text-blue-600 hover:underline">
                                /<?php echo htmlspecialchars($page['page_slug']); ?>.php
                            </a>
                        </td>
                        <td class="px-4 py-3 text-sm text-gray-600">
                            <?php echo date('d.m.Y H:i', strtotime($page['created_at'])); ?>
                        </td>
                        <td class="px-4 py-3 text-sm">
                            <?php if ($page['is_active']): ?>
                            <span class="inline-block whitespace-nowrap rounded-full bg-green-100 px-2.5 py-1 text-xs font-medium text-green-800">
                                Aktif
                            </span>
                            <?php else: ?>
                            <span class="inline-block whitespace-nowrap rounded-full bg-gray-100 px-2.5 py-1 text-xs font-medium text-gray-800">
                                Pasif
                            </span>
                            <?php endif; ?>
                        </td>
                        <td class="px-4 py-3 text-sm font-medium">
                            <div class="flex items-center space-x-3">
                                <a href="admin_page_edit.php?id=<?php echo $page['id']; ?>" class="text-blue-600 hover:text-blue-800" title="Düzenle">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                                    </svg>
                                </a>
                                
                                <?php if ($page['is_active']): ?>
                                <a href="?id=<?php echo $page['id']; ?>&toggle=deactivate" class="text-yellow-600 hover:text-yellow-800" title="Pasifleştir">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                                    </svg>
                                </a>
                                <?php else: ?>
                                <a href="?id=<?php echo $page['id']; ?>&toggle=activate" class="text-green-600 hover:text-green-800" title="Aktifleştir">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 11V7a4 4 0 118 0m-4 8v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2z" />
                                    </svg>
                                </a>
                                <?php endif; ?>
                                
                                <a href="?delete=<?php echo $page['id']; ?>" class="text-red-600 hover:text-red-800" onclick="return confirm('Bu sayfayı silmek istediğinize emin misiniz?')" title="Sil">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                    </svg>
                                </a>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <?php else: ?>
            <div class="py-20 text-center">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-16 w-16 mx-auto text-gray-400 mb-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1" d="M8 7v8a2 2 0 002 2h6M8 7V5a2 2 0 012-2h4.586a1 1 0 01.707.293l4.414 4.414a1 1 0 01.293.707V15a2 2 0 01-2 2h-2M8 7H6a2 2 0 00-2 2v10a2 2 0 002 2h8a2 2 0 002-2v-2" />
                </svg>
                <h3 class="text-xl font-bold text-gray-900 mb-2">Henüz sayfa eklenmemiş</h3>
                <p class="text-gray-600 mb-6">Sitenize yeni sayfalar ekleyerek içerik oluşturun.</p>
                <a href="admin_page_edit.php" class="inline-flex items-center justify-center rounded-md border border-transparent bg-success-500 px-4 py-2 text-sm font-medium text-white hover:bg-success-600 transition">Yeni Sayfa Ekle</a>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include "admin_footer.php"; ?>