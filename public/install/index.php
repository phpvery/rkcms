<?php
declare(strict_types=1);

/**
 * RKCMS · 短剧站系统 安装向导（单文件，不依赖 ThinkPHP / composer / 任何第三方包）
 *
 * 访问 http://你的域名/install/ 按四步安装：
 *   1. 开源协议 + 环境检测   2. 数据库与站点配置   3. 执行安装   4. 完成
 *
 * 装完会在项目根目录写 `install.lock`，再次访问会提示已安装。
 * 安装完成后建议删除 public/install 整个目录。
 *
 * @package  RKCMS
 * @version  1.0.0
 * @license  MIT
 */

session_start();

define('RKCMS_ROOT', dirname(__DIR__, 2));
define('RKCMS_LOCK', RKCMS_ROOT . '/install.lock');
define('RKCMS_MIN_PHP', '8.0.0');
define('RKCMS_VERSION', '1.0.0');
define('RKCMS_NAME', 'RKCMS');

if (function_exists('mb_internal_encoding')) {
    mb_internal_encoding('UTF-8');
}

/* ==================================================================
 * 基础工具
 * ================================================================== */

function h($v): string
{
    return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
}

function is_installed(): bool
{
    return is_file(RKCMS_LOCK);
}

function csrf_token(): string
{
    if (empty($_SESSION['rkcms_install_token'])) {
        $_SESSION['rkcms_install_token'] = bin2hex(random_bytes(16));
    }
    return $_SESSION['rkcms_install_token'];
}

function csrf_ok(): bool
{
    $token = (string) ($_POST['token'] ?? '');
    return $token !== '' && !empty($_SESSION['rkcms_install_token'])
        && hash_equals((string) $_SESSION['rkcms_install_token'], $token);
}

function random_str(int $len): string
{
    // 去掉易混淆字符
    $charset = '23456789ABCDEFGHJKMNPQRSTUVWXYZ';
    $max     = strlen($charset) - 1;
    $out     = '';
    for ($i = 0; $i < $len; $i++) {
        $out .= $charset[random_int(0, $max)];
    }
    return $out;
}

function random_secret(): string
{
    return bin2hex(random_bytes(24));
}

function old(string $key, string $default = ''): string
{
    return h($_SESSION['rkcms_cfg'][$key] ?? $default);
}

/* ==================================================================
 * 环境检测
 * ================================================================== */

/**
 * 返回环境检测的检查组。
 * 每项：[名称, 需求, 当前, 是否通过, 是否关键]
 */
function env_report(): array
{
    $phpOk     = version_compare(PHP_VERSION, RKCMS_MIN_PHP, '>=');
    $loadedExt = array_map('strtolower', get_loaded_extensions());

    $groups = [];

    $groups[] = [
        'title' => '运行环境',
        'items' => [
            ['PHP 版本', '>= ' . RKCMS_MIN_PHP, PHP_VERSION, $phpOk, true],
            ['PDO 扩展', '必须', extension_loaded('pdo') ? '已启用' : '未启用', extension_loaded('pdo'), true],
            ['PDO MySQL', '必须', extension_loaded('pdo_mysql') ? '已启用' : '未启用', extension_loaded('pdo_mysql'), true],
            ['MBString', '必须', extension_loaded('mbstring') ? '已启用' : '未启用', extension_loaded('mbstring'), true],
            ['JSON', '必须', extension_loaded('json') ? '已启用' : '未启用', extension_loaded('json'), true],
            ['Session', '必须', extension_loaded('session') ? '已启用' : '未启用', extension_loaded('session'), true],
            ['Fileinfo', '建议（后台上传校验）', extension_loaded('fileinfo') ? '已启用' : '未启用', extension_loaded('fileinfo'), false],
            ['OpenSSL', '建议', extension_loaded('openssl') ? '已启用' : '未启用', extension_loaded('openssl'), false],
            ['GD', '可选（示例图/缩略图）', extension_loaded('gd') ? '已启用' : '未启用', extension_loaded('gd'), false],
            ['FTP', '可选（FTP 图床）', extension_loaded('ftp') ? '已启用' : '未启用', extension_loaded('ftp'), false],
            ['Redis', '可选（Redis 缓存）', extension_loaded('redis') ? '已启用' : '未启用', extension_loaded('redis'), false],
        ],
    ];

    // 关键函数是否被禁用
    $needFns = ['random_bytes', 'password_hash', 'password_verify', 'hash_hmac', 'json_encode', 'file_put_contents'];
    $missing = [];
    foreach ($needFns as $fn) {
        if (!function_exists($fn)) {
            $missing[] = $fn;
        }
    }
    $groups[0]['items'][] = [
        '关键函数',
        '未被禁用',
        $missing ? implode('、', $missing) . ' 被禁用' : '正常',
        count($missing) === 0,
        true,
    ];

    // 目录读写
    $runtimeDir  = RKCMS_ROOT . '/runtime';
    $uploadsDir  = RKCMS_ROOT . '/public/uploads';
    $installDir  = RKCMS_ROOT . '/public/install';
    $sqlOk       = is_file(RKCMS_ROOT . '/database/schema.sql') && is_file(RKCMS_ROOT . '/database/seed.sql');
    $runtimeOk   = is_dir($runtimeDir) ? is_writable($runtimeDir) : is_writable(RKCMS_ROOT);
    $uploadsOk   = is_dir($uploadsDir) ? is_writable($uploadsDir) : is_writable(RKCMS_ROOT . '/public');
    $rootOk      = is_writable(RKCMS_ROOT);

    $groups[] = [
        'title' => '目录与文件',
        'items' => [
            ['项目根目录可写', '必须（写 .env / install.lock）', $rootOk ? '可写' : '不可写', $rootOk, true],
            ['runtime/ 可写', '必须（缓存、日志、session）', $runtimeOk ? '可写' : '不可写', $runtimeOk, true],
            ['public/uploads/ 可写', '建议（封面上传）', $uploadsOk ? '可写' : '不可写', $uploadsOk, false],
            ['数据库 SQL 文件', '必须', $sqlOk ? '存在' : '缺失', $sqlOk, true],
            ['public/install/ 存在', '必须（安装完成后可删）', is_dir($installDir) ? '存在' : '缺失', is_dir($installDir), true],
        ],
    ];

    return $groups;
}

