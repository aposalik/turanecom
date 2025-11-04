<?php
require_once '../includes/db_connect.php';
session_start();

// Kullanıcı oturum ve yetki kontrolü
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    header("Location: login.php");
    exit();
}

// Check if user_activity_log table exists
$tableExists = false;
try {
    $checkTable = $conn->query("SHOW TABLES LIKE 'user_activity_log'");
    $tableExists = $checkTable && $checkTable->num_rows > 0;
} catch (Exception $e) {
    $tableExists = false;
}

// Kullanıcı aktivite istatistiklerini toplama fonksiyonları
function getUserActivityStats($period = 'today') {
    global $conn, $tableExists;
    
    if (!$tableExists) {
        return [
            'total_visits' => 0,
            'unique_visitors' => 0,
            'unique_pages' => 0,
            'top_pages' => [],
            'activity_types' => []
        ];
    }
    
    switch($period) {
        case 'today':
            $dateCondition = "DATE(created_at) = CURRENT_DATE";
            break;
        case 'this_week':
            $dateCondition = "created_at >= DATE_SUB(CURRENT_DATE, INTERVAL 7 DAY)";
            break;
        case 'this_month':
            $dateCondition = "MONTH(created_at) = MONTH(CURRENT_DATE) AND YEAR(created_at) = YEAR(CURRENT_DATE)";
            break;
        default:
            $dateCondition = "1=1";
    }
    
    $stats = [];
    
    // Toplam ziyaret sayısı
    $query = "SELECT COUNT(*) as total_visits, 
                     COUNT(DISTINCT user_id) as unique_visitors, 
                     COUNT(DISTINCT page_url) as unique_pages
              FROM user_activity_log
              WHERE $dateCondition";
    $result = $conn->query($query);
    $stats = $result->fetch_assoc();
    
    // En çok ziyaret edilen sayfalar
    $pageQuery = "SELECT page_url, COUNT(*) as visit_count
                  FROM user_activity_log
                  WHERE $dateCondition
                  GROUP BY page_url
                  ORDER BY visit_count DESC
                  LIMIT 10";
    $pageResult = $conn->query($pageQuery);
    $stats['top_pages'] = [];
    while ($row = $pageResult->fetch_assoc()) {
        $stats['top_pages'][] = $row;
    }
    
    // Aktivite türleri
    $activityQuery = "SELECT activity_type, COUNT(*) as activity_count
                      FROM user_activity_log
                      WHERE $dateCondition
                      GROUP BY activity_type
                      ORDER BY activity_count DESC";
    $activityResult = $conn->query($activityQuery);
    $stats['activity_types'] = [];
    while ($row = $activityResult->fetch_assoc()) {
        $stats['activity_types'][] = $row;
    }
    
    return $stats;
}

// Detaylı kullanıcı aktivite logları
function getUserActivityLogs($limit = 50) {
    global $conn, $tableExists;
    
    if (!$tableExists) {
        return $conn->query("SELECT NULL LIMIT 0");
    }
    
    $query = "SELECT ul.*, u.first_name, u.last_name, u.email
              FROM user_activity_log ul
              LEFT JOIN users u ON ul.user_id = u.id
              ORDER BY ul.created_at DESC
              LIMIT ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $limit);
    $stmt->execute();
    return $stmt->get_result();
}

// Sayfa başlığı ve header
$pageTitle = "Kullanıcı İstatistikleri";
include "header.php";

// Varsayılan olarak bugünün istatistiklerini al
$period = $_GET['period'] ?? 'today';
$stats = getUserActivityStats($period);
$activityLogs = getUserActivityLogs();
?>

