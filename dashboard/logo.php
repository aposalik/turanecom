<?php
// Mevcut alan adını al
$current_domain = $_SERVER['HTTP_HOST'];

// Veritabanından ilgili domain için logo bilgisini çek
$logoQuery = "SELECT logo_url FROM site_credentials WHERE domain_name = ? AND is_active = 1 LIMIT 1";
$stmt = $conn->prepare($logoQuery);
$stmt->bind_param("s", $current_domain);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    // Veritabanında eşleşen domain bulundu
    $credential = $result->fetch_assoc();
    $logo_path = $credential['logo_url'] ? $credential['logo_url'] : 'turanecom-08.png';
} else {
    // Eşleşen domain yoksa default logo
    $logo_path = 'turanecom-08.png';
}
?>

<img
    src="<?php echo $logo_path; ?>"
    class="block dark:hidden"
    alt="logo"
/>