/**
 * 关键项是否全部通过。
 */
function env_critical_ok(array $groups): bool
{
    foreach ($groups as $g) {
        foreach ($g['items'] as $it) {
            if ($it[4] && !$it[3]) {
                return false;
            }
        }
    }
    return true;
}

/* ==================================================================
 * SQL 导入
 * ================================================================== */

/**
 * 把 SQL 文件切成一条条语句（处理引号/反引号/注释）。
 *
 * @return string[]
 */
function sql_split(string $sql): array
{
    $statements = [];
    $buf        = '';
    $len        = strlen($sql);

    $inSingle = $inDouble = $inBacktick = false;
    $inLineComment = $inBlockComment = false;

    for ($i = 0; $i < $len; $i++) {
        $ch   = $sql[$i];
        $next = $i + 1 < $len ? $sql[$i + 1] : '';

        if ($inLineComment) {
            if ($ch === "\n") {
                $inLineComment = false;
                $buf .= $ch;
            }
            continue;
        }
        if ($inBlockComment) {
            if ($ch === '*' && $next === '/') {
                $inBlockComment = false;
                $i++;
            }
            continue;
        }
        if (!$inSingle && !$inDouble && !$inBacktick) {
            if ($ch === '-' && $next === '-') {
                $inLineComment = true;
                $i++;
                continue;
            }
            if ($ch === '#') {
                $inLineComment = true;
                continue;
            }
            if ($ch === '/' && $next === '*') {
                $inBlockComment = true;
                $i++;
                continue;
            }
        }

        $buf .= $ch;

        if ($inSingle) {
            if ($ch === '\\') {
                $buf .= $next;
                $i++;
            } elseif ($ch === "'") {
                $inSingle = false;
            }
            continue;
        }
        if ($inDouble) {
            if ($ch === '\\') {
                $buf .= $next;
                $i++;
            } elseif ($ch === '"') {
                $inDouble = false;
            }
            continue;
        }
        if ($inBacktick) {
            if ($ch === '`') {
                $inBacktick = false;
            }
            continue;
        }

        if ($ch === "'") {
            $inSingle = true;
        } elseif ($ch === '"') {
            $inDouble = true;
        } elseif ($ch === '`') {
            $inBacktick = true;
        } elseif ($ch === ';') {
            $stmt = trim($buf);
            if ($stmt !== '') {
                $statements[] = $stmt;
            }
            $buf = '';
        }
    }

    $stmt = trim($buf);
    if ($stmt !== '') {
        $statements[] = $stmt;
    }

    return $statements;
}

/**
 * 连接数据库；$create=true 时库不存在会自动建库。
 */
function db_connect(array $cfg, bool $create = true): PDO
{
    $host = (string) $cfg['host'];
    $port = (int) $cfg['port'];
    $name = (string) $cfg['name'];
    $user = (string) $cfg['user'];
    $pass = (string) $cfg['pass'];

    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_TIMEOUT            => 8,
    ];

    $dsn = 'mysql:host=' . $host . ';port=' . $port . ';charset=utf8mb4';

    try {
        $pdo = new PDO($dsn, $user, $pass, $options);
    } catch (PDOException $e) {
        throw new RuntimeException('连接数据库失败：' . $e->getMessage());
    }

    if ($create) {
        $pdo->exec(
            'CREATE DATABASE IF NOT EXISTS `' . str_replace('`', '', $name) . '`'
            . ' DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci'
        );
    }

    return new PDO($dsn . ';dbname=' . $name, $user, $pass, $options);
}

