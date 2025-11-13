<?php
// api.php
error_reporting(E_ALL);
ini_set('display_errors', 1);
header('Content-Type: application/json');
require_once __DIR__ . '/src/db.php';

// Support both PATH_INFO and ?route=...
$path = '/';
if (!empty($_SERVER['PATH_INFO'])) {
    $path = trim($_SERVER['PATH_INFO'], '/');
} elseif (!empty($_GET['route'])) {
    $path = trim($_GET['route'], '/');
} else {
    // try parsing REQUEST_URI for /api.php/route style
    $uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
    $script = $_SERVER['SCRIPT_NAME'];
    if (strpos($uri, $script) === 0) {
        $path = trim(substr($uri, strlen($script)), '/');
    }
}

$method = $_SERVER['REQUEST_METHOD'];
$body = json_decode(file_get_contents('php://input'), true) ?: $_POST ?: [];

switch ($path) {

    // ---------- Accounts ----------
    case $path === 'accounts' && $method === 'GET':
        $q = isset($_GET['q']) ? $_GET['q'] : '';
        if ($q !== '') {
            $stmt = $pdo->prepare("SELECT * FROM accounts WHERE name LIKE ? OR email LIKE ? ORDER BY created_at DESC LIMIT 200");
            $like = "%$q%";
            $stmt->execute([$like, $like]);
        } else {
            $stmt = $pdo->query("SELECT * FROM accounts ORDER BY created_at DESC LIMIT 500");
        }
        echo json_encode($stmt->fetchAll());
        break;

    case $path === 'accounts' && $method === 'POST':
        $name = $body['name'] ?? null;
        $email = $body['email'] ?? null;
        $role = $body['role'] ?? 'Viewer';
        $status = $body['status'] ?? 'pending';
        if (!$name || !$email) {
            http_response_code(400);
            echo json_encode(['error' => 'name and email are required']);
            break;
        }
        $stmt = $pdo->prepare('INSERT INTO accounts (name,email,role,status) VALUES (?,?,?,?)');
        $stmt->execute([$name,$email,$role,$status]);
        $id = $pdo->lastInsertId();
        // log audit
        $pdo->prepare('INSERT INTO audit_logs (actor,action,target_type,target_id,severity) VALUES (?,?,?,?,?)')
            ->execute(['system','create_account','accounts',$id,'info']);
        $new = $pdo->prepare('SELECT * FROM accounts WHERE id = ?')->execute([$id]);
        // return created row
        $r = $pdo->query("SELECT * FROM accounts WHERE id = $id")->fetchAll();
        echo json_encode(['success'=>true,'id'=>$id]);
        break;

    // ---------- Metrics ----------
    case $path === 'metrics' && $method === 'GET':
        $stmt = $pdo->query('SELECT * FROM system_metrics ORDER BY ts DESC LIMIT 50');
        echo json_encode($stmt->fetchAll());
        break;

    case $path === 'metrics' && $method === 'POST':
        $metric_name = $body['metric_name'] ?? null;
        $value = isset($body['value']) ? floatval($body['value']) : null;
        if (!$metric_name || $value === null) {
            http_response_code(400);
            echo json_encode(['error' => 'metric_name and value required']);
            break;
        }
        $stmt = $pdo->prepare('INSERT INTO system_metrics (metric_name,value) VALUES (?,?)');
        $stmt->execute([$metric_name,$value]);
        // append to metrics.log for SSE
        file_put_contents(__DIR__.'/metrics.log', json_encode(['metric_name'=>$metric_name,'value'=>$value,'ts'=>date('c')])."\n", FILE_APPEND | LOCK_EX);
        echo json_encode(['success'=>true]);
        break;

    // ---------- Logs ----------
    case $path === 'logs' && $method === 'GET':
        $stmt = $pdo->query('SELECT * FROM audit_logs ORDER BY created_at DESC LIMIT 200');
        echo json_encode($stmt->fetchAll());
        break;

    // ---------- Approvals ----------
    case $path === 'approvals' && $method === 'GET':
        // list pending approvals joined with accounts
        $stmt = $pdo->query("SELECT a.*, ap.id AS approval_id, ap.decision, ap.reason, ap.created_at AS requested_at
                             FROM approvals ap
                             JOIN accounts a ON ap.account_id = a.id
                             ORDER BY ap.created_at DESC");
        echo json_encode($stmt->fetchAll());
        break;

    case $path === 'approvals' && $method === 'POST':
        // create approval request for an account
        $account_id = $body['account_id'] ?? null;
        if (!$account_id) { http_response_code(400); echo json_encode(['error'=>'account_id required']); break; }
        $stmt = $pdo->prepare('INSERT INTO approvals (account_id,decision,reason) VALUES (?,?,?)');
        $stmt->execute([$account_id,'pending',$body['reason'] ?? null]);
        echo json_encode(['success'=>true]);
        break;

    case $path === 'approvals/decide' && $method === 'POST':
        // decide approval: { approval_id, decision: approved|rejected, reason }
        $approval_id = $body['approval_id'] ?? null;
        $decision = $body['decision'] ?? null;
        if (!$approval_id || !$decision) { http_response_code(400); echo json_encode(['error'=>'approval_id and decision required']); break; }
        $stmt = $pdo->prepare('UPDATE approvals SET decision = ?, reason = ?, decision_at = NOW() WHERE id = ?');
        $stmt->execute([$decision, $body['reason'] ?? null, $approval_id]);
        echo json_encode(['success'=>true]);
        break;

    // ---------- Settings (simple) ----------
    case $path === 'settings' && $method === 'GET':
        // You can store settings in a settings table; for now return static defaults
        echo json_encode(['site_name'=>'TrustedAccounts (hiive)','mfa_required'=>true,'roles'=>['Admin','Moderator','Viewer']]);
        break;

    default:
        http_response_code(404);
        echo json_encode(['error'=>'Endpoint not found','path'=>$path]);
        break;
}
?>
