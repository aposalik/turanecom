<?php



session_start();
header('Content-Type: application/json');
require_once '../includes/db_config.php';





// JSON verisini al
$data = json_decode(file_get_contents('php://input'), true);

$response = ['success' => false, 'message' => ''];

try {
    // Veri kontrolü
    if (empty($data['first_name']) || empty($data['last_name']) || empty($data['email']) || empty($data['password'])) {
        throw new Exception('Lütfen tüm zorunlu alanları doldurun.');
    }

    // E-posta kontrolü
    $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
    $stmt->execute([$data['email']]);
    if ($stmt->rowCount() > 0) {
        throw new Exception('Bu e-posta adresi zaten kayıtlı.');
    }

    // Şifreyi hashle
    $hashedPassword = password_hash($data['password'], PASSWORD_DEFAULT);

    // Kullanıcıyı kaydet
    $stmt = $pdo->prepare("INSERT INTO users (first_name, last_name, email, phone, password, status) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->execute([
        $data['first_name'],
        $data['last_name'],
        $data['email'],
        $data['phone'] ?? null,
        $hashedPassword,
        'active'
    ]);

    $response['success'] = true;
    $response['message'] = 'Kayıt başarılı!';

} catch (Exception $e) {
    $response['message'] = $e->getMessage();
}

echo json_encode($response);
?>