/**
 * 导入 SQL，替换表前缀。
 *
 * @return int 执行的语句数
 */
function import_sql(PDO $pdo, string $file, string $prefix): int
{
    if (!is_file($file)) {
        throw new RuntimeException('找不到 SQL 文件：' . $file);
    }

    $sql = (string) file_get_contents($file);
    if ($prefix !== 'dj_') {
        $sql = str_replace('`dj_', '`' . $prefix, $sql);
    }

    $count   = 0;
    $ignored = [1050, 1060, 1061, 1062, 1091, 1826]; // 表/字段/索引已存在

    foreach (sql_split($sql) as $stmt) {
        if ($stmt === '') {
            continue;
        }
        try {
            $pdo->exec($stmt);
            $count++;
        } catch (PDOException $e) {
            $code = (int) ($e->errorInfo[1] ?? 0);
            if (!in_array($code, $ignored, true)) {
                throw new RuntimeException('执行 SQL 失败：' . $e->getMessage() . "\n" . mb_substr($stmt, 0, 200));
            }
        }
    }

    return $count;
}

/* ==================================================================
 * .env 生成
 * ================================================================== */

function env_value(string $v): string
{
    $v = str_replace(["\r\n", "\r", "\n"], ' ', $v);
    return trim(str_replace('#', '', $v));
}

function env_text(array $v): string
{
    $line = static fn(string $k, string $val): string => $k . ' = ' . env_value($val) . PHP_EOL;

    $s  = '# RKCMS ' . RKCMS_VERSION . ' generated by installer at ' . date('Y-m-d H:i:s') . PHP_EOL;
    $s .= $line('APP_DEBUG', 'false');
    $s .= PHP_EOL;
    $s .= '[APP]' . PHP_EOL;
    $s .= $line('DEFAULT_APP', 'index') . $line('DEFAULT_TIMEZONE', 'Asia/Shanghai');
    $s .= PHP_EOL;
    $s .= '[DATABASE]' . PHP_EOL;
    $s .= $line('TYPE', 'mysql') . $line('HOSTNAME', $v['db_host']) . $line('HOSTPORT', (string) $v['db_port'])
        . $line('DATABASE', $v['db_name']) . $line('USERNAME', $v['db_user']) . $line('PASSWORD', $v['db_pass'])
        . $line('CHARSET', 'utf8mb4') . $line('PREFIX', $v['db_prefix']);
    $s .= PHP_EOL;
    $s .= '[SITE]' . PHP_EOL;
    $s .= $line('NAME', $v['site_name']) . $line('BASE_URL', $v['base_url'])
        . $line('CDN', $v['cdn']) . $line('SECRET', $v['secret']);
    $s .= PHP_EOL;
    $s .= '[THEME]' . PHP_EOL;
    $s .= $line('NAME', 'default');
    $s .= PHP_EOL;

    // 本机 Redis 可用则默认 redis 缓存，否则 file
    $redisOk = false;
    if (class_exists('\\Redis')) {
        $fp = @fsockopen('127.0.0.1', 6379, $errno, $errstr, 0.5);
        if ($fp) {
            $redisOk = true;
            fclose($fp);
        }
    }
    $s .= '[CACHE]' . PHP_EOL;
    $s .= $line('DRIVER', $redisOk ? 'redis' : 'file') . $line('PREFIX', 'rkcms:');
    $s .= PHP_EOL;
    $s .= '[REDIS]' . PHP_EOL;
    $s .= $line('HOST', '127.0.0.1') . $line('PORT', '6379') . $line('PASSWORD', '') . $line('SELECT', '0');

    return $s;
}

/* ==================================================================
 * 安装执行
 * ================================================================== */

/**
 * @return array{ok:bool, error:string, log:array, card:?array}
 */