<div class="p-6">
    <!-- Sayfa Başlığı -->
    <div class="mb-8 flex items-center justify-between">
        <div>
            <h1 class="text-3xl font-bold text-gray-900">Kullanıcı İstatistikleri</h1>
            <p class="text-gray-500 mt-1">Kullanıcı aktivitelerini ve ziyaret istatistiklerini görüntüleyin</p>
        </div>
        
        <!-- Dönem Seçimi -->
        <form method="GET" class="flex items-center space-x-3">
            <select name="period" class="px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-colors">
                <option value="today" <?php echo $period == 'today' ? 'selected' : ''; ?>>Bugün</option>
                <option value="this_week" <?php echo $period == 'this_week' ? 'selected' : ''; ?>>Bu Hafta</option>
                <option value="this_month" <?php echo $period == 'this_month' ? 'selected' : ''; ?>>Bu Ay</option>
            </select>
            <button type="submit" class="px-6 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition-colors font-semibold shadow-sm">
                Göster
            </button>
        </form>
    </div>

    <?php if (!$tableExists): ?>
    <!-- Tablo Yok Uyarısı -->
    <div class="bg-yellow-50 border-l-4 border-yellow-500 p-6 rounded-lg shadow-sm mb-8">
        <div class="flex items-center">
            <svg class="w-6 h-6 text-yellow-500 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
            </svg>
            <div>
                <h3 class="text-yellow-800 font-semibold">Aktivite Takip Sistemi Kurulmamış</h3>
                <p class="text-yellow-700 text-sm mt-1">user_activity_log tablosu bulunamadı. İstatistikler gösterilemiyor.</p>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- Ana İstatistik Kartları -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
        <div class="bg-white rounded-xl p-6 shadow-sm border border-gray-100">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm text-gray-500 mb-1">Toplam Ziyaret</p>
                    <p class="text-3xl font-bold text-gray-900"><?php echo number_format($stats['total_visits'], 0, ',', '.'); ?></p>
                </div>
                <div class="w-12 h-12 bg-blue-100 rounded-lg flex items-center justify-center">
                    <svg class="w-6 h-6 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                    </svg>
                </div>
            </div>
        </div>

        <div class="bg-white rounded-xl p-6 shadow-sm border border-gray-100">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm text-gray-500 mb-1">Benzersiz Ziyaretçi</p>
                    <p class="text-3xl font-bold text-gray-900"><?php echo number_format($stats['unique_visitors'], 0, ',', '.'); ?></p>
                </div>
                <div class="w-12 h-12 bg-green-100 rounded-lg flex items-center justify-center">
                    <svg class="w-6 h-6 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"/>
                    </svg>
                </div>
            </div>
        </div>

        <div class="bg-white rounded-xl p-6 shadow-sm border border-gray-100">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm text-gray-500 mb-1">Ziyaret Edilen Sayfa</p>
                    <p class="text-3xl font-bold text-gray-900"><?php echo number_format($stats['unique_pages'], 0, ',', '.'); ?></p>
                </div>
                <div class="w-12 h-12 bg-purple-100 rounded-lg flex items-center justify-center">
                    <svg class="w-6 h-6 text-purple-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                    </svg>
                </div>
            </div>
        </div>
    </div>

    <!-- Aktivite Türleri ve En Çok Ziyaret Edilen Sayfalar -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-8">
        <!-- Aktivite Türleri Grafiği -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
            <h3 class="text-xl font-bold text-gray-900 mb-6">Aktivite Türleri</h3>
            <?php if (!empty($stats['activity_types'])): ?>
            <canvas id="activityTypesChart" class="max-h-80"></canvas>
            <?php else: ?>
            <div class="py-12 text-center">
                <svg class="w-16 h-16 mx-auto text-gray-300 mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/>
                </svg>
                <p class="text-gray-500">Henüz aktivite verisi bulunmuyor</p>
            </div>
            <?php endif; ?>
        </div>

        <!-- En Çok Ziyaret Edilen Sayfalar -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
            <h3 class="text-xl font-bold text-gray-900 mb-6">En Çok Ziyaret Edilen Sayfalar</h3>
            <?php if (!empty($stats['top_pages'])): ?>
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead>
                        <tr class="border-b border-gray-200">
                            <th class="text-left py-3 px-2 text-xs font-semibold text-gray-600 uppercase">Sayfa URL</th>
                            <th class="text-right py-3 px-2 text-xs font-semibold text-gray-600 uppercase">Ziyaret</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        <?php foreach ($stats['top_pages'] as $page): ?>
                        <tr class="hover:bg-gray-50 transition-colors">
                            <td class="py-3 px-2 text-sm">
                                <a href="<?php echo htmlspecialchars($page['page_url']); ?>" target="_blank" class="text-blue-600 hover:text-blue-800 hover:underline flex items-center">
                                    <?php echo htmlspecialchars($page['page_url']); ?>
                                    <svg class="w-3 h-3 ml-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/>
                                    </svg>
                                </a>
                            </td>
                            <td class="py-3 px-2 text-sm text-gray-900 text-right font-semibold"><?php echo number_format($page['visit_count'], 0, ',', '.'); ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php else: ?>
            <div class="py-12 text-center">
                <svg class="w-16 h-16 mx-auto text-gray-300 mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                </svg>
                <p class="text-gray-500">Henüz sayfa ziyareti bulunmuyor</p>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Detaylı Aktivite Logları -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-200">
            <h3 class="text-xl font-bold text-gray-900">Detaylı Aktivite Logları</h3>
        </div>
        <?php if ($activityLogs && $activityLogs->num_rows > 0): ?>
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead>
                    <tr class="bg-gray-50 border-b border-gray-200">
                        <th class="px-6 py-4 text-left text-xs font-semibold text-gray-600 uppercase">Kullanıcı</th>
                        <th class="px-6 py-4 text-left text-xs font-semibold text-gray-600 uppercase">Aktivite Türü</th>
                        <th class="px-6 py-4 text-left text-xs font-semibold text-gray-600 uppercase">Sayfa</th>
                        <th class="px-6 py-4 text-left text-xs font-semibold text-gray-600 uppercase">IP Adresi</th>
                        <th class="px-6 py-4 text-left text-xs font-semibold text-gray-600 uppercase">Tarih</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200">
                    <?php while ($log = $activityLogs->fetch_assoc()): ?>
                    <tr class="hover:bg-gray-50 transition-colors">
                        <td class="px-6 py-4 text-sm text-gray-900">
                            <?php 
                            echo $log['first_name'] && $log['last_name'] 
                                ? htmlspecialchars($log['first_name'] . ' ' . $log['last_name'])
                                : '<span class="text-gray-500">Misafir</span>'; 
                            ?>
                        </td>
                        <td class="px-6 py-4">
                            <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold bg-blue-100 text-blue-800">
                                <?php echo htmlspecialchars($log['activity_type']); ?>
                            </span>
                        </td>
                        <td class="px-6 py-4 text-sm">
                            <a href="<?php echo htmlspecialchars($log['page_url']); ?>" target="_blank" class="text-blue-600 hover:text-blue-800 hover:underline inline-flex items-center">
                                <?php echo htmlspecialchars($log['page_url']); ?>
                                <svg class="w-3 h-3 ml-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/>
                                </svg>
                            </a>
                        </td>
                        <td class="px-6 py-4 text-sm text-gray-600 font-mono"><?php echo htmlspecialchars($log['ip_address']); ?></td>
                        <td class="px-6 py-4 text-sm text-gray-600"><?php echo date('d.m.Y H:i', strtotime($log['created_at'])); ?></td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
        <?php else: ?>
        <div class="py-20 text-center">
            <svg class="w-16 h-16 mx-auto text-gray-300 mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/>
            </svg>
            <h3 class="text-lg font-semibold text-gray-900 mb-2">Henüz aktivite logu yok</h3>
            <p class="text-gray-500">Kullanıcı aktiviteleri burada görüntülenecek</p>
        </div>
        <?php endif; ?>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
