<?php
require_once '../includes/db_connect.php';
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    header("Location: login.php");
    exit();
}

$payment_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($payment_id > 0) {
    $stmt = $conn->prepare("UPDATE transactions SET status = 'completed' WHERE id = ? AND status = 'pending'");
    $stmt->bind_param("i", $payment_id);
    
    if ($stmt->execute() && $stmt->affected_rows > 0) {
        $_SESSION['success_message'] = "🎉 Ödeme başarıyla onaylandı!";
    } else {
        $_SESSION['error_message'] = "⚠️ Ödeme onaylanırken bir hata oluştu.";
    }
}

header("Location: admin_payments.php");
exit();
?>
