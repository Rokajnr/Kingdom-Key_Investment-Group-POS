<?php
$home   = dirname(__DIR__, 2);                       // adjust if needed so this points to /home/youruser
$secret = trim(file_get_contents($home . '/deploy/secret.txt'));
$body   = file_get_contents('php://input');
$sig    = $_SERVER['HTTP_X_HUB_SIGNATURE_256'] ?? '';

// Reject anything not signed by GitHub with our secret
if (!hash_equals('sha256=' . hash_hmac('sha256', $body, $secret), $sig)) {
    http_response_code(403); exit('Forbidden');
}

$event = $_SERVER['HTTP_X_GITHUB_EVENT'] ?? '';
if ($event === 'ping') { exit('pong'); }

$payload = json_decode($body, true);
if ($event !== 'push' || ($payload['ref'] ?? '') !== 'refs/heads/main') {
    exit('Ignored');                                 // only deploy pushes to main
}

$log = $home . '/deploy/deploy.log';
shell_exec('/bin/bash ' . escapeshellarg($home . '/deploy/deploy.sh') . ' >> ' . escapeshellarg($log) . ' 2>&1 &');
echo 'Deploy started';