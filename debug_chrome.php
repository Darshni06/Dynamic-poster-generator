<?php
// TEMPORARY DEBUG FILE — delete after fixing
echo "<pre style='font-family:monospace;font-size:13px;padding:20px;'>";

echo "=== PHP OS ===\n";
echo PHP_OS . "\n\n";

echo "=== ENV: CHROMIUM_PATH ===\n";
echo (getenv('CHROMIUM_PATH') ?: '(not set)') . "\n\n";

echo "=== which node ===\n";
echo shell_exec('which node 2>&1') . "\n";

echo "=== which npm ===\n";
echo shell_exec('which npm 2>&1') . "\n\n";

echo "=== Chrome/Chromium candidates ===\n";
$paths = [
    '/usr/local/bin/chromium',
    '/usr/bin/chromium',
    '/usr/bin/chromium-browser',
    '/usr/bin/google-chrome',
    '/usr/bin/google-chrome-stable',
];
foreach ($paths as $p) {
    $exists     = file_exists($p) ? 'EXISTS' : 'missing';
    $executable = (file_exists($p) && is_executable($p)) ? 'EXECUTABLE' : 'not-executable';
    echo "$p → $exists, $executable\n";
}

echo "\n=== find puppeteer chrome ===\n";
echo shell_exec('find /root/.cache/puppeteer -name "chrome" -type f 2>/dev/null') . "\n";
echo shell_exec('find /home -name "chrome" -type f 2>/dev/null') . "\n";
echo shell_exec('find /usr -name "chrome" -type f 2>/dev/null') . "\n";

echo "\n=== ls /usr/local/bin/ ===\n";
echo shell_exec('ls -la /usr/local/bin/ 2>&1') . "\n";

echo "\n=== node -e executablePath ===\n";
echo shell_exec('cd /var/www/html && node -e "const {executablePath}=require(\'puppeteer\');console.log(executablePath())" 2>&1') . "\n";

echo "\n=== Apache ENV (passenv check) ===\n";
echo shell_exec('cat /etc/apache2/envvars 2>/dev/null | grep -i chrom') . "\n";

echo "</pre>";