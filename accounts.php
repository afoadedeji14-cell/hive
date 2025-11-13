<?php
require_once __DIR__.'/../src/db.php';
header('Content-Type: application/json');

if ($_GET['action'] === 'list') {
  $stmt = $pdo->query("SELECT id,name,role,status FROM accounts ORDER BY created_at DESC LIMIT 20");
  echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
  exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $data = json_decode(file_get_contents('php://input'), true);
  if ($data['action'] === 'toggle') {
    $id = intval($data['id']);
    $current = $pdo->query("SELECT status FROM accounts WHERE id=$id")->fetchColumn();
    $new = ($current === 'active') ? 'suspended' : 'active';
    $pdo->prepare("UPDATE accounts SET status=? WHERE id=?")->execute([$new,$id]);
    $pdo->prepare("INSERT INTO audit_logs (actor,action) VALUES ('Admin','Changed status of user $id to $new')")->execute();
    echo json_encode(['success'=>true]);
    exit;
  }
}
