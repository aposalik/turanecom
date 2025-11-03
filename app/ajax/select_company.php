<?php
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Oturum bulunamadı']);
    exit;
}

require_once '../includes/db_config.php';

// DEBUG
error_log("Before update - Session ID: " . session_id());
error_log("Before update - Active Company ID: " . ($_SESSION['active_company_id'] ?? 'NULL'));

try {
    // POST verisini al
    $data = json_decode(file_get_contents('php://input'), true);
    
    $type = $data['type'] ?? null;
    $id = $data['id'] ?? null;
    
    if (!$type || !$id) {
        echo json_encode(['success' => false, 'message' => 'Geçersiz parametre']);
        exit;
    }
    
    // Seçilen şirketi veya başvuruyu doğrula
    if ($type === 'company') {
        $stmt = $pdo->prepare("SELECT id FROM companies WHERE id = ? AND user_id = ?");
        $stmt->execute([$id, $_SESSION['user_id']]);
        if (!$stmt->fetch()) {
            echo json_encode(['success' => false, 'message' => 'Şirket bulunamadı']);
            exit;
        }
    } else if ($type === 'application') {
        $stmt = $pdo->prepare("SELECT id FROM company_applications WHERE id = ? AND user_id = ?");
        $stmt->execute([$id, $_SESSION['user_id']]);
        if (!$stmt->fetch()) {
            echo json_encode(['success' => false, 'message' => 'Başvuru bulunamadı']);
            exit;
        }
    } else {
        echo json_encode(['success' => false, 'message' => 'Geçersiz tür']);
        exit;
    }
    
    // Session'a kaydet
    $_SESSION['active_company_id'] = $id;
    $_SESSION['active_company_type'] = $type;
    
    // DEBUG
    error_log("After update - Active Company ID: " . $_SESSION['active_company_id']);
    error_log("After update - Active Company Type: " . $_SESSION['active_company_type']);
    
    // Force session write
    session_write_close();
    
    echo json_encode(['success' => true, 'debug' => ['id' => $id, 'type' => $type, 'session_id' => session_id()]]);
    
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Bir hata oluştu: ' . $e->getMessage()]);
}
