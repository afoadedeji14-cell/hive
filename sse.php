<?php
// sse.php
// Keep this script uploaded to htdocs/sse.php
header('Content-Type: text/event-stream');
header('Cache-Control: no-cache');
header('Access-Control-Allow-Origin: *');

$logFile = __DIR__ . '/metrics.log';
$lastPos = 0;

// long-running loop — InfinityFree allows it but limits may apply; keep interval modest
while (true) {
    clearstatcache(false, $logFile);
    $size = file_exists($logFile) ? filesize($logFile) : 0;
    if ($size > $lastPos) {
        $fh = fopen($logFile, 'r');
        fseek($fh, $lastPos);
        while (($line = fgets($fh)) !== false) {
            echo "event: metric\n";
            echo "data: " . trim($line) . "\n\n";
            @ob_flush(); flush();
        }
        $lastPos = ftell($fh);
        fclose($fh);
    }
    // Sleep a bit to avoid high CPU; SSE polling interval ~2s
    sleep(2);
}
?>
