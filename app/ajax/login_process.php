<?php
session_start();
header('Content-Type: application/json');

require_once '../includes/db_config.php';

// JSON verisini al
$data = json_decode(file_get_contents('php://input'), true);

$response = ['success' => false, 'message' => ''];

try {
    // Veri kontrolü
    if (empty($data['email']) || empty($data['password'])) {
        throw new Exception('E-posta ve şifre gereklidir.');
    }

    // Kullanıcıyı bul
    $stmt = $pdo->prepare("SELECT id, email, password, first_name, last_name, status FROM users WHERE email = ?");
    $stmt->execute([$data['email']]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$user) {
        throw new Exception('E-posta veya şifre hatalı.');
    }

    // Şifre kontrolü
    if (!password_verify($data['password'], $user['password'])) {
        throw new Exception('E-posta veya şifre hatalı.');
    }

    // Hesap durumu kontrolü
    if ($user['status'] !== 'active') {
        throw new Exception('Hesabınız aktif değil.');
    }

    // Session oluştur
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['email'] = $user['email'];
    $_SESSION['name'] = $user['first_name'] . ' ' . $user['last_name'];

    $response['success'] = true;
    $response['message'] = 'Giriş başarılı!';

} catch (Exception $e) {
    $response['message'] = $e->getMessage();
}

echo json_encode($response);
?>