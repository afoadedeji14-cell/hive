<?php
require_once __DIR__.'/../src/db.php';

// CSV export of accounts
header('Content-Type: text/csv');
header('Content-Disposition: attachment; filename="accounts.csv"');

$output = fopen('php://output', 'w');

// Header row
fputcsv($output, ['ID','Name','Role','Status','Created At']);

// Fetch accounts from DB
$stmt = $pdo->query("SELECT id,name,role,status,created_at FROM accounts ORDER BY created_at DESC");

while($row = $stmt->fetch(PDO::FETCH_ASSOC)){
    fputcsv($output, $row);
}

fclose($output);
exit;
