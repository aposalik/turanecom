<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}
require_once 'includes/db_config.php';
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Avantajlar</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>body { font-family: 'Inter', sans-serif; }</style>
</head>
<body class="bg-gray-50">
    <div class="flex h-screen overflow-hidden">
        <?php include 'includes/left-menu.php'; ?>
        <main class="flex-1 overflow-auto">
            <header class="bg-white border-b border-gray-100 sticky top-0 z-10">
                <div class="flex items-center justify-between px-4 lg:px-8 py-4">
                    <h1 class="text-xl lg:text-2xl font-semibold text-gray-900">Avantajlar</h1>
                </div>
            </header>
            <div class="p-4 lg:p-8">
                <div class="bg-white rounded-xl shadow-sm p-6">
                    <p class="text-gray-600">Avantajlar sayfası yakında aktif olacak.</p>
                </div>
            </div>
        </main>
    </div>
</body>
</html>