function run_install(array $v): array
{
    $log = [];

    try {
        $pdo = db_connect([
            'host' => $v['db_host'], 'port' => $v['db_port'],
            'name' => $v['db_name'], 'user' => $v['db_user'], 'pass' => $v['db_pass'],
        ]);
    } catch (RuntimeException $e) {
        return ['ok' => false, 'error' => $e->getMessage(), 'log' => $log, 'card' => null];
    }

    try {
        $n = import_sql($pdo, RKCMS_ROOT . '/database/schema.sql', $v['db_prefix']);
        $log[] = '建表完成，执行 ' . $n . ' 条语句';

        if ($v['demo'] === '1') {
            $n = import_sql($pdo, RKCMS_ROOT . '/database/seed.sql', $v['db_prefix']);
            $log[] = '演示数据导入完成，执行 ' . $n . ' 条语句';
        }

        // 分表序号初始化
        $pdo->exec('INSERT INTO `' . $v['db_prefix'] . 'drama_seq` (`id`, `next_id`) SELECT 1, COALESCE(MAX(`id`), 0) + 1 FROM `' . $v['db_prefix'] . 'drama_1` ON DUPLICATE KEY UPDATE `next_id` = VALUES(`next_id`)');
        $log[] = '短剧分表序号已初始化';

        // 测试月卡
        $card = null;
        if ($v['test_card'] === '1') {
            $card = ['no' => random_str(8) . '-' . random_str(8)];
            $stmt = $pdo->prepare(
                'INSERT INTO `' . $v['db_prefix'] . 'card` (batch_no, card_no, type, days, status, expire_at, created_at)'
                . ' VALUES (?, ?, ?, 30, 0, ?, ?)'
            );
            $stmt->execute(['install', $card['no'], 'month', time() + 86400 * 3650, time()]);
            $log[] = '测试月卡已生成';
        }
    } catch (RuntimeException $e) {
        return ['ok' => false, 'error' => $e->getMessage(), 'log' => $log, 'card' => $card ?? null];
    }

    // 写 .env
    $envFile = RKCMS_ROOT . '/.env';
    if (@file_put_contents($envFile, env_text($v)) === false) {
        return ['ok' => false, 'error' => '写入 .env 失败，请检查项目根目录写权限', 'log' => $log, 'card' => $card];
    }
    $log[] = '.env 已写入';

    // 安装锁
    @file_put_contents(RKCMS_LOCK, 'RKCMS ' . RKCMS_VERSION . ' installed at ' . date('Y-m-d H:i:s') . PHP_EOL);

    // runtime 目录里可能残留旧缓存
    foreach (glob(RKCMS_ROOT . '/runtime/cache/*') ?: [] as $f) {
        is_file($f) ? @unlink($f) : null;
    }

    return ['ok' => true, 'error' => '', 'log' => $log, 'card' => $card];
}

/* ==================================================================
 * 路由
 * ================================================================== */

$step   = (string) ($_GET['step'] ?? 'license');
$errors = [];

$licenseText = <<<TXT
MIT License

Copyright (c) 2026 RKCMS

Permission is hereby granted, free of charge, to any person obtaining a copy
of this software and associated documentation files (the "Software"), to deal
in the Software without restriction, including without limitation the rights
to use, copy, modify, merge, publish, distribute, sublicense, and/or sell
copies of the Software, and to permit persons to whom the Software is
furnished to do so, subject to the following conditions:

The above copyright notice and this permission notice shall be included in all
copies or substantial portions of the Software.

THE SOFTWARE IS PROVIDED "AS IS", WITHOUT WARRANTY OF ANY KIND, EXPRESS OR
IMPLIED, INCLUDING BUT NOT LIMITED TO THE WARRANTIES OF MERCHANTABILITY,
FITNESS FOR A PARTICULAR PURPOSE AND NONINFRINGEMENT. IN NO EVENT SHALL THE
AUTHORS OR COPYRIGHT HOLDERS BE LIABLE FOR ANY CLAIM, DAMAGES OR OTHER
LIABILITY, WHETHER IN AN ACTION OF CONTRACT, TORT OR OTHERWISE, ARISING FROM,
OUT OF OR IN CONNECTION WITH THE SOFTWARE OR THE USE OR OTHER DEALINGS IN THE
SOFTWARE.
TXT;

// ---- 已安装 ----
if (is_installed()) {
    render_page('已安装', 'done', static function () {
        ?>
        <div class="card">
            <h2>RKCMS 已经安装过了</h2>
            <p class="muted">检测到项目根目录存在 <code>install.lock</code>。如需重装，请先删除该文件，再删除 public/install 后重新上传安装包。</p>
            <div class="actions"><a class="btn" href="/">回到首页</a></div>
        </div>
        <?php
    });
    exit;
}

