<?php
// Usage: php tests/run.php [group ...]   (needs the dev server on 127.0.0.1:8099 and a database seeded with tools/seed_demo.php)
require __DIR__ . '/lib.php';
use ITOMS\Database as DB;
DB::exec('DELETE FROM login_attempts');
$__groups = array_slice($argv, 1);
foreach (['auth', 'helpdesk', 'assets', 'loans', 'knowledge', 'monitoring', 'offline', 'security', 'integration'] as $g) {
    if ($__groups && !in_array($g, $__groups, true)) { continue; }
    foreach (glob(__DIR__ . "/$g/*.php") as $f) { require $f; }
}
$rc = finish();
// Write a machine-generated report so results are never hand-edited.
$md = "# Test report\n\nGenerated " . gmdate('c') . " by `php tests/run.php`.\n\n**Passed " . $GLOBALS['T']['pass'] . " · Failed " . $GLOBALS['T']['fail'] . " · Skipped " . $GLOBALS['T']['skip'] . "**\n";
$cur = ''; foreach ($GLOBALS['T']['log'] as [$g, $n, $s, $d]) { if ($g !== $cur) { $md .= "\n## $g\n\n| Result | Test | Note |\n|---|---|---|\n"; $cur = $g; } $md .= "| $s | " . str_replace('|', '/', $n) . " | " . str_replace(['|', "\n"], ['/', ' '], $d) . " |\n"; }
file_put_contents(dirname(__DIR__) . '/docs/TEST_REPORT.md', $md);
exit($rc);
