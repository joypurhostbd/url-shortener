<?php

declare(strict_types=1);

/**
 * Zero-Terminal Stage 1 Pre-Vendor Web Installer Bootstrapper.
 *
 * Lives outside public/ and is ONLY invoked by public/index.php when
 * storage/app/installed.lock is absent AND (vendor/autoload.php, .env, or APP_KEY is missing).
 * Once installed.lock is written by Stage 2, this file is never executed.
 */
if (! function_exists('jph_installer_env_value')) {
    function jph_installer_env_value(string $envPath, string $key): string
    {
        $envVal = getenv($key);
        if (is_string($envVal) && trim($envVal) !== '') {
            return trim($envVal);
        }

        if (! is_file($envPath)) {
            return '';
        }

        $content = (string) @file_get_contents($envPath);
        if (preg_match('/^'.preg_quote($key, '/').'=(.*)$/m', $content, $m) === 1) {
            return trim(trim($m[1]), "\"'");
        }

        return '';
    }

    /**
     * @return list<array{name: string, required: string, current: string, passed: bool}>
     */
    function jph_installer_check_requirements(string $root): array
    {
        $checks = [
            [
                'name' => 'PHP Version',
                'required' => '>= 8.6.0',
                'current' => PHP_VERSION,
                'passed' => version_compare(PHP_VERSION, '8.6.0', '>='),
            ],
        ];

        foreach (['pdo_mysql', 'mbstring', 'openssl', 'gd', 'sodium', 'zip', 'intl'] as $ext) {
            $loaded = extension_loaded($ext);
            $checks[] = [
                'name' => "PHP Extension: {$ext}",
                'required' => 'Loaded',
                'current' => $loaded ? 'Loaded' : 'Missing',
                'passed' => $loaded,
            ];
        }

        foreach ([
            'Root (.env)' => $root,
            'storage/' => $root.DIRECTORY_SEPARATOR.'storage',
            'bootstrap/cache/' => $root.DIRECTORY_SEPARATOR.'bootstrap'.DIRECTORY_SEPARATOR.'cache',
        ] as $label => $path) {
            $writable = is_dir($path) && is_writable($path);
            $checks[] = [
                'name' => "Writable: {$label}",
                'required' => 'Writable',
                'current' => $writable ? 'Writable' : 'Not writable',
                'passed' => $writable,
            ];
        }

        return $checks;
    }

    /**
     * Verify Redis connectivity AND authentication via real AUTH + PING expecting +PONG.
     *
     * @return array{ok: bool, message: string}
     */
    function jph_installer_test_redis(string $host = '127.0.0.1', int $port = 6379, string $password = ''): array
    {
        if (preg_match('/^[A-Za-z0-9.\-:]{1,255}$/', $host) !== 1 || $port < 1 || $port > 65535) {
            return ['ok' => false, 'message' => 'Invalid Redis host or port.'];
        }

        $errno = 0;
        $errstr = '';
        $sock = @fsockopen($host, $port, $errno, $errstr, 1.0);
        if (! is_resource($sock)) {
            return ['ok' => false, 'message' => 'Redis server is not reachable.'];
        }

        stream_set_timeout($sock, 2);

        try {
            if ($password !== '' && strtolower($password) !== 'null') {
                $authCmd = sprintf("*2\r\n\$4\r\nAUTH\r\n\$%d\r\n%s\r\n", strlen($password), $password);
                fwrite($sock, $authCmd);
                $authReply = (string) fgets($sock, 512);
                if (! str_starts_with($authReply, '+OK')) {
                    return ['ok' => false, 'message' => 'Redis authentication failed. Check REDIS_PASSWORD or select File Cache mode.'];
                }
            }

            fwrite($sock, "*1\r\n\$4\r\nPING\r\n");
            $pingReply = (string) fgets($sock, 512);
            if (! str_starts_with($pingReply, '+PONG')) {
                return ['ok' => false, 'message' => 'Redis requires authentication or did not respond with PONG.'];
            }

            return ['ok' => true, 'message' => 'Redis connected and authenticated (PONG).'];
        } finally {
            fclose($sock);
        }
    }

    /**
     * Test MariaDB/MySQL connectivity via native PDO with DSN injection & LOCAL_INFILE defenses.
     *
     * @return array{ok: bool, message: string}
     */
    function jph_installer_test_pdo(
        string $host,
        int $port,
        string $database,
        string $username,
        string $password,
    ): array {
        if ($host === '' || $database === '' || $username === '') {
            return ['ok' => false, 'message' => 'Database host, name, and username are required.'];
        }

        if (preg_match('/^[A-Za-z0-9.\-:]{1,255}$/', $host) !== 1) {
            return ['ok' => false, 'message' => 'Database host contains invalid characters.'];
        }

        if (preg_match('/^[A-Za-z0-9_$-]{1,128}$/', $database) !== 1) {
            return ['ok' => false, 'message' => 'Database name contains invalid characters.'];
        }

        if ($port < 1 || $port > 65535) {
            return ['ok' => false, 'message' => 'Database port must be between 1 and 65535.'];
        }

        try {
            $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4', $host, $port, $database);
            $options = [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_TIMEOUT => 5,
            ];
            if (defined('Pdo\\Mysql::ATTR_LOCAL_INFILE')) {
                $options[constant('Pdo\\Mysql::ATTR_LOCAL_INFILE')] = false;
            } elseif (defined('PDO::MYSQL_ATTR_LOCAL_INFILE')) {
                $options[constant('PDO::MYSQL_ATTR_LOCAL_INFILE')] = false;
            }

            $pdo = new PDO($dsn, $username, $password, $options);
            $stmt = $pdo->query('SELECT VERSION()');
            $version = $stmt !== false ? (string) $stmt->fetchColumn() : 'OK';

            return ['ok' => true, 'message' => "Connected successfully ({$version})."];
        } catch (Throwable) {
            return ['ok' => false, 'message' => 'Unable to connect to the database. Verify host, port, database name, username, and password.'];
        }
    }

    /**
     * Atomically write whitelisted installer keys to .env with 0600 permissions BEFORE writing content.
     *
     * @param  array<string, string>  $values
     */
    function jph_installer_write_env(string $root, array $values): void
    {
        $envPath = $root.DIRECTORY_SEPARATOR.'.env';
        $examplePath = $root.DIRECTORY_SEPARATOR.'.env.example';

        if (is_link($envPath)) {
            throw new RuntimeException('Refusing to write to a symlinked .env file.');
        }

        if (! is_writable($root)) {
            throw new RuntimeException("Application root is not writable: {$root}");
        }

        $allowedKeys = [
            'APP_NAME',
            'APP_ENV',
            'APP_KEY',
            'APP_DEBUG',
            'APP_URL',
            'DB_CONNECTION',
            'DB_HOST',
            'DB_PORT',
            'DB_DATABASE',
            'DB_USERNAME',
            'DB_PASSWORD',
            'CACHE_STORE',
            'SESSION_DRIVER',
            'QUEUE_CONNECTION',
            'REDIS_CLIENT',
            'REDIS_HOST',
            'REDIS_PORT',
            'REDIS_PASSWORD',
        ];

        $content = is_file($envPath)
            ? (string) file_get_contents($envPath)
            : (is_file($examplePath) ? (string) file_get_contents($examplePath) : '');

        // Generate cryptographically secure 32-byte APP_KEY only if missing or invalid
        $hasValidKey = preg_match('/^APP_KEY=[\'"]?(base64:[A-Za-z0-9+\/=]+)[\'"]?/m', $content, $km) === 1
            && strlen((string) base64_decode(substr($km[1], 7), true)) === 32;

        if (! $hasValidKey) {
            $values['APP_KEY'] = 'base64:'.base64_encode(random_bytes(32));
        } else {
            unset($values['APP_KEY']);
        }

        foreach ($values as $key => $rawValue) {
            if (! in_array($key, $allowedKeys, true)) {
                throw new InvalidArgumentException("Environment key [{$key}] is not permitted.");
            }

            if (str_contains($rawValue, "\r") || str_contains($rawValue, "\n") || str_contains($rawValue, "\0")) {
                throw new InvalidArgumentException("Environment value for [{$key}] must not contain newline or null bytes.");
            }

            if ($rawValue === '') {
                $formatted = '';
            } elseif (preg_match('/^[A-Za-z0-9_.:\/@+=-]+$/', $rawValue) === 1) {
                $formatted = $rawValue;
            } else {
                $formatted = '"'.str_replace(['\\', '"', '$'], ['\\\\', '\\"', '\\$'], $rawValue).'"';
            }

            $pattern = '/^'.preg_quote($key, '/').'=.*$/m';
            $replacement = $key.'='.$formatted;

            if (preg_match($pattern, $content) === 1) {
                $content = (string) preg_replace($pattern, str_replace(['\\', '$'], ['\\\\', '\\$'], $replacement), $content, 1);
            } else {
                $content = rtrim($content, "\r\n").($content !== '' ? "\n" : '').$replacement."\n";
            }
        }

        $tmp = $envPath.'.tmp.'.bin2hex(random_bytes(4));
        $fh = @fopen($tmp, 'xb');
        if (! is_resource($fh)) {
            throw new RuntimeException('Failed to create temporary .env file.');
        }

        @chmod($tmp, 0600);

        try {
            if (fwrite($fh, $content) === false) {
                throw new RuntimeException('Failed to write temporary .env file.');
            }
        } finally {
            fclose($fh);
        }

        if (! rename($tmp, $envPath)) {
            @unlink($tmp);
            throw new RuntimeException('Failed to atomically replace .env file.');
        }
    }

    function jph_installer_find_php_cli(): string
    {
        $candidates = [
            '/opt/ecp-php86/bin/php',
            PHP_BINDIR.DIRECTORY_SEPARATOR.'php',
            '/usr/bin/php8.6',
            '/usr/local/bin/php8.6',
        ];

        if (PHP_BINARY !== '' && stripos(basename(PHP_BINARY), 'fpm') === false && stripos(basename(PHP_BINARY), 'cgi') === false) {
            array_unshift($candidates, PHP_BINARY);
        }

        foreach ($candidates as $path) {
            if (is_file($path) && is_executable($path)) {
                return $path;
            }
        }

        return 'php';
    }

    /**
     * Execute composer install --no-dev with flock() mutex, non-blocking pipe draining (no deadlock),
     * explicit PATH, and 1G child memory limit.
     *
     * @return array{ok: bool, output: string}
     */
    function jph_installer_run_composer(string $root): array
    {
        if (! function_exists('proc_open')) {
            return [
                'ok' => false,
                'output' => 'PHP proc_open() is disabled on this server. Enable proc_open or upload a pre-built release archive containing vendor/.',
            ];
        }

        @set_time_limit(600);
        @ini_set('memory_limit', '1G');

        $phpCli = jph_installer_find_php_cli();
        $workDir = $root.DIRECTORY_SEPARATOR.'storage'.DIRECTORY_SEPARATOR.'app'.DIRECTORY_SEPARATOR.'installer';
        $composerHome = $workDir.DIRECTORY_SEPARATOR.'.composer';

        foreach ([$workDir, $composerHome] as $dir) {
            if (! is_dir($dir) && ! @mkdir($dir, 0700, true) && ! is_dir($dir)) {
                return ['ok' => false, 'output' => "Unable to create installer working directory: {$dir}"];
            }
        }

        $lockHandle = @fopen($workDir.DIRECTORY_SEPARATOR.'.composer.lock', 'cb');
        if (! is_resource($lockHandle) || ! flock($lockHandle, LOCK_EX | LOCK_NB)) {
            if (is_resource($lockHandle)) {
                fclose($lockHandle);
            }

            return ['ok' => false, 'output' => 'Another Composer installation is already running. Please wait a moment and refresh.'];
        }

        try {
            $composerBin = null;
            foreach (['/usr/local/bin/composer', '/usr/bin/composer', $workDir.DIRECTORY_SEPARATOR.'composer.phar'] as $candidate) {
                if (is_file($candidate)) {
                    $composerBin = $candidate;
                    break;
                }
            }

            $systemPath = getenv('PATH');
            $env = array_merge($_ENV, [
                'PATH' => is_string($systemPath) && $systemPath !== '' ? $systemPath : '/opt/ecp-php86/bin:/usr/local/sbin:/usr/local/bin:/usr/sbin:/usr/bin:/sbin:/bin',
                'HOME' => $workDir,
                'COMPOSER_HOME' => $composerHome,
                'COMPOSER_NO_INTERACTION' => '1',
                'COMPOSER_ALLOW_SUPERUSER' => '1',
                'COMPOSER_MEMORY_LIMIT' => '1G',
            ]);

            // Download official SHA-384-verified composer.phar if no system composer is installed
            if ($composerBin === null) {
                $ctx = stream_context_create([
                    'http' => ['timeout' => 30, 'user_agent' => 'JoypurHost-WebInstaller/1.0'],
                    'ssl' => ['verify_peer' => true, 'verify_peer_name' => true],
                ]);

                $expectedSig = trim((string) @file_get_contents('https://composer.github.io/installer.sig', false, $ctx));
                $setupCode = (string) @file_get_contents('https://getcomposer.org/installer', false, $ctx);

                if ($expectedSig === '' || $setupCode === '' || ! hash_equals($expectedSig, hash('sha384', $setupCode))) {
                    return ['ok' => false, 'output' => 'Failed to verify official Composer installer SHA-384 signature.'];
                }

                $setupFile = $workDir.DIRECTORY_SEPARATOR.'composer-setup-'.bin2hex(random_bytes(4)).'.php';
                $sf = @fopen($setupFile, 'xb');
                if (! is_resource($sf)) {
                    return ['ok' => false, 'output' => 'Failed to stage composer-setup.php.'];
                }
                @chmod($setupFile, 0600);
                fwrite($sf, $setupCode);
                fclose($sf);

                try {
                    $installRes = jph_installer_exec([$phpCli, '-d', 'memory_limit=512M', $setupFile, '--install-dir='.$workDir, '--filename=composer.phar'], $root, $env, 120);
                } finally {
                    @unlink($setupFile);
                }

                if (! $installRes['ok'] || ! is_file($workDir.DIRECTORY_SEPARATOR.'composer.phar')) {
                    return ['ok' => false, 'output' => "Failed to bootstrap composer.phar:\n".$installRes['output']];
                }

                $composerBin = $workDir.DIRECTORY_SEPARATOR.'composer.phar';
            }

            $cmd = [$phpCli, '-d', 'memory_limit=1G', $composerBin, 'install', '--no-dev', '--optimize-autoloader', '--no-interaction', '--no-progress'];
            $res = jph_installer_exec($cmd, $root, $env, 480);

            if (! $res['ok'] || ! is_file($root.DIRECTORY_SEPARATOR.'vendor'.DIRECTORY_SEPARATOR.'autoload.php')) {
                return ['ok' => false, 'output' => $res['output']];
            }

            return ['ok' => true, 'output' => $res['output']];
        } finally {
            flock($lockHandle, LOCK_UN);
            fclose($lockHandle);
        }
    }

    /**
     * Non-blocking proc_open wrapper that drains stdout & stderr concurrently (prevents 64KB pipe deadlock)
     * and enforces a hard wall-clock deadline.
     *
     * @param  list<string>  $command
     * @param  array<string, mixed>  $env
     * @return array{ok: bool, output: string}
     */
    function jph_installer_exec(array $command, string $cwd, array $env, int $timeoutSeconds = 300): array
    {
        $cleanEnv = [];
        foreach ($env as $k => $v) {
            if (is_string($k) && (is_string($v) || is_numeric($v))) {
                $cleanEnv[$k] = (string) $v;
            }
        }

        $descriptors = [
            0 => ['pipe', 'r'],
            1 => ['pipe', 'w'],
            2 => ['pipe', 'w'],
        ];

        $process = @proc_open($command, $descriptors, $pipes, $cwd, $cleanEnv);
        if (! is_resource($process)) {
            return ['ok' => false, 'output' => 'Failed to start process: '.implode(' ', $command)];
        }

        fclose($pipes[0]);
        stream_set_blocking($pipes[1], false);
        stream_set_blocking($pipes[2], false);

        $stdout = '';
        $stderr = '';
        $deadline = microtime(true) + max(10, $timeoutSeconds);
        $timedOut = false;

        $openPipes = [1 => $pipes[1], 2 => $pipes[2]];
        while ($openPipes !== []) {
            $remaining = $deadline - microtime(true);
            if ($remaining <= 0) {
                $timedOut = true;
                proc_terminate($process);
                break;
            }

            $read = array_values($openPipes);
            $write = null;
            $except = null;
            $sec = (int) min(1, max(0, floor($remaining)));
            $usec = 200000;

            $ready = @stream_select($read, $write, $except, $sec, $usec);
            if ($ready === false) {
                break;
            }

            foreach ($read as $stream) {
                $chunk = fread($stream, 8192);
                if ($chunk === '' || $chunk === false) {
                    if (feof($stream)) {
                        $idx = array_search($stream, $openPipes, true);
                        if ($idx !== false) {
                            fclose($stream);
                            unset($openPipes[$idx]);
                        }
                    }

                    continue;
                }

                if ($stream === $pipes[1]) {
                    $stdout .= $chunk;
                } else {
                    $stderr .= $chunk;
                }
            }
        }

        foreach ($openPipes as $pipe) {
            fclose($pipe);
        }

        $exitCode = proc_close($process);
        $combined = trim($stdout.($stderr !== '' ? "\n".$stderr : ''));
        if ($timedOut) {
            return ['ok' => false, 'output' => $combined."\nProcess timed out after {$timeoutSeconds}s."];
        }

        return ['ok' => $exitCode === 0, 'output' => $combined];
    }

    function jph_installer_csrf_secret(string $root): string
    {
        $dir = $root.DIRECTORY_SEPARATOR.'storage'.DIRECTORY_SEPARATOR.'app'.DIRECTORY_SEPARATOR.'installer';
        if (! is_dir($dir)) {
            @mkdir($dir, 0700, true);
        }

        $keyFile = $dir.DIRECTORY_SEPARATOR.'.csrf_key';
        if (is_file($keyFile)) {
            $existing = trim((string) @file_get_contents($keyFile));
            if (strlen($existing) >= 32) {
                return $existing;
            }
        }

        $secret = bin2hex(random_bytes(32));
        $fh = @fopen($keyFile, 'cb');
        if (is_resource($fh)) {
            @chmod($keyFile, 0600);
            ftruncate($fh, 0);
            fwrite($fh, $secret);
            fclose($fh);
        }

        return $secret;
    }
}