<?php if (!empty($stats['activity_types'])): ?>
// Aktivite Türleri Grafiği
const activityTypesData = {
    labels: [
        <?php 
        $activityTypes = $stats['activity_types'];
        $labels = [];
        $values = [];
        $colors = [
            'rgba(59, 130, 246, 0.8)',   // Blue
            'rgba(16, 185, 129, 0.8)',   // Green
            'rgba(249, 115, 22, 0.8)',   // Orange
            'rgba(139, 92, 246, 0.8)',   // Purple
            'rgba(236, 72, 153, 0.8)',   // Pink
            'rgba(234, 179, 8, 0.8)',    // Yellow
            'rgba(239, 68, 68, 0.8)',    // Red
            'rgba(20, 184, 166, 0.8)',   // Teal
            'rgba(251, 146, 60, 0.8)',   // Amber
            'rgba(168, 85, 247, 0.8)'    // Violet
        ];
        $bgColors = [];
        $index = 0;
        foreach ($activityTypes as $type) {
            $labels[] = "'" . addslashes($type['activity_type']) . "'";
            $values[] = $type['activity_count'];
            $bgColors[] = "'" . $colors[$index % count($colors)] . "'";
            $index++;
        }
        echo implode(',', $labels);
        ?>
    ],
    datasets: [{
        label: 'Aktivite Sayısı',
        data: [<?php echo implode(',', $values); ?>],
        backgroundColor: [<?php echo implode(',', $bgColors); ?>],
        borderWidth: 0
    }]
};

new Chart(document.getElementById('activityTypesChart'), {
    type: 'doughnut',
    data: activityTypesData,
    options: {
        responsive: true,
        maintainAspectRatio: true,
        plugins: {
            legend: {
                position: 'bottom',
                labels: {
                    padding: 15,
                    font: {
                        size: 12
                    }
                }
            }
        }
    }
});
<?php endif; ?>
</script>

<?php include "admin_footer.php"; ?>
