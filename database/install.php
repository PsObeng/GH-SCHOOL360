<?php
/**
 * Installer: creates the database, applies the schema and loads demo data.
 *   php database/install.php            install if empty
 *   php database/install.php --fresh    drop and reinstall
 *   php database/install.php --empty    schema + school settings only, no demo pupils (production start)
 */
if (PHP_SAPI !== 'cli') { http_response_code(403); exit('CLI only'); }
require dirname(__DIR__) . '/app/bootstrap.php';

$c = cfg('db'); // set DB_NAME in the environment to install into another database (tests use gh_school360_test)
$pdo = new PDO("mysql:host={$c['host']};port={$c['port']};charset=utf8mb4", $c['user'], $c['pass'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
if (in_array('--fresh', $argv, true)) { $pdo->exec("DROP DATABASE IF EXISTS `{$c['name']}`"); echo "Dropped existing database.\n"; }
$pdo->exec("CREATE DATABASE IF NOT EXISTS `{$c['name']}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
$pdo->exec("USE `{$c['name']}`");
if ($pdo->query("SHOW TABLES LIKE 'settings'")->fetch()) { echo "Database already installed. Use --fresh to reinstall.\n"; exit(0); }

foreach (array_filter(array_map('trim', explode(";\n", preg_replace('/^--.*$/m', '', file_get_contents(__DIR__ . '/schema.sql'))))) as $stmt) $pdo->exec($stmt);
echo "Schema applied.\n";

$GLOBALS['SEED_EMPTY'] = in_array('--empty', $argv, true);
$t0 = microtime(true);
db()->beginTransaction();          // one transaction: thousands of inserts without a disk flush each
try { require __DIR__ . '/seed.php'; db()->commit(); }
catch (Throwable $e) { db()->rollBack(); fwrite(STDERR, "Seed failed: " . $e->getMessage() . ' @ ' . basename($e->getFile()) . ':' . $e->getLine() . "\n"); exit(1); }
printf("Seeded in %.1fs.\n", microtime(true) - $t0);
echo "Done. Open http://localhost" . cfg('base_path') . "/\n";
