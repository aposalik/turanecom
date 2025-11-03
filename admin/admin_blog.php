<?php
// Veritabanı bağlantısı ve oturum kontrolü
require_once '../includes/db_connect.php';
session_start();

// Yetki kontrolü
if (!isset($_SESSION['user_id']) || ($_SESSION['user_role'] != 'admin' && $_SESSION['user_role'] != 'dealer')) {
    header("Location: login.php");
    exit();
}

// Blog yazılarını getir (sayfalama ile)
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$itemsPerPage = 10;
$offset = ($page - 1) * $itemsPerPage;

$search = isset($_GET['search']) ? $conn->real_escape_string($_GET['search']) : '';
$categoryFilter = isset($_GET['category']) ? (int)$_GET['category'] : 0;

// Toplam kayıt sayısını getir
$countQuery = "SELECT COUNT(*) as total FROM blog_posts WHERE 1=1";
if (!empty($search)) {
    $countQuery .= " AND (title LIKE '%$search%' OR content LIKE '%$search%')";
}
if ($categoryFilter > 0) {
    $countQuery .= " AND category_id = $categoryFilter";
}

$countResult = $conn->query($countQuery);
$totalCount = $countResult->fetch_assoc()['total'];
$totalPages = ceil($totalCount / $itemsPerPage);

// Blog yazılarını getir
$query = "SELECT bp.id, bp.title, bp.slug, bp.image_url, bp.publish_date, bp.status, 
                 bp.featured, bp.created_at, bc.category_name, 
                 (SELECT name FROM blog_authors WHERE id = bp.author_id) as author_name
          FROM blog_posts bp 
          LEFT JOIN blog_categories bc ON bp.category_id = bc.id
          WHERE 1=1";

if (!empty($search)) {
    $query .= " AND (bp.title LIKE '%$search%' OR bp.content LIKE '%$search%')";
}
if ($categoryFilter > 0) {
    $query .= " AND bp.category_id = $categoryFilter";
}

$query .= " ORDER BY bp.created_at DESC LIMIT $offset, $itemsPerPage";
$result = $conn->query($query);

// Kategorileri getir (filtre için)
$categoriesQuery = "SELECT id, category_name FROM blog_categories ORDER BY category_name ASC";
$categoriesResult = $conn->query($categoriesQuery);
$categories = [];
while ($category = $categoriesResult->fetch_assoc()) {
    $categories[] = $category;
}

// Blog yazısı silme işlemi
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $deleteId = (int)$_GET['delete'];
    
    // Silmeden önce blog yazısının varlığını kontrol et
    $checkQuery = "SELECT id, title, image_url FROM blog_posts WHERE id = ?";
    $checkStmt = $conn->prepare($checkQuery);
    $checkStmt->bind_param("i", $deleteId);
    $checkStmt->execute();
    $checkResult = $checkStmt->get_result();
    
    if ($checkResult->num_rows > 0) {
        $blogPost = $checkResult->fetch_assoc();
        
        // Önce blog_post_tags tablosundaki ilişkileri sil
        $deleteTagsQuery = "DELETE FROM blog_post_tags WHERE post_id = ?";
        $deleteTagsStmt = $conn->prepare($deleteTagsQuery);
        $deleteTagsStmt->bind_param("i", $deleteId);
        $deleteTagsStmt->execute();
        
        // Blog yazısını sil
        $deleteQuery = "DELETE FROM blog_posts WHERE id = ?";
        $deleteStmt = $conn->prepare($deleteQuery);
        $deleteStmt->bind_param("i", $deleteId);
        
        if ($deleteStmt->execute()) {
            // Resim dosyasını sunucudan sil (opsiyonel)
            if (!empty($blogPost['image_url']) && file_exists("../uploads/blog/" . $blogPost['image_url'])) {
                unlink("../uploads/blog/" . $blogPost['image_url']);
            }
            
            $_SESSION['success'] = "\"" . htmlspecialchars($blogPost['title']) . "\" başlıklı blog yazısı başarıyla silindi.";
        } else {
            $_SESSION['error'] = "Blog yazısı silinirken bir hata oluştu: " . $conn->error;
        }
    } else {
        $_SESSION['error'] = "Silinecek blog yazısı bulunamadı.";
    }
    
    // Sayfayı yeniden yükle (GET parametrelerini temizle)
    $redirectUrl = "admin_blog.php";
    if (isset($_GET['page'])) {
        $redirectUrl .= "?page=" . $_GET['page'];
    }
    header("Location: $redirectUrl");
    exit();
}

