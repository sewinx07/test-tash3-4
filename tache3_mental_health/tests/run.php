<?php
declare(strict_types=1);

/**
 * Tache 3 — Lanceur de tests.
 *
 * Usage (depuis la racine de l'application) :
 *     php tests/run.php
 */

require __DIR__ . '/bootstrap.php';

$testFiles = glob(__DIR__ . '/*Test.php') ?: [];
sort($testFiles);
foreach ($testFiles as $testFile) {
    require_once $testFile;
}

$tests   = $GLOBALS['mh_tests'];
$passed  = 0;
$failed  = 0;
$failures = [];

echo "Tache 3 — " . count($tests) . " test(s)\n";
echo str_repeat('=', 60) . "\n";

foreach ($tests as $name => $callback) {
    try {
        $callback();
        $passed++;
        echo "[OK]   " . $name . "\n";
    } catch (Throwable $exception) {
        $failed++;
        $failures[$name] = $exception;
        echo "[FAIL] " . $name . "\n";
        echo "       " . $exception->getMessage() . "\n";
    }
}

echo str_repeat('-', 60) . "\n";
echo "Réussis : {$passed} — Échecs : {$failed}\n";

if ($failed > 0) {
    exit(1);
}
