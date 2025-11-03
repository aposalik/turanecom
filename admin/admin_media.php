<?php
// Veritabanı bağlantısı ve oturum kontrolü
require_once '../includes/db_connect.php';
session_start();

// Kullanıcı giriş kontrolü
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] != 'admin') {
    header("Location: login.php");
    exit();
}

// Medya klasörünü oluştur
$uploadDir = '../img/uploads/';
if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0755, true);
}

// Dosya yükleme işlemi
$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['upload_media'])) {
    // Dosya yükleme işlemi
    if (isset($_FILES['media_file']) && $_FILES['media_file']['error'] === 0) {
        $fileName = $_FILES['media_file']['name'];
        $fileTmpName = $_FILES['media_file']['tmp_name'];
        $fileSize = $_FILES['media_file']['size'];
        $fileType = $_FILES['media_file']['type'];
        
        // Dosya uzantısını kontrol et
        $fileExt = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
        $allowedExtensions = ['jpg', 'jpeg', 'png', 'gif', 'svg', 'pdf', 'doc', 'docx', 'xls', 'xlsx', 'csv'];
        
        if (in_array($fileExt, $allowedExtensions)) {
            // Dosya boyutunu kontrol et (5MB)
            if ($fileSize < 5 * 1024 * 1024) {
                // Dosya adını benzersiz yap
                $newFileName = time() . '_' . $fileName;
                $uploadPath = $uploadDir . $newFileName;
                
                // Dosyayı yükle
                if (move_uploaded_file($fileTmpName, $uploadPath)) {
                    $success = "Dosya başarıyla yüklendi.";
                } else {
                    $error = "Dosya yüklenirken bir hata oluştu.";
                }
            } else {
                $error = "Dosya boyutu çok büyük. Maksimum 5MB olmalıdır.";
            }
        } else {
            $error = "Bu dosya türüne izin verilmiyor. İzin verilen türler: " . implode(', ', $allowedExtensions);
        }
    } else {
        $error = "Lütfen bir dosya seçin.";
    }
}

// Dosya silme işlemi
if (isset($_GET['delete']) && !empty($_GET['delete'])) {
    $fileToDelete = $uploadDir . basename($_GET['delete']);
    
    if (file_exists($fileToDelete)) {
        if (unlink($fileToDelete)) {
            $success = "Dosya başarıyla silindi.";
        } else {
            $error = "Dosya silinirken bir hata oluştu.";
        }
    } else {
        $error = "Silinecek dosya bulunamadı.";
    }
}

// Tüm medya dosyalarını listele
$mediaFiles = [];
if (is_dir($uploadDir)) {
    $files = scandir($uploadDir);
    
    foreach ($files as $file) {
        if ($file != '.' && $file != '..') {
            $filePath = $uploadDir . $file;
            
            $mediaFiles[] = [
                'name' => $file,
                'path' => 'img/uploads/' . $file,
                'url' => '../img/uploads/' . $file,
                'size' => filesize($filePath),
                'type' => mime_content_type($filePath),
                'date' => filemtime($filePath)
            ];
        }
    }
    
    // Dosyaları tarihe göre sırala (en yeni en üstte)
    usort($mediaFiles, function($a, $b) {
        return $b['date'] - $a['date'];
    });
}

$pageTitle = "Medya Yönetimi";
include "header.php";
?>

