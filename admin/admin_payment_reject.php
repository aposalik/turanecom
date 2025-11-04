<?php
require_once '../includes/db_connect.php';
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    header("Location: login.php");
    exit();
}

$payment_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$reason = isset($_GET['reason']) ? $_GET['reason'] : 'Belirtilmedi';

if ($payment_id > 0) {
    // Only update if status is pending
    $stmt = $conn->prepare("UPDATE transactions SET status = 'cancelled' WHERE id = ? AND status = 'pending'");
    $stmt->bind_param("i", $payment_id);
    
    if ($stmt->execute() && $stmt->affected_rows > 0) {
        $_SESSION['success_message'] = "❌ Ödeme reddedildi: " . htmlspecialchars($reason);
    } else {
        $_SESSION['error_message'] = "⚠️ Ödeme reddedilirken bir hata oluştu.";
    }
}

header("Location: admin_payments.php");
exit();
?>