if (defined('JPH_INSTALLER_LIBRARY_ONLY')) {
    return;
}

// Block direct web access if misconfigured DocumentRoot exposes bootstrap/
if (! defined('LARAVEL_START')) {
    http_response_code(404);
    echo 'Not Found';
    exit;
}

// --- Execute Stage 1 HTTP Flow ---
$root = dirname(__DIR__);
$lockFile = $root.DIRECTORY_SEPARATOR.'storage'.DIRECTORY_SEPARATOR.'app'.DIRECTORY_SEPARATOR.'installed.lock';
$envPath = $root.DIRECTORY_SEPARATOR.'.env';

// Strict fail-closed lockout
if (is_file($lockFile)) {
    http_response_code(404);
    echo 'Not Found';
    exit;
}

header('Cache-Control: no-store, no-cache, must-revalidate, private');
header('Pragma: no-cache');
header('X-Frame-Options: DENY');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: no-referrer');

// Optional INSTALLER_TOKEN gate (non-empty fallback across query, POST, header)
$expectedToken = jph_installer_env_value($envPath, 'INSTALLER_TOKEN');
$providedToken = '';
foreach ([
    $_GET['token'] ?? null,
    $_POST['install_token'] ?? null,
    $_SERVER['HTTP_X_INSTALLER_TOKEN'] ?? null,
] as $candidateToken) {
    if (is_string($candidateToken) && trim($candidateToken) !== '') {
        $providedToken = trim($candidateToken);
        break;
    }
}
if ($expectedToken !== '' && ($providedToken === '' || ! hash_equals($expectedToken, $providedToken))) {
    http_response_code(403);
    echo 'Forbidden: Valid INSTALLER_TOKEN is required.';
    exit;
}