<div class="p-6">
    <!-- Sayfa Başlığı -->
    <div class="mb-6 flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold text-gray-800">Medya Yönetimi</h1>
            <p class="text-gray-600">Görselleri ve diğer medya dosyalarını yükleyin ve yönetin</p>
        </div>
        <button type="button" id="addNewMediaBtn" class="rounded-lg bg-success-500 px-4 py-2 text-sm font-medium text-white hover:bg-success-600 transition">
            Yeni Dosya Yükle
        </button>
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
    
    <!-- Medya Dosyaları Grid -->
    <div class="bg-white rounded-lg border border-gray-200 shadow-sm overflow-hidden">
        <div class="p-4 bg-gray-50 border-b border-gray-200 flex justify-between items-center">
            <h2 class="text-lg font-medium text-gray-800">Medya Dosyaları</h2>
            <div class="flex items-center">
                <input type="text" id="mediaSearch" placeholder="Dosya ara..." class="rounded-lg border border-gray-300 p-2 text-sm mr-2 focus:border-success-300 focus:ring-0">
                <select id="mediaFilter" class="rounded-lg border border-gray-300 p-2 text-sm focus:border-success-300 focus:ring-0">
                    <option value="all">Tümü</option>
                    <option value="image">Görseller</option>
                    <option value="document">Dokümanlar</option>
                </select>
            </div>
        </div>
        
        <?php if (count($mediaFiles) > 0): ?>
        <div class="p-4 grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-5 xl:grid-cols-6 gap-4" id="mediaGrid">
            <?php foreach ($mediaFiles as $media): ?>
            <div class="media-item" data-name="<?php echo strtolower($media['name']); ?>" data-type="<?php echo strpos($media['type'], 'image/') === 0 ? 'image' : 'document'; ?>">
                <div class="bg-white rounded-lg border border-gray-200 overflow-hidden shadow-sm hover:shadow-md transition-shadow">
                    <div class="aspect-w-1 aspect-h-1 relative bg-gray-100 flex items-center justify-center" style="height: 150px;">
                        <?php if (strpos($media['type'], 'image/') === 0): ?>
                        <img src="<?php echo $media['url']; ?>" alt="<?php echo $media['name']; ?>" class="object-cover w-full h-full">
                        <?php else: ?>
                        <div class="text-center p-2">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-16 w-16 mx-auto text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                            </svg>
                            <p class="text-xs text-gray-500 mt-2 truncate"><?php echo pathinfo($media['name'], PATHINFO_EXTENSION); ?></p>
                        </div>
                        <?php endif; ?>
                    </div>
                    <div class="p-2">
                        <p class="text-xs font-medium text-gray-700 truncate" title="<?php echo $media['name']; ?>"><?php echo $media['name']; ?></p>
                        <p class="text-xs text-gray-500"><?php echo formatSize($media['size']); ?></p>
                        
                        <div class="flex justify-between items-center mt-2">
                            <button type="button" class="copy-path-btn text-xs text-blue-600 hover:text-blue-800" data-path="<?php echo $media['path']; ?>">
                                Yolu Kopyala
                            </button>
                            <a href="?delete=<?php echo $media['name']; ?>" class="text-xs text-red-600 hover:text-red-800" onclick="return confirm('Bu dosyayı silmek istediğinize emin misiniz?')">
                                Sil
                            </a>
                        </div>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php else: ?>
        <div class="py-20 text-center">
            <svg xmlns="http://www.w3.org/2000/svg" class="h-16 w-16 mx-auto text-gray-400 mb-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z" />
            </svg>
            <h3 class="text-xl font-bold text-gray-900 mb-2">Henüz medya dosyası yüklenmemiş</h3>
            <p class="text-gray-600 mb-6">Sitede kullanmak için görseller ve dokümanlar yükleyebilirsiniz.</p>
            <button id="emptyAddBtn" class="inline-flex items-center justify-center rounded-md border border-transparent bg-success-500 px-4 py-2 text-sm font-medium text-white hover:bg-success-600 transition">Dosya Yükle</button>
        </div>
        <?php endif; ?>
    </div>
    
    <!-- Dosya Yükleme Modalı -->
    <div id="addMediaModal" class="hidden fixed inset-0 bg-black bg-opacity-50 z-50 flex items-center justify-center">
        <div class="bg-white rounded-lg shadow-xl max-w-md w-full">
            <div class="flex justify-between items-center p-4 border-b">
                <h3 class="text-lg font-semibold text-gray-900">Yeni Dosya Yükle</h3>
                <button type="button" class="close-modal text-gray-400 hover:text-gray-500">
                    <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                    </svg>
                </button>
            </div>
            
            <form action="" method="POST" enctype="multipart/form-data" class="p-4">
                <div class="mb-4">
                    <label for="media_file" class="block text-sm font-medium text-gray-700 mb-1">Dosya Seçin</label>
                    <input type="file" id="media_file" name="media_file" required class="w-full rounded-lg border border-gray-300 p-2 text-sm focus:border-success-300 focus:ring-0">
                    <p class="mt-1 text-xs text-gray-500">İzin verilen dosya türleri: JPG, JPEG, PNG, GIF, SVG, PDF, DOC, DOCX, XLS, XLSX, CSV. Max 5MB.</p>
                </div>
                
                <div class="flex justify-end space-x-3 mt-6">
                    <button type="button" class="close-modal px-4 py-2 text-sm font-medium text-gray-700 bg-white border border-gray-300 rounded-md hover:bg-gray-50">
                        İptal
                    </button>
                    <button type="submit" name="upload_media" class="px-4 py-2 text-sm font-medium text-white bg-success-500 border border-transparent rounded-md hover:bg-success-600">
                        Yükle
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Dosya yükleme modalı
    const addMediaModal = document.getElementById('addMediaModal');
    const addNewMediaBtn = document.getElementById('addNewMediaBtn');
    const emptyAddBtn = document.getElementById('emptyAddBtn');
    const closeModalBtns = document.querySelectorAll('.close-modal');
    
    // Modal açma butonları
    if (addNewMediaBtn) {
        addNewMediaBtn.addEventListener('click', function() {
            addMediaModal.classList.remove('hidden');
        });
    }
    
    if (emptyAddBtn) {
        emptyAddBtn.addEventListener('click', function() {
            addMediaModal.classList.remove('hidden');
        });
    }
    
    // Modal kapatma butonları
    closeModalBtns.forEach(btn => {
        btn.addEventListener('click', function() {
            addMediaModal.classList.add('hidden');
        });
    });
    
    // Modal dışına tıklama ile kapatma
    window.addEventListener('click', function(event) {
        if (event.target === addMediaModal) {
            addMediaModal.classList.add('hidden');
        }
    });
    
    // Dosya yolu kopyalama butonları
    const copyPathBtns = document.querySelectorAll('.copy-path-btn');
    
    copyPathBtns.forEach(btn => {
        btn.addEventListener('click', function() {
            const path = this.getAttribute('data-path');
            navigator.clipboard.writeText(path).then(() => {
                // Geçici "Kopyalandı!" mesajı
                const originalText = this.textContent;
                this.textContent = 'Kopyalandı!';
                setTimeout(() => {
                    this.textContent = originalText;
                }, 1500);
            });
        });
    });
    
    // Arama ve filtreleme
    const mediaSearch = document.getElementById('mediaSearch');
    const mediaFilter = document.getElementById('mediaFilter');
    const mediaItems = document.querySelectorAll('.media-item');
    
    function filterMedia() {
        const searchTerm = mediaSearch.value.toLowerCase();
        const filterType = mediaFilter.value;
        
        mediaItems.forEach(item => {
            const name = item.getAttribute('data-name');
            const type = item.getAttribute('data-type');
            
            const matchesSearch = name.includes(searchTerm);
            const matchesFilter = filterType === 'all' || type === filterType;
            
            if (matchesSearch && matchesFilter) {
                item.style.display = 'block';
            } else {
                item.style.display = 'none';
            }
        });
    }
    
    mediaSearch.addEventListener('keyup', filterMedia);
    mediaFilter.addEventListener('change', filterMedia);
});

// Dosya boyutunu formatlama fonksiyonu
function formatSize(bytes) {
    if (bytes < 1024) {
        return bytes + ' B';
    } else if (bytes < 1048576) {
        return (bytes / 1024).toFixed(1) + ' KB';
    } else {
        return (bytes / 1048576).toFixed(1) + ' MB';
    }
}
</script>

<?php
// Dosya boyutunu formatlama fonksiyonu
function formatSize($bytes) {
    if ($bytes < 1024) {
        return $bytes . ' B';
    } elseif ($bytes < 1048576) {
        return round($bytes / 1024, 1) . ' KB';
    } else {
        return round($bytes / 1048576, 1) . ' MB';
    }
}

include "admin_footer.php";
?>