// ---- 第 2 步：保存配置并发起安装 ----
if ($step === 'setup' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_ok()) {
        $errors[] = '安全令牌已失效，请刷新页面重试。';
    }
    if (empty($_SESSION['rkcms_license_ok'])) {
        $errors[] = '请先同意开源协议并完成环境检测。';
    }

    $cfg = [
        'db_host'   => trim((string) ($_POST['db_host'] ?? '')),
        'db_port'   => trim((string) ($_POST['db_port'] ?? '3306')),
        'db_name'   => trim((string) ($_POST['db_name'] ?? '')),
        'db_prefix' => trim((string) ($_POST['db_prefix'] ?? 'dj_')),
        'db_user'   => trim((string) ($_POST['db_user'] ?? '')),
        'db_pass'   => (string) ($_POST['db_pass'] ?? ''),
        'site_name' => trim((string) ($_POST['site_name'] ?? 'RKCMS')),
        'base_url'  => trim((string) ($_POST['base_url'] ?? '')),
        'cdn'       => trim((string) ($_POST['cdn'] ?? '')),
        'demo'      => isset($_POST['demo']) ? '1' : '0',
        'test_card' => isset($_POST['test_card']) ? '1' : '0',
        'overwrite' => isset($_POST['overwrite']) ? '1' : '0',
    ];

    if ($cfg['db_host'] === '') {
        $errors[] = '数据库地址不能为空。';
    }
    if (!ctype_digit($cfg['db_port']) || (int) $cfg['db_port'] <= 0) {
        $errors[] = '数据库端口不合法。';
    }
    if (!preg_match('/^[A-Za-z0-9_]+$/', $cfg['db_name'])) {
        $errors[] = '数据库名只能包含字母、数字、下划线。';
    }
    if (!preg_match('/^[a-z0-9_]+$/', $cfg['db_prefix']) || !str_ends_with($cfg['db_prefix'], '_')) {
        $errors[] = '表前缀只能小写字母/数字/下划线，且必须以 _ 结尾。';
    }
    if ($cfg['db_user'] === '') {
        $errors[] = '数据库账号不能为空。';
    }
    if ($cfg['site_name'] === '' || mb_strlen($cfg['site_name']) > 40) {
        $errors[] = '站点名称需为 1-40 个字符。';
    }
    if ($cfg['base_url'] !== '' && !preg_match('#^https?://[^\s]+$#i', $cfg['base_url'])) {
        $errors[] = '站点根地址需形如 https://example.com（留空则用当前域名）。';
    }

    if (!$errors) {
        try {
            $pdo = db_connect([
                'host' => $cfg['db_host'], 'port' => $cfg['db_port'],
                'name' => $cfg['db_name'], 'user' => $cfg['db_user'], 'pass' => $cfg['db_pass'],
            ]);

            $tables = [];
            foreach ($pdo->query('SHOW TABLES') as $row) {
                $tables[] = (string) array_values($row)[0];
            }
            $prefixed = array_filter($tables, static fn(string $t): bool => str_starts_with($t, $cfg['db_prefix']));
            $other    = array_diff($tables, $prefixed);

            if ($other) {
                $errors[] = '该数据库里还有非本系统前缀的表（' . implode('、', array_slice($other, 0, 5)) . '），请换一个数据库或先备份清理。';
            } elseif ($prefixed && $cfg['overwrite'] !== '1') {
                $errors[] = '数据库中已存在 ' . count($prefixed) . ' 张带相同前缀的表。确认覆盖请勾选「清空已有数据」。';
            } elseif ($prefixed && $cfg['overwrite'] === '1') {
                foreach ($prefixed as $t) {
                    $pdo->exec('DROP TABLE IF EXISTS `' . str_replace('`', '', $t) . '`');
                }
            }
        } catch (Throwable $e) {
            $errors[] = '数据库连接失败：' . $e->getMessage();
        }
    }

    if ($errors) {
        $_SESSION['rkcms_cfg'] = $cfg;
        render_setup($errors);
        exit;
    }

    $cfg['secret'] = random_secret();
    $_SESSION['rkcms_cfg'] = $cfg;
    render_install();
    exit;
}

// ---- 第 3 步：执行安装 ----
if ($step === 'install' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_ok() || empty($_SESSION['rkcms_cfg'])) {
        header('Location: ?step=setup');
        exit;
    }

    $result = run_install($_SESSION['rkcms_cfg']);
    if (!$result['ok']) {
        render_install([$result['error']]);
        exit;
    }

    unset($_SESSION['rkcms_cfg'], $_SESSION['rkcms_license_ok']);
    render_done($result);
    exit;
}

// ---- 第 1 步：同意协议 + 环境检测 ----
if ($step === 'license' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $groups = env_report();
    if (!csrf_ok()) {
        $errors[] = '安全令牌已失效，请刷新页面重试。';
    }
    if (empty($_POST['license_agree'])) {
        $errors[] = '请先阅读并同意开源协议。';
    }
    if (!env_critical_ok($groups)) {
        $errors[] = '存在未通过的关键环境检测项，请处理后再继续。';
    }

    if (!$errors) {
        $_SESSION['rkcms_license_ok'] = true;
        header('Location: ?step=setup');
        exit;
    }
    render_license($errors);
    exit;
}

// ---- 页面分发 ----
switch ($step) {
    case 'setup':
        if (empty($_SESSION['rkcms_license_ok'])) {
            header('Location: ?step=license');
            exit;
        }
        render_setup($errors);
        break;

    case 'install':
        if (empty($_SESSION['rkcms_cfg'])) {
            header('Location: ?step=setup');
            exit;
        }
        render_install($errors);
        break;

    default:
        render_license($errors);
}

/* ==================================================================
 * 页面渲染
 * ================================================================== */