$isHttps = (! empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
    || ((int) ($_SERVER['SERVER_PORT'] ?? 80) === 443);

// HMAC-bound CSRF cookie (prevents sibling-subdomain cookie tossing)
$csrfSecret = jph_installer_csrf_secret($root);
$rawCookie = (string) ($_COOKIE['jph_inst_csrf'] ?? '');
$csrfNonce = '';
if (preg_match('/^([a-f0-9]{32})\.([a-f0-9]{64})$/', $rawCookie, $cm) === 1
    && hash_equals(hash_hmac('sha256', $cm[1], $csrfSecret), $cm[2])) {
    $csrfNonce = $cm[1];
} else {
    $csrfNonce = bin2hex(random_bytes(16));
    $signedCookie = $csrfNonce.'.'.hash_hmac('sha256', $csrfNonce, $csrfSecret);
    setcookie('jph_inst_csrf', $signedCookie, [
        'expires' => time() + 3600,
        'path' => '/',
        'secure' => $isHttps,
        'httponly' => true,
        'samesite' => 'Strict',
    ]);
}
$csrfFormToken = hash_hmac('sha256', 'form:'.$csrfNonce, $csrfSecret);

$vendorReady = is_file($root.DIRECTORY_SEPARATOR.'vendor'.DIRECTORY_SEPARATOR.'autoload.php');
$checks = jph_installer_check_requirements($root);
$allChecksPassed = true;
foreach ($checks as $c) {
    if (! $c['passed']) {
        $allChecksPassed = false;
        break;
    }
}

$redisProbe = jph_installer_test_redis();
$redisAvailable = $redisProbe['ok'];

$rawHost = (string) ($_SERVER['HTTP_HOST'] ?? 'localhost');
$safeHost = preg_match('/^[A-Za-z0-9.\-]+(?::\d{1,5})?$/', $rawHost) === 1 ? $rawHost : 'localhost';
$detectedUrl = ($isHttps ? 'https' : 'http').'://'.$safeHost;

$form = [
    'app_name' => (string) ($_POST['app_name'] ?? jph_installer_env_value($envPath, 'APP_NAME') ?: 'JoypurHost Shortener'),
    'app_url' => (string) ($_POST['app_url'] ?? jph_installer_env_value($envPath, 'APP_URL') ?: $detectedUrl),
    'db_connection' => (string) ($_POST['db_connection'] ?? (jph_installer_env_value($envPath, 'DB_CONNECTION') ?: 'mariadb')),
    'db_host' => (string) ($_POST['db_host'] ?? (jph_installer_env_value($envPath, 'DB_HOST') ?: '127.0.0.1')),
    'db_port' => (string) ($_POST['db_port'] ?? (jph_installer_env_value($envPath, 'DB_PORT') ?: '3306')),
    'db_database' => (string) ($_POST['db_database'] ?? jph_installer_env_value($envPath, 'DB_DATABASE')),
    'db_username' => (string) ($_POST['db_username'] ?? jph_installer_env_value($envPath, 'DB_USERNAME')),
    'db_password' => (string) ($_POST['db_password'] ?? ''),
    'runtime_mode' => (string) ($_POST['runtime_mode'] ?? ($redisAvailable ? 'redis' : 'file')),
    'redis_host' => (string) ($_POST['redis_host'] ?? '127.0.0.1'),
    'redis_port' => (string) ($_POST['redis_port'] ?? '6379'),
    'redis_password' => (string) ($_POST['redis_password'] ?? ''),
];

$notice = null;
$error = null;
$composerLog = null;

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $submittedCsrf = (string) ($_POST['_token'] ?? '');
    $secFetchSite = strtolower((string) ($_SERVER['HTTP_SEC_FETCH_SITE'] ?? ''));

    if ($submittedCsrf === '' || ! hash_equals($csrfFormToken, $submittedCsrf) || ($secFetchSite !== '' && ! in_array($secFetchSite, ['same-origin', 'none'], true))) {
        $error = 'Invalid or expired security token. Please refresh the page and try again.';
    } else {
        $action = (string) ($_POST['action'] ?? '');

        if ($action === 'install_vendor') {
            if (! $allChecksPassed) {
                $error = 'Server requirements must pass before installing Composer dependencies.';
            } else {
                $res = jph_installer_run_composer($root);
                $composerLog = $res['output'];
                if ($res['ok']) {
                    $vendorReady = true;
                    $notice = 'Composer dependencies installed cleanly! Now configure your database below.';
                } else {
                    $error = 'Composer installation failed. Review the log below.';
                }
            }
        } elseif ($action === 'test_db') {
            $res = jph_installer_test_pdo(
                trim($form['db_host']),
                (int) $form['db_port'],
                trim($form['db_database']),
                trim($form['db_username']),
                $form['db_password'],
            );
            if ($res['ok']) {
                $notice = $res['message'];
            } else {
                $error = $res['message'];
            }
        } elseif ($action === 'save_env') {
            if (! $allChecksPassed) {
                $error = 'Server requirements must pass before saving configuration.';
            } elseif (! $vendorReady) {
                $error = 'Please install Composer dependencies first (Step 1).';
            } else {
                $appUrl = rtrim(trim($form['app_url']), '/');
                $useRedis = $form['runtime_mode'] === 'redis';
                $redisHost = trim($form['redis_host']) ?: '127.0.0.1';
                $redisPort = (int) ($form['redis_port'] ?: 6379);

                if (! filter_var($appUrl, FILTER_VALIDATE_URL) || ! preg_match('#^https?://#i', $appUrl)) {
                    $error = 'Application URL must be a valid http:// or https:// URL.';
                } elseif ($useRedis && ! ($redisTest = jph_installer_test_redis($redisHost, $redisPort, $form['redis_password']))['ok']) {
                    $error = $redisTest['message'];
                } else {
                    $pdoRes = jph_installer_test_pdo(
                        trim($form['db_host']),
                        (int) $form['db_port'],
                        trim($form['db_database']),
                        trim($form['db_username']),
                        $form['db_password'],
                    );

                    if (! $pdoRes['ok']) {
                        $error = $pdoRes['message'];
                    } else {
                        try {
                            $dbDriver = in_array($form['db_connection'], ['mariadb', 'mysql'], true) ? $form['db_connection'] : 'mariadb';

                            // Ensure required Laravel storage subdirectories exist before handoff
                            foreach ([
                                $root.'/storage/framework/views',
                                $root.'/storage/framework/sessions',
                                $root.'/storage/framework/cache/data',
                                $root.'/storage/logs',
                            ] as $requiredDir) {
                                if (! is_dir($requiredDir)) {
                                    @mkdir($requiredDir, 0755, true);
                                }
                            }

                            jph_installer_write_env($root, [
                                'APP_NAME' => trim($form['app_name']) ?: 'JoypurHost Shortener',
                                'APP_ENV' => 'production',
                                'APP_DEBUG' => 'false',
                                'APP_URL' => $appUrl,
                                'DB_CONNECTION' => $dbDriver,
                                'DB_HOST' => trim($form['db_host']),
                                'DB_PORT' => (string) ((int) $form['db_port']),
                                'DB_DATABASE' => trim($form['db_database']),
                                'DB_USERNAME' => trim($form['db_username']),
                                'DB_PASSWORD' => $form['db_password'],
                                'CACHE_STORE' => $useRedis ? 'redis' : 'file',
                                'SESSION_DRIVER' => $useRedis ? 'redis' : 'file',
                                'QUEUE_CONNECTION' => $useRedis ? 'redis' : 'database',
                                'REDIS_CLIENT' => 'predis',
                                'REDIS_HOST' => $redisHost,
                                'REDIS_PORT' => (string) $redisPort,
                                'REDIS_PASSWORD' => $form['redis_password'] !== '' ? $form['redis_password'] : 'null',
                            ]);

                            // Clear any stale cached config so Stage 2 boots with the fresh .env
                            @unlink($root.'/bootstrap/cache/config.php');

                            $target = '/install'.($providedToken !== '' ? '?token='.rawurlencode($providedToken) : '');
                            header('Location: '.$target, true, 302);
                            exit;
                        } catch (Throwable $e) {
                            $error = 'Failed to write .env: '.$e->getMessage();
                        }
                    }
                }
            }
        }
    }
}

