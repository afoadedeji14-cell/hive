<?php
require_once __DIR__.'/../src/db.php';
header('Content-Type: application/json');

$active = $pdo->query("SELECT COUNT(*) FROM accounts WHERE status='active'")->fetchColumn();
$suspended = $pdo->query("SELECT COUNT(*) FROM accounts WHERE status='suspended'")->fetchColumn();
echo json_encode(['active'=>$active,'suspended'=>$suspended]);
