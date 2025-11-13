<?php
// src/db.php
error_reporting(E_ALL);
ini_set('display_errors', 1);

// === update these with values from your InfinityFree control panel ===
$host = 'sql311.infinityfree.com';      // e.g. sql211.epizy.com
$db   = 'if0_40394354_hiivenew';
$user = 'if0_40394354';
$pass = 'Boondock1245';
// =====================================================================

try {
    $pdo = new PDO("mysql:host=$host;dbname=$db;charset=utf8mb4", $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
    ]);
} catch (PDOException $e) {
    http_response_code(500);
    // helpful error for debugging during upload — remove display_errors in production
    echo json_encode(['error' => 'DB connection failed: ' . $e->getMessage()]);
    exit;
}
?>
