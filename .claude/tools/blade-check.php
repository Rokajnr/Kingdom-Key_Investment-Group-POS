<?php
// Compile Blade files and lint the result, without a database or the full view cache.
// Run from the project root:  php .claude/tools/blade-check.php resources/views/a.blade.php [more files]
// Exit code 1 if any file fails.

require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$files = array_slice($argv, 1);
if (!$files) {
    fwrite(STDERR, "Usage: php .claude/tools/blade-check.php <blade files...>\n");
    exit(2);
}

$dir = sys_get_temp_dir() . '/kk-blade-check-' . getmypid();
@mkdir($dir, 0777, true);
$failed = 0;

foreach ($files as $i => $file) {
    if (!is_file($file)) {
        echo "MISSING  $file\n";
        $failed++;
        continue;
    }
    $tmp = $dir . '/' . $i . '-' . basename($file) . '.php';
    file_put_contents($tmp, app('blade.compiler')->compileString(file_get_contents($file)));
    $lint = trim((string) shell_exec('php -l ' . escapeshellarg($tmp) . ' 2>&1'));
    $ok = str_starts_with($lint, 'No syntax errors');
    echo ($ok ? 'OK       ' : 'FAIL     ') . $file . ($ok ? '' : "\n         " . $lint) . "\n";
    $failed += $ok ? 0 : 1;
    @unlink($tmp);
}
@rmdir($dir);
exit($failed ? 1 : 0);
