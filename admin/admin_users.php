<?php
require_once '../includes/db_connect.php';
session_start();

// Kullanıcı oturum ve yetki kontrolü
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    header("Location: login.php");
    exit();
}

// Kullanıcı aktivite istatistiklerini toplama fonksiyonları
function getUserActivityStats($period = 'today') {
    global $conn;
    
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
    global $conn;
    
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
$stats = getUserActivityStats('today');
$activityLogs = getUserActivityLogs();
?>

<!DOCTYPE html>
<html lang="tr">
<head>
    <title>Kullanıcı İstatistikleri</title>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body class="bg-gray-100">
    <div class="container mx-auto p-6">
        <h1 class="text-3xl font-bold mb-6">Kullanıcı İstatistikleri</h1>

        <!-- Dönem Seçimi -->
        <div class="mb-6">
            <form method="GET" class="flex space-x-2">
                <select name="period" class="form-select">
                    <option value="today" <?php echo isset($_GET['period']) && $_GET['period'] == 'today' ? 'selected' : ''; ?>>Bugün</option>
                    <option value="this_week" <?php echo isset($_GET['period']) && $_GET['period'] == 'this_week' ? 'selected' : ''; ?>>Bu Hafta</option>
                    <option value="this_month" <?php echo isset($_GET['period']) && $_GET['period'] == 'this_month' ? 'selected' : ''; ?>>Bu Ay</option>
                </select>
                <button type="submit" class="btn btn-primary">Göster</button>
            </form>
        </div>

        <!-- Ana İstatistik Kartları -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6">
            <div class="bg-white rounded-lg shadow p-4">
                <h3 class="text-gray-500 text-sm">Toplam Ziyaret</h3>
                <p class="text-2xl font-bold"><?php echo number_format($stats['total_visits'], 0, ',', '.'); ?></p>
            </div>

            <div class="bg-white rounded-lg shadow p-4">
                <h3 class="text-gray-500 text-sm">Benzersiz Ziyaretçi</h3>
                <p class="text-2xl font-bold"><?php echo number_format($stats['unique_visitors'], 0, ',', '.'); ?></p>
            </div>

            <div class="bg-white rounded-lg shadow p-4">
                <h3 class="text-gray-500 text-sm">Ziyaret Edilen Sayfa</h3>
                <p class="text-2xl font-bold"><?php echo number_format($stats['unique_pages'], 0, ',', '.'); ?></p>
            </div>
        </div>

        <!-- Aktivite Türleri -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-6">
            <!-- Aktivite Türleri Grafiği -->
            <div class="bg-white rounded-lg shadow p-4">
                <h3 class="text-lg font-semibold mb-4">Aktivite Türleri</h3>
                <canvas id="activityTypesChart"></canvas>
            </div>

            <!-- En Çok Ziyaret Edilen Sayfalar -->
            <div class="bg-white rounded-lg shadow p-4">
                <h3 class="text-lg font-semibold mb-4">En Çok Ziyaret Edilen Sayfalar</h3>
                <table class="w-full">
                    <thead>
                        <tr class="bg-gray-100">
                            <th class="text-left p-2">Sayfa URL</th>
                            <th class="text-right p-2">Ziyaret Sayısı</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($stats['top_pages'] as $page): ?>
                        <tr class="border-b">
                            <td class="p-2"><?php echo htmlspecialchars($page['page_url']); ?></td>
                            <td class="p-2 text-right"><?php echo number_format($page['visit_count'], 0, ',', '.'); ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Detaylı Aktivite Logları -->
        <div class="bg-white rounded-lg shadow p-4">
            <h3 class="text-lg font-semibold mb-4">Detaylı Aktivite Logları</h3>
            <table class="w-full">
                <thead>
                    <tr class="bg-gray-100">
                        <th class="text-left p-2">Kullanıcı</th>
                        <th class="text-left p-2">Aktivite Türü</th>
                        <th class="text-left p-2">Sayfa</th>
                        <th class="text-left p-2">IP Adresi</th>
                        <th class="text-left p-2">Tarih</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($log = $activityLogs->fetch_assoc()): ?>
                    <tr class="border-b">
                        <td class="p-2">
                            <?php 
                            echo $log['first_name'] && $log['last_name'] 
                                ? htmlspecialchars($log['first_name'] . ' ' . $log['last_name'])
                                : 'Misafir'; 
                            ?>
                        </td>
                        <td class="p-2"><?php echo htmlspecialchars($log['activity_type']); ?></td>
                        <td class="p-2"><?php echo htmlspecialchars($log['page_url']); ?></td>
                        <td class="p-2"><?php echo htmlspecialchars($log['ip_address']); ?></td>
                        <td class="p-2"><?php echo htmlspecialchars($log['created_at']); ?></td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>

    <script>
        // Aktivite Türleri Grafiği
        const activityTypesData = {
            labels: [
                <?php 
                $activityTypes = $stats['activity_types'];
                $labels = [];
                $values = [];
                foreach ($activityTypes as $type) {
                    $labels[] = "'" . $type['activity_type'] . "'";
                    $values[] = $type['activity_count'];
                }
                echo implode(',', $labels);
                ?>
            ],
            datasets: [{
                label: 'Aktivite Türleri',
                data: [<?php echo implode(',', $values); ?>],
                backgroundColor: [
                    'rgba(255, 99, 132, 0.6)',
                    'rgba(54, 162, 235, 0.6)',
                    'rgba(255, 206, 86, 0.6)',
                    'rgba(75, 192, 192, 0.6)',
                    'rgba(153, 102, 255, 0.6)'
                ]
            }]
        };

        new Chart(document.getElementById('activityTypesChart'), {
            type: 'pie',
            data: activityTypesData,
            options: {
                responsive: true,
                plugins: {
                    legend: {
                        position: 'top',
                    }
                }
            }
        });
    </script>
</body>
</html>

<?php include "admin_footer.php"; ?>