$e = static fn (string $v): string => htmlspecialchars($v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
header('Content-Type: text/html; charset=UTF-8');
?><!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Setup Bootstrap — JoypurHost URL Shortener</title>
    <style>
        *{box-sizing:border-box}body{margin:0;font-family:system-ui,-apple-system,Segoe UI,Roboto,sans-serif;background:#f4f4f5;color:#18181b;line-height:1.5;padding:32px 16px}
        .wrap{max-width:760px;margin:0 auto;display:grid;gap:20px}
        .card{background:#fff;border:1px solid #e4e4e7;border-radius:16px;padding:24px;box-shadow:0 1px 2px rgba(0,0,0,.04)}
        .badge{display:inline-block;padding:4px 12px;border-radius:999px;font-size:12px;font-weight:600;background:#e0e7ff;color:#3730a3}
        .ok{background:#d1fae5;color:#065f46}.bad{background:#ffe4e6;color:#9f1239}
        h1{margin:8px 0 4px;font-size:26px;letter-spacing:-.02em}h2{margin:0 0 12px;font-size:16px}
        p.sub{margin:0;color:#52525b;font-size:14px}
        ul{list-style:none;padding:0;margin:0}li{display:flex;justify-content:space-between;align-items:center;padding:8px 0;border-bottom:1px solid #f4f4f5;font-size:13px}li:last-child{border-bottom:0}
        .grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(240px,1fr));gap:14px}
        label{display:block;font-size:12px;font-weight:600;color:#52525b;margin-bottom:4px}
        input,select{width:100%;padding:9px 12px;border:1px solid #d4d4d8;border-radius:8px;font-size:14px;background:#fff}
        .btn{display:inline-flex;align-items:center;justify-content:center;padding:10px 18px;border-radius:10px;border:0;font-size:14px;font-weight:600;cursor:pointer}
        .btn-primary{background:#4f46e5;color:#fff}.btn-primary:hover{background:#4338ca}.btn-primary:disabled{opacity:.5;cursor:not-allowed}
        .btn-secondary{background:#e4e4e7;color:#18181b}.btn-secondary:hover{background:#d4d4d8}
        .alert{padding:12px 16px;border-radius:10px;font-size:13px}.alert-ok{background:#ecfdf5;border:1px solid #a7f3d0;color:#065f46}.alert-err{background:#fff1f2;border:1px solid #fecdd3;color:#9f1239}
        pre{background:#09090b;color:#f4f4f5;padding:14px;border-radius:10px;font-size:12px;overflow-x:auto;max-height:240px;white-space:pre-wrap}
        .actions{display:flex;flex-wrap:wrap;gap:10px;justify-content:flex-end;margin-top:16px}
    </style>
</head>
<body>
<div class="wrap">
    <div style="text-align:center">
        <span class="badge">Stage 1 of 2 · Zero-Terminal Web Installer</span>
        <h1>JoypurHost URL Shortener Setup</h1>
        <p class="sub">Install dependencies, verify database connectivity, and generate your encrypted environment directly from your browser.</p>
    </div>

    <?php if ($notice !== null) { ?>
        <div class="alert alert-ok"><?= $e($notice) ?></div>
    <?php } ?>
    <?php if ($error !== null) { ?>
        <div class="alert alert-err"><?= $e($error) ?></div>
    <?php } ?>

    <div class="card">
        <h2>1. Server &amp; PHP Requirements</h2>
        <ul>
            <?php foreach ($checks as $check) { ?>
                <li>
                    <span><?= $e($check['name']) ?> <small style="color:#71717a">(<?= $e($check['required']) ?>)</small></span>
                    <span class="badge <?= $check['passed'] ? 'ok' : 'bad' ?>"><?= $e($check['current']) ?></span>
                </li>
            <?php } ?>
            <li>
                <span>Composer Dependencies (<code>vendor/</code>)</span>
                <span class="badge <?= $vendorReady ? 'ok' : 'bad' ?>"><?= $vendorReady ? 'Installed' : 'Not Installed Yet' ?></span>
            </li>
        </ul>

        <?php if (! $vendorReady) { ?>
            <form method="POST" style="margin-top:16px" onsubmit="this.querySelector('button').disabled=true;this.querySelector('button').textContent='Installing dependencies (may take 1–2 min)...';">
                <input type="hidden" name="_token" value="<?= $e($csrfFormToken) ?>">
                <?php if ($providedToken !== '') { ?><input type="hidden" name="install_token" value="<?= $e($providedToken) ?>"><?php } ?>
                <input type="hidden" name="action" value="install_vendor">
                <p class="sub" style="margin-bottom:12px">Click below to run <code>composer install --no-dev</code> automatically without SSH.</p>
                <button type="submit" class="btn btn-primary" <?= $allChecksPassed ? '' : 'disabled' ?>>Install Composer Dependencies Now</button>
            </form>
        <?php } ?>

        <?php if ($composerLog !== null) { ?>
            <pre><?= $e($composerLog) ?></pre>
        <?php } ?>
    </div>

    <form method="POST" class="card">
        <input type="hidden" name="_token" value="<?= $e($csrfFormToken) ?>">
        <?php if ($providedToken !== '') { ?><input type="hidden" name="install_token" value="<?= $e($providedToken) ?>"><?php } ?>
        <h2>2. Database &amp; Environment Configuration</h2>
        <div class="grid">
            <div>
                <label>Application Name</label>
                <input type="text" name="app_name" value="<?= $e($form['app_name']) ?>" required>
            </div>
            <div>
                <label>Application URL</label>
                <input type="url" name="app_url" value="<?= $e($form['app_url']) ?>" required>
            </div>
            <div>
                <label>Database Engine</label>
                <select name="db_connection">
                    <option value="mariadb" <?= $form['db_connection'] === 'mariadb' ? 'selected' : '' ?>>MariaDB</option>
                    <option value="mysql" <?= $form['db_connection'] === 'mysql' ? 'selected' : '' ?>>MySQL</option>
                </select>
            </div>
            <div>
                <label>Database Host</label>
                <input type="text" name="db_host" value="<?= $e($form['db_host']) ?>" required>
            </div>
            <div>
                <label>Database Port</label>
                <input type="number" name="db_port" value="<?= $e($form['db_port']) ?>" required>
            </div>
            <div>
                <label>Database Name</label>
                <input type="text" name="db_database" value="<?= $e($form['db_database']) ?>" required>
            </div>
            <div>
                <label>Database Username</label>
                <input type="text" name="db_username" value="<?= $e($form['db_username']) ?>" required>
            </div>
            <div>
                <label>Database Password</label>
                <input type="password" name="db_password" value="" autocomplete="new-password">
            </div>
            <div>
                <label>Cache, Session &amp; Queue Driver</label>
                <select name="runtime_mode">
                    <option value="file" <?= $form['runtime_mode'] === 'file' ? 'selected' : '' ?>>File Cache/Session + DB Queue (No Redis needed)</option>
                    <option value="redis" <?= $form['runtime_mode'] === 'redis' ? 'selected' : '' ?>>Redis (<?= $redisAvailable ? 'Verified PONG on 127.0.0.1:6379' : 'Auth/unavailable locally' ?>)</option>
                </select>
            </div>
            <div>
                <label>Redis Host (if Redis selected)</label>
                <input type="text" name="redis_host" value="<?= $e($form['redis_host']) ?>">
            </div>
            <div>
                <label>Redis Port</label>
                <input type="number" name="redis_port" value="<?= $e($form['redis_port']) ?>">
            </div>
            <div>
                <label>Redis Password (optional)</label>
                <input type="password" name="redis_password" value="" autocomplete="new-password">
            </div>
        </div>

        <div class="actions">
            <button type="submit" name="action" value="test_db" class="btn btn-secondary">Test Database Connection</button>
            <button type="submit" name="action" value="save_env" class="btn btn-primary" <?= ($vendorReady && $allChecksPassed) ? '' : 'disabled' ?>>
                Save .env &amp; Continue to Step 2 →
            </button>
        </div>
    </form>
</div>
</body>
</html>
