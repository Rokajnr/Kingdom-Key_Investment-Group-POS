<?php
/*
 * GitHub webhook: deploys a push to main by running ~/deploy/deploy.sh.
 *
 * Needs, outside the web root (in $home/deploy/):
 *   secret.txt  the webhook secret, as set in GitHub
 *   deploy.sh   the deploy steps (git pull etc.)
 * Every request and its outcome is written to $home/deploy/deploy.log,
 * followed by the output of deploy.sh.
 */
$home = dirname(__DIR__, 2);                 // /home/<user> when this file is /home/<user>/<site>/public/deploy.php
$dir  = $home . '/deploy';
$log  = $dir . '/deploy.log';

function deploy_log($log, $msg)
{
    @file_put_contents($log, '[' . date('Y-m-d H:i:s') . '] ' . $msg . "\n", FILE_APPEND);
}

function deploy_exit($log, $code, $msg)
{
    deploy_log($log, $msg);
    http_response_code($code);
    exit($msg);
}

$secret = @file_get_contents($dir . '/secret.txt');
if ($secret === false || trim($secret) === '') {
    deploy_exit($log, 500, 'No secret: ' . $dir . '/secret.txt is missing or empty');
}
$secret = trim($secret);

$body = file_get_contents('php://input');
$sig  = $_SERVER['HTTP_X_HUB_SIGNATURE_256'] ?? '';

// Reject anything not signed by GitHub with our secret
if (!hash_equals('sha256=' . hash_hmac('sha256', $body, $secret), $sig)) {
    deploy_exit($log, 403, 'Forbidden: bad or missing signature');
}

$event = $_SERVER['HTTP_X_GITHUB_EVENT'] ?? '';
if ($event === 'ping') {
    deploy_exit($log, 200, 'pong');
}

// GitHub sends JSON or, if the webhook's content type is form, payload=<json>
$type = $_SERVER['CONTENT_TYPE'] ?? '';
$json = stripos($type, 'application/x-www-form-urlencoded') !== false ? ($_POST['payload'] ?? '') : $body;
$payload = json_decode($json, true);

$ref = $payload['ref'] ?? '';
if ($event !== 'push' || $ref !== 'refs/heads/main') {
    deploy_exit($log, 200, 'Ignored: event "' . $event . '", ref "' . $ref . '"');
}

$script = $dir . '/deploy.sh';
if (!is_file($script)) {
    deploy_exit($log, 500, 'No deploy script at ' . $script);
}

$disabled = array_map('trim', explode(',', (string) ini_get('disable_functions')));
if (!function_exists('exec') || in_array('exec', $disabled, true)) {
    deploy_exit($log, 500, 'exec() is disabled in PHP on this server; ask the host to allow it or deploy with cron');
}

$commit = substr((string) ($payload['after'] ?? ''), 0, 7);
deploy_log($log, 'Push to main ' . $commit . ': starting deploy.sh');

// git and ssh need HOME and a full PATH, which a web request does not always have.
// setsid + nohup keep the script running after this request ends (some hosts stop
// processes a request leaves behind).
$cmd = 'cd ' . escapeshellarg($home)
    . ' && HOME=' . escapeshellarg($home)
    . ' PATH=/usr/local/bin:/usr/bin:/bin:/usr/local/cpanel/3rdparty/bin'
    . ' nohup setsid /bin/bash ' . escapeshellarg($script)
    . ' >> ' . escapeshellarg($log) . ' 2>&1 < /dev/null &';
exec($cmd, $out, $status);

if ($status !== 0) {
    deploy_exit($log, 500, 'Could not start deploy.sh (exit ' . $status . ')');
}
echo 'Deploy started for ' . $commit;