$pageTitle = "Blog Yazıları Yönetimi";
include "header.php";
?>

<div class="p-6">
    <!-- Üst Başlık ve Butonlar -->
    <div class="mb-6 flex flex-wrap items-center justify-between gap-4">
        <h1 class="text-2xl font-bold text-gray-900">Blog Yazıları Yönetimi</h1>
        
        <div class="flex items-center space-x-3">
            <a href="admin_blog_add.php" class="inline-flex items-center justify-center rounded-md bg-success-600 px-4 py-2 text-sm font-medium text-white hover:bg-success-700 focus:outline-none focus:ring-2 focus:ring-success-500 focus:ring-offset-2">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 mr-2" viewBox="0 0 20 20" fill="currentColor">
                    <path fill-rule="evenodd" d="M10 5a1 1 0 011 1v3h3a1 1 0 110 2h-3v3a1 1 0 11-2 0v-3H6a1 1 0 110-2h3V6a1 1 0 011-1z" clip-rule="evenodd" />
                </svg>
                Yeni Blog Yazısı Ekle
            </a>
            
            <a href="admin_blog_categories.php" class="inline-flex items-center justify-center rounded-md border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 mr-2" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z" />
                </svg>
                Kategoriler
            </a>
        </div>
    </div>
    
    <!-- Mesajlar -->
    <?php if (isset($_SESSION['success'])): ?>
    <div class="mb-6 bg-green-50 border border-green-200 text-green-700 px-4 py-3 rounded">
        <p><?php echo $_SESSION['success']; ?></p>
    </div>
    <?php unset($_SESSION['success']); ?>
    <?php endif; ?>
    
    <?php if (isset($_SESSION['error'])): ?>
    <div class="mb-6 bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded">
        <p><?php echo $_SESSION['error']; ?></p>
    </div>
    <?php unset($_SESSION['error']); ?>
    <?php endif; ?>
    
    <!-- Arama ve Filtreleme -->
    <div class="mb-6 bg-white rounded-lg border border-gray-200 p-4 shadow-sm">
        <form action="admin_blog.php" method="get" class="flex flex-wrap items-end gap-4">
            <div class="flex-1 min-w-[200px]">
                <label for="search" class="block text-sm font-medium text-gray-700 mb-1">Arama</label>
                <input type="text" id="search" name="search" value="<?php echo htmlspecialchars($search); ?>" 
                       class="block w-full rounded-md border-gray-300 shadow-sm focus:border-success-500 focus:ring focus:ring-success-500 focus:ring-opacity-50"
                       placeholder="Başlık veya içerik ara...">
            </div>
            
            <div class="flex-1 min-w-[200px]">
                <label for="category" class="block text-sm font-medium text-gray-700 mb-1">Kategori</label>
                <select id="category" name="category" class="block w-full rounded-md border-gray-300 shadow-sm focus:border-success-500 focus:ring focus:ring-success-500 focus:ring-opacity-50">
                    <option value="0">Tüm Kategoriler</option>
                    <?php foreach ($categories as $category): ?>
                    <option value="<?php echo $category['id']; ?>" <?php if ($categoryFilter == $category['id']) echo 'selected'; ?>>
                        <?php echo htmlspecialchars($category['category_name']); ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div class="flex space-x-2">
                <button type="submit" class="inline-flex items-center rounded-md bg-success-600 px-4 py-2 text-sm font-medium text-white hover:bg-success-700">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 mr-2" viewBox="0 0 20 20" fill="currentColor">
                        <path fill-rule="evenodd" d="M8 4a4 4 0 100 8 4 4 0 000-8zM2 8a6 6 0 1110.89 3.476l4.817 4.817a1 1 0 01-1.414 1.414l-4.816-4.816A6 6 0 012 8z" clip-rule="evenodd" />
                    </svg>
                    Ara
                </button>
                
                <a href="admin_blog.php" class="inline-flex items-center rounded-md border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 mr-2" viewBox="0 0 20 20" fill="currentColor">
                        <path fill-rule="evenodd" d="M4 2a1 1 0 011 1v2.101a7.002 7.002 0 0111.601 2.566 1 1 0 11-1.885.666A5.002 5.002 0 005.999 7H9a1 1 0 010 2H4a1 1 0 01-1-1V3a1 1 0 011-1zm.008 9.057a1 1 0 011.276.61A5.002 5.002 0 0014.001 13H11a1 1 0 110-2h5a1 1 0 011 1v5a1 1 0 11-2 0v-2.101a7.002 7.002 0 01-11.601-2.566 1 1 0 01.61-1.276z" clip-rule="evenodd" />
                    </svg>
                    Sıfırla
                </a>
            </div>
        </form>
    </div>
    
    <!-- Blog Yazıları Tablosu -->
    <div class="bg-white rounded-lg border border-gray-200 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <?php if ($result->num_rows > 0): ?>
            <table class="w-full table-auto">
                <thead>
                    <tr class="bg-gray-50">
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">ID</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Görsel</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Başlık</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Kategori</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Yazar</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Yayın Tarihi</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Durum</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">İşlemler</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200">
                    <?php while ($post = $result->fetch_assoc()): ?>
                    <tr class="hover:bg-gray-50">
                        <td class="px-4 py-3 text-sm text-gray-900"><?php echo $post['id']; ?></td>
                        <td class="px-4 py-3">
                            <?php if (!empty($post['image_url'])): ?>
                            <img src="../uploads/blog/<?php echo htmlspecialchars($post['image_url']); ?>" alt="<?php echo htmlspecialchars($post['title']); ?>" class="h-10 w-16 object-cover rounded">
                            <?php else: ?>
                            <div class="h-10 w-16 bg-gray-200 rounded flex items-center justify-center">
                                <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 text-gray-400" viewBox="0 0 20 20" fill="currentColor">
                                    <path fill-rule="evenodd" d="M4 3a2 2 0 00-2 2v10a2 2 0 002 2h12a2 2 0 002-2V5a2 2 0 00-2-2H4zm12 12H4l4-8 3 6 2-4 3 6z" clip-rule="evenodd" />
                                </svg>
                            </div>
                            <?php endif; ?>
                        </td>
                        <td class="px-4 py-3 text-sm font-medium text-gray-900">
                            <?php echo htmlspecialchars($post['title']); ?>
                            <?php if ($post['featured'] == 1): ?>
                            <span class="ml-2 inline-flex items-center rounded-full bg-yellow-100 px-2.5 py-0.5 text-xs font-medium text-yellow-800">
                                Öne Çıkan
                            </span>
                            <?php endif; ?>
                        </td>
                        <td class="px-4 py-3 text-sm text-gray-900">
                            <?php echo !empty($post['category_name']) ? htmlspecialchars($post['category_name']) : '—'; ?>
                        </td>
                        <td class="px-4 py-3 text-sm text-gray-900">
                            <?php echo !empty($post['author_name']) ? htmlspecialchars($post['author_name']) : 'Adsız'; ?>
                        </td>
                        <td class="px-4 py-3 text-sm text-gray-900">
                            <?php echo date('d.m.Y', strtotime($post['publish_date'])); ?>
                        </td>
                        <td class="px-4 py-3 text-sm">
                            <?php
                            $statusClasses = [
                                'published' => 'bg-green-100 text-green-800',
                                'draft' => 'bg-yellow-100 text-yellow-800',
                                'archived' => 'bg-gray-100 text-gray-800'
                            ];
                            
                            $statusLabels = [
                                'published' => 'Yayında',
                                'draft' => 'Taslak',
                                'archived' => 'Arşivlendi'
                            ];
                            
                            $statusClass = isset($statusClasses[$post['status']]) ? $statusClasses[$post['status']] : 'bg-gray-100 text-gray-800';
                            $statusLabel = isset($statusLabels[$post['status']]) ? $statusLabels[$post['status']] : 'Bilinmiyor';
                            ?>
                            <span class="inline-block whitespace-nowrap rounded-full px-2.5 py-1 text-xs font-medium <?php echo $statusClass; ?>">
                                <?php echo $statusLabel; ?>
                            </span>
                        </td>
                        <td class="px-4 py-3 text-sm font-medium">
                            <div class="flex items-center space-x-3">
                                <a href="../blog-post.php?slug=<?php echo htmlspecialchars($post['slug']); ?>" target="_blank" class="text-blue-500 hover:text-blue-700" title="Görüntüle">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor">
                                        <path d="M10 12a2 2 0 100-4 2 2 0 000 4z" />
                                        <path fill-rule="evenodd" d="M.458 10C1.732 5.943 5.522 3 10 3s8.268 2.943 9.542 7c-1.274 4.057-5.064 7-9.542 7S1.732 14.057.458 10zM14 10a4 4 0 11-8 0 4 4 0 018 0z" clip-rule="evenodd" />
                                    </svg>
                                </a>
                                
                                <a href="admin_blog_delete.php?id=<?php echo $post['id']; ?>" class="text-red-500 hover:text-red-700" 
                                   onclick="return confirm('<?php echo htmlspecialchars($post['title']); ?> başlıklı blog yazısını silmek istediğinize emin misiniz?')" title="Sil">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor">
                                        <path fill-rule="evenodd" d="M9 2a1 1 0 00-.894.553L7.382 4H4a1 1 0 000 2v10a2 2 0 002 2h8a2 2 0 002-2V6a1 1 0 100-2h-3.382l-.724-1.447A1 1 0 0011 2H9zM7 8a1 1 0 012 0v6a1 1 0 11-2 0V8zm5-1a1 1 0 00-1 1v6a1 1 0 102 0V8a1 1 0 00-1-1z" clip-rule="evenodd" />
                                    </svg>
                                </a>
                            </div>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
            <?php else: ?>
            <div class="py-10 text-center">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-12 w-12 mx-auto text-gray-400 mb-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1" d="M19 20H5a2 2 0 01-2-2V6a2 2 0 012-2h10a2 2 0 012 2v1m2 13a2 2 0 01-2-2V7m2 13a2 2 0 002-2V9a2 2 0 00-2-2h-2m-4-3H9M7 16h6M7 8h6v4H7V8z" />
                </svg>
                <?php if (!empty($search) || $categoryFilter > 0): ?>
                <h3 class="text-lg font-medium text-gray-900 mb-1">Arama kriterlerine uygun blog yazısı bulunamadı</h3>
                <p class="text-gray-500">Lütfen farklı arama kriterleri deneyin veya filtreleri sıfırlayın.</p>
                <?php else: ?>
                <h3 class="text-lg font-medium text-gray-900 mb-1">Henüz blog yazısı yok</h3>
                <p class="text-gray-500">İlk blog yazınızı eklemek için "Yeni Blog Yazısı Ekle" butonuna tıklayın.</p>
                <?php endif; ?>
            </div>
            <?php endif; ?>
        </div>
    </div>
    
    <!-- Sayfalama -->
    <?php if ($totalPages > 1): ?>
    <div class="mt-6 flex items-center justify-between">
        <div class="text-sm text-gray-700">
            Toplam <span class="font-medium"><?php echo $totalCount; ?></span> blog yazısından 
            <span class="font-medium"><?php echo min(($page - 1) * $itemsPerPage + 1, $totalCount); ?></span> - 
            <span class="font-medium"><?php echo min($page * $itemsPerPage, $totalCount); ?></span> arası gösteriliyor
        </div>
        
        <div class="flex space-x-1">
            <?php
            $queryParams = [];
            if (!empty($search)) $queryParams['search'] = $search;
            if ($categoryFilter > 0) $queryParams['category'] = $categoryFilter;
            
            $queryString = '';
            if (!empty($queryParams)) {
                $queryString = '&' . http_build_query($queryParams);
            }
            ?>
            
            <?php if ($page > 1): ?>
            <a href="?page=<?php echo ($page - 1) . $queryString; ?>" class="inline-flex items-center rounded-md border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">
                Önceki
            </a>
            <?php endif; ?>
            
            <?php
            // Maksimum 5 sayfa numarası göster
            $startPage = max(1, $page - 2);
            $endPage = min($totalPages, $startPage + 4);
            
            if ($endPage - $startPage < 4) {
                $startPage = max(1, $endPage - 4);
            }
            
            for ($i = $startPage; $i <= $endPage; $i++):
            ?>
            <a href="?page=<?php echo $i . $queryString; ?>" 
               class="inline-flex items-center rounded-md border <?php echo $i === $page ? 'border-success-500 bg-success-50 text-success-600' : 'border-gray-300 bg-white text-gray-700 hover:bg-gray-50'; ?> px-4 py-2 text-sm font-medium">
                <?php echo $i; ?>
            </a>
            <?php endfor; ?>
            
            <?php if ($page < $totalPages): ?>
            <a href="?page=<?php echo ($page + 1) . $queryString; ?>" class="inline-flex items-center rounded-md border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">
                Sonraki
            </a>
            <?php endif; ?>
        </div>
    </div>
    <?php endif; ?>
</div>

<script>
// Silme işlemi için onay
document.addEventListener('DOMContentLoaded', function() {
    const deleteLinks = document.querySelectorAll('a[href^="admin_blog_delete.php"]');
    
    deleteLinks.forEach(link => {
        link.addEventListener('click', function(e) {
            const title = this.getAttribute('data-title') || 'bu blog yazısını';
            if (!confirm(`${title} silmek istediğinize emin misiniz? Bu işlem geri alınamaz.`)) {
                e.preventDefault();
            }
        });
    });
});
</script>

<?php include "admin_footer.php"; ?>