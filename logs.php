<?php
require_once __DIR__.'/../src/db.php';
header('Content-Type: text/event-stream');
header('Cache-Control: no-cache');
header('Connection: keep-alive');

while (true) {
  $stmt = $pdo->query("SELECT actor,action,created_at FROM audit_logs ORDER BY id DESC LIMIT 1");
  $log = $stmt->fetch(PDO::FETCH_ASSOC);
  echo "data: ".json_encode($log)."\n\n";
  ob_flush();
  flush();
  sleep(3);
}
