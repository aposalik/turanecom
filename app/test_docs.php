<?php
session_start();
require_once 'includes/db_config.php';

$user_id = $_SESSION['user_id'] ?? 25;
$filter_app_id = isset($_GET['app_id']) ? intval($_GET['app_id']) : null;

if (!$filter_app_id) {
    $stmt = $pdo->prepare("SELECT id FROM company_applications WHERE user_id = ? ORDER BY created_at DESC LIMIT 1");
    $stmt->execute([$user_id]);
    $first_app = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($first_app) {
        $filter_app_id = $first_app['id'];
    }
}

echo "User ID: $user_id<br>";
echo "Filter App ID: $filter_app_id<br><br>";

if ($filter_app_id) {
    $stmt = $pdo->prepare("
        SELECT cd.*, cd.created_at as uploaded_at, ca.company_name_1
        FROM company_documents cd
        JOIN company_applications ca ON cd.registration_id = ca.id
        WHERE ca.user_id = ? AND ca.id = ?
        ORDER BY cd.created_at DESC
    ");
    $stmt->execute([$user_id, $filter_app_id]);
    $admin_uploaded_documents = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "Count: " . count($admin_uploaded_documents) . "<br><br>";
    echo "<pre>";
    print_r($admin_uploaded_documents);
    echo "</pre>";
}
?>