function render_page(string $title, string $currentStep, callable $body): void
{
    $steps = ['license' => '协议与环境', 'setup' => '数据库配置', 'install' => '执行安装', 'done' => '完成'];
    ?>
<!doctype html>
<html lang="zh-CN">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= h($title) ?> · RKCMS 安装向导</title>
<style>
:root{--bg:#0d0f14;--panel:#151922;--line:#262c39;--text:#e9ecf2;--muted:#8f97a8;--accent:#ff3b5c;--ok:#38d39f;--warn:#f5b74a;--bad:#ff5d5d}
*{box-sizing:border-box}
body{margin:0;background:radial-gradient(1200px 600px at 50% -10%,#2a0f1a 0%,var(--bg) 55%);color:var(--text);font:15px/1.65 "Microsoft YaHei","PingFang SC",system-ui,sans-serif;min-height:100vh}
a{color:var(--accent);text-decoration:none}
a:hover{text-decoration:underline}
.wrap{max-width:880px;margin:0 auto;padding:40px 20px 60px}
.brand{display:flex;align-items:center;gap:14px;margin-bottom:26px}
.logo{width:46px;height:46px;border-radius:12px;background:linear-gradient(135deg,#ff3b5c,#ff7a45);display:flex;align-items:center;justify-content:center;font-weight:800;font-size:15px;letter-spacing:.5px}
.brand h1{font-size:22px;margin:0}
.brand p{margin:0;color:var(--muted);font-size:13px}
.steps{display:flex;gap:8px;margin:0 0 22px;flex-wrap:wrap}
.step{flex:1;min-width:150px;padding:10px 14px;border:1px solid var(--line);border-radius:10px;color:var(--muted);font-size:13px;background:rgba(21,25,34,.6)}
.step b{display:block;font-size:12px;opacity:.7}
.step.active{border-color:var(--accent);color:var(--text);background:rgba(255,59,92,.08)}
.step.done{border-color:rgba(56,211,159,.5);color:var(--ok)}
.card{background:var(--panel);border:1px solid var(--line);border-radius:16px;padding:26px}
.card h2{margin:0 0 8px;font-size:19px}
.muted{color:var(--muted);font-size:13px}
.err{background:rgba(255,93,93,.1);border:1px solid rgba(255,93,93,.4);color:#ffb4b4;border-radius:10px;padding:10px 14px;margin-bottom:14px;font-size:13px}
.err ul{margin:6px 0 0;padding-left:18px}
table.env{width:100%;border-collapse:collapse;margin:6px 0 14px}
table.env th{text-align:left;font-size:12px;color:var(--muted);font-weight:600;padding:10px 10px 6px;border-bottom:1px solid var(--line)}
table.env td{padding:9px 10px;border-bottom:1px dashed rgba(38,44,57,.8);font-size:13px}
table.env tr:last-child td{border-bottom:0}
.ok{color:var(--ok)} .bad{color:var(--bad)} .warn{color:var(--warn)}
pre.license{max-height:260px;overflow:auto;background:#0e1218;border:1px solid var(--line);border-radius:10px;padding:16px;font:12px/1.6 Consolas,monospace;color:#c7cede;white-space:pre-wrap;scrollbar-width:thin;scrollbar-color:#2a3140 #0e1218}
pre.license::-webkit-scrollbar{width:10px;height:10px}
pre.license::-webkit-scrollbar-track{background:#0e1218}
pre.license::-webkit-scrollbar-thumb{background:#2a3140;border-radius:6px}
.check{display:flex;align-items:flex-start;gap:10px;margin:14px 0;font-size:14px;cursor:pointer}
.check input{margin-top:4px;accent-color:var(--accent)}
.btn{display:inline-block;border:0;border-radius:10px;background:var(--accent);color:#fff;font-weight:700;font-size:15px;padding:11px 26px;cursor:pointer}
.btn[disabled],.btn.disabled{opacity:.45;cursor:not-allowed;pointer-events:none}
.btn.ghost{background:transparent;border:1px solid var(--line);color:var(--text);font-weight:500}
.actions{display:flex;gap:12px;align-items:center;margin-top:18px}
.grid{display:grid;grid-template-columns:1fr 1fr;gap:14px}
.field label{display:block;font-size:13px;color:var(--muted);margin:0 0 6px}
.field input[type=text],.field input[type=password],.field input[type=number]{width:100%;background:#0e1218;border:1px solid var(--line);border-radius:9px;color:var(--text);padding:10px 12px;font-size:14px;outline:0}
.field input:focus{border-color:var(--accent)}
.field .hint{color:#6f7788;font-size:12px;margin-top:4px}
.span2{grid-column:span 2}
@media(max-width:700px){.grid{grid-template-columns:1fr}.span2{grid-column:auto}.card{padding:20px 16px}.wrap{padding:26px 14px 40px}}
.foot{margin-top:22px;color:#5d6576;font-size:12px;text-align:center}
.card-item{padding:14px 16px;border-radius:12px;background:rgba(255,59,92,.08);border:1px solid rgba(255,59,92,.3);margin-top:12px}
.card-item b{font-family:ui-monospace,Consolas,monospace;letter-spacing:1px}
ul.log{margin:12px 0 0;padding-left:18px;font-size:13px;color:#c7cede}
</style>
</head>
<body>
<div class="wrap">
    <div class="brand">
        <div class="logo">RK</div>
        <div>
            <h1>RKCMS <span style="font-size:12px;color:var(--muted);font-weight:400">v<?= h(RKCMS_VERSION) ?></span></h1>
            <p>短剧站系统 · 安装向导</p>
        </div>
    </div>
    <div class="steps">
        <?php foreach ($steps as $key => $label): ?>
            <div class="step <?= $key === $currentStep ? 'active' : (array_search($key, array_keys($steps), true) < array_search($currentStep, array_keys($steps), true) ? 'done' : '') ?>">
                <b><?= array_search($key, array_keys($steps), true) + 1 ?>/<?= count($steps) ?></b><?= h($label) ?>
            </div>
        <?php endforeach; ?>
    </div>
    <?php $body(); ?>
    <div class="foot">RKCMS v<?= h(RKCMS_VERSION) ?> · MIT License · PHP <?= h(PHP_VERSION) ?></div>
</div>
</body>
</html>
    <?php
}

function render_license(array $errors): void
{
    $groups = env_report();
    $ok     = env_critical_ok($groups);
    render_page('开源协议与环境检测', 'license', static function () use ($groups, $ok, $errors) {
        ?>
        <div class="card">
            <h2>开源协议</h2>
            <p class="muted">RKCMS 基于 MIT 协议开源，可免费用于商业项目。安装前请阅读并同意协议。</p>
            <pre class="license"><?= h($GLOBALS['licenseText']) ?></pre>

            <h2 style="margin-top:26px">环境检测</h2>
            <p class="muted">标记为「必须」的项目未通过时无法继续安装。</p>
            <?php foreach ($groups as $group): ?>
                <table class="env">
                    <tr><th colspan="3"><?= h($group['title']) ?></th></tr>
                    <?php foreach ($group['items'] as $it): ?>
                        <tr>
                            <td><?= h($it[0]) ?><br><span class="muted"><?= h($it[1]) ?></span></td>
                            <td style="width:120px"><?= h($it[2]) ?></td>
                            <td style="width:90px" class="ok"><?= $it[3] ? '通过' : ($it[4] ? '未通过' : '—') ?></td>
                        </tr>
                    <?php endforeach; ?>
                </table>
            <?php endforeach; ?>

            <?php if ($errors): ?>
                <div class="err"><ul><?php foreach ($errors as $e): ?><li><?= h($e) ?></li><?php endforeach; ?></ul></div>
            <?php endif; ?>

            <form method="post" action="?step=license">
                <input type="hidden" name="token" value="<?= h(csrf_token()) ?>">
                <label class="check">
                    <input type="checkbox" name="license_agree" value="1" <?= $ok ? '' : '' ?>>
                    <span>我已阅读并同意以上开源协议</span>
                </label>
                <div class="actions">
                    <button class="btn <?= $ok ? '' : 'disabled' ?>" type="submit" <?= $ok ? '' : 'disabled' ?>>同意并继续</button>
                    <?php if (!$ok): ?><span class="muted">请先修复未通过的关键项</span><?php endif; ?>
                </div>
            </form>
        </div>
        <?php
    });
}

function render_setup(array $errors): void
{
    render_page('数据库与站点配置', 'setup', static function () use ($errors) {
        ?>
        <div class="card">
            <h2>数据库与站点配置</h2>
            <p class="muted">安装程序会自动建库、建表、导入演示数据，并写入 .env。</p>

            <?php if ($errors): ?>
                <div class="err"><ul><?php foreach ($errors as $e): ?><li><?= h($e) ?></li><?php endforeach; ?></ul></div>
            <?php endif; ?>

            <form method="post" action="?step=setup" autocomplete="off">
                <input type="hidden" name="token" value="<?= h(csrf_token()) ?>">
                <div class="grid">
                    <div class="field"><label>数据库地址</label><input type="text" name="db_host" value="<?= old('db_host', '127.0.0.1') ?>"></div>
                    <div class="field"><label>端口</label><input type="text" name="db_port" value="<?= old('db_port', '3306') ?>"></div>
                    <div class="field"><label>数据库名</label><input type="text" name="db_name" value="<?= old('db_name', 'rkcms') ?>"><div class="hint">不存在会自动创建</div></div>
                    <div class="field"><label>表前缀</label><input type="text" name="db_prefix" value="<?= old('db_prefix', 'dj_') ?>"><div class="hint">小写字母/数字/下划线，需以 _ 结尾</div></div>
                    <div class="field"><label>数据库账号</label><input type="text" name="db_user" value="<?= old('db_user', 'root') ?>"></div>
                    <div class="field"><label>数据库密码</label><input type="password" name="db_pass" value="<?= old('db_pass') ?>"></div>

                    <div class="field span2"><label>站点名称</label><input type="text" name="site_name" value="<?= old('site_name', 'RKCMS') ?>" maxlength="40"><div class="hint">用于网页 title、页脚等</div></div>
                    <div class="field span2"><label>站点根地址（可选）</label><input type="text" name="base_url" value="<?= old('base_url') ?>" placeholder="https://example.com，留空则自动用当前域名"><div class="hint">生成站内链接用的绝对地址</div></div>
                    <div class="field span2"><label>CDN 前缀（可选）</label><input type="text" name="cdn" value="<?= old('cdn') ?>" placeholder="https://img.example.com"></div>
                </div>

                <label class="check"><input type="checkbox" name="demo" value="1" <?= old('demo', '1') === '1' ? 'checked' : '' ?>><span>导入演示数据（示例剧集、分类、测试会员）</span></label>
                <label class="check"><input type="checkbox" name="test_card" value="1" <?= old('test_card', '1') === '1' ? 'checked' : '' ?>><span>生成一张测试月卡（安装完成后显示卡号）</span></label>
                <label class="check"><input type="checkbox" name="overwrite" value="1" <?= old('overwrite') === '1' ? 'checked' : '' ?>><span>清空已有数据（勾选后会删除同前缀的旧表，无法恢复）</span></label>

                <div class="actions">
                    <button class="btn" type="submit">下一步：确认安装</button>
                    <a class="btn ghost" href="?step=license">上一步</a>
                </div>
            </form>
        </div>
        <?php
    });
}

function render_install(array $errors = []): void
{
    $cfg = $_SESSION['rkcms_cfg'] ?? [];
    render_page('确认安装', 'install', static function () use ($cfg, $errors) {
        ?>
        <div class="card">
            <h2>确认安装</h2>
            <p class="muted">安装将写入 .env 并生成 install.lock，请确认以下信息。</p>

            <?php if ($errors): ?>
                <div class="err"><ul><?php foreach ($errors as $e): ?><li><?= h($e) ?></li><?php endforeach; ?></ul></div>
            <?php endif; ?>

            <table class="env">
                <tr><th colspan="2">安装信息</th></tr>
                <tr><td>站点名称</td><td><?= h($cfg['site_name'] ?? '') ?></td></tr>
                <tr><td>数据库</td><td><?= h(($cfg['db_user'] ?? '') . '@' . ($cfg['db_host'] ?? '') . ':' . ($cfg['db_port'] ?? '') . '/' . ($cfg['db_name'] ?? '')) ?></td></tr>
                <tr><td>表前缀</td><td><code><?= h($cfg['db_prefix'] ?? '') ?></code></td></tr>
                <tr><td>演示数据</td><td><?= ($cfg['demo'] ?? '') === '1' ? '导入' : '不导入' ?></td></tr>
                <tr><td>测试月卡</td><td><?= ($cfg['test_card'] ?? '') === '1' ? '生成' : '不生成' ?></td></tr>
                <tr><td>覆盖旧表</td><td><?= ($cfg['overwrite'] ?? '') === '1' ? '是' : '否' ?></td></tr>
            </table>

            <form method="post" action="?step=install">
                <input type="hidden" name="token" value="<?= h(csrf_token()) ?>">
                <div class="actions">
                    <button class="btn" type="submit">开始安装</button>
                    <a class="btn ghost" href="?step=setup">上一步</a>
                </div>
            </form>
        </div>
        <?php
    });
}

function render_done(array $result): void
{
    render_page('安装完成', 'done', static function () use ($result) {
        ?>
        <div class="card">
            <h2>🎉 RKCMS 安装完成</h2>
            <p class="muted">建议立刻删除 <code>public/install</code> 目录，避免被人重复安装。</p>

            <ul class="log">
                <?php foreach ($result['log'] as $line): ?>
                    <li><?= h($line) ?></li>
                <?php endforeach; ?>
            </ul>

            <?php if (!empty($result['card'])): ?>
                <div class="card-item">
                    <div class="muted">测试月卡（30 天）</div>
                    <b><?= h($result['card']['no']) ?></b>
                </div>
            <?php endif; ?>

            <div class="actions">
                <a class="btn" href="/">打开前台</a>
                <a class="btn ghost" href="/admin/">打开后台</a>
            </div>

            <p class="muted" style="margin-top:18px">
                提示：后台默认账号为 admin / Admin@123456，部署前请修改；.env 里的 SITE_SECRET 也已随机生成。
            </p>
        </div>
        <?php
    });
}
