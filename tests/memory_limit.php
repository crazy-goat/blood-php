<?php
// A value above memory_limit gives the usual error of PHP, and the shutdown functions run. Without the check of the
// package, the current PHP releases stop the process with status 137 above two times memory_limit.
function fail(string $what, string $got): never { echo "FAIL $what\n$got\n"; exit(1); }
function child(string $code, string $more = ''): array {
    $command = escapeshellarg(PHP_BINARY) . " -n $more -d display_errors=1 -d log_errors=0 -d html_errors=0 -d " . escapeshellarg('extension=' . getenv('EXTENSION'));
    exec("$command -r " . escapeshellarg('register_shutdown_function(fn() => print("shutdown")); ini_set("memory_limit", "8M"); ' . $code) . ' 2>&1', $lines, $status);
    return [implode("\n", $lines), $status];
}
$ways = [];
foreach (['string', 'call', 'calls', 'property', 'state', 'ints', 'strings', 'keys', 'arrays', 'callables', 'call_refs', 'reversed'] as $how) $ways[$how] = "Types\\large('$how', %d, fn(...\$a) => count(\$a), new stdClass);";
$ways['write'] = 'ob_start(); Types\large("write", %d); ob_end_clean();';
$ways['callable'] = 'Types\large_callable(%d);';
foreach ($ways as $how => $code) {
    [$out, $status] = child(sprintf($code, 1000000) . ' echo "done ";');
    if ([$out, $status] !== ['done shutdown', 0]) fail("$how: small", "$out, status $status");
    foreach ([9000000, 15000000, 40000000] as $size) {
        [$out, $status] = child('try { ' . sprintf($code, $size) . ' } catch (Throwable) { echo "caught"; } finally { echo "finally"; } echo "after";');
        if ($status !== 255 || !str_contains($out, 'Fatal error: Allowed memory size of 8388608 bytes exhausted') || !str_ends_with($out, 'shutdown') || preg_match('/caught|finally|after/', $out)) fail("$how: $size", "$out, status $status");
    }
}
// PHP makes a second table for these keys, so the size of the result is far from the size that PHP needs.
foreach ([9, 10, 17, 34, 40, 70] as $limit) {
    [$out, $status] = child("ini_set('memory_limit', '{$limit}M'); Types\\large('reversed', " . (int) ($limit * 0.8 * (1 << 20)) . ');');
    if ($status !== 255 || !str_contains($out, 'Fatal error: Allowed memory size') || !str_ends_with($out, 'shutdown')) fail("reversed: $limit MB", "$out, status $status");
}
// Without output buffering, PHP does not keep the text.
[$out, $status] = child('Types\large("write", 20000000);');
if ([strlen($out), $status] !== [20000008, 0]) fail('write', strlen($out) . ", status $status");
// The check does not refuse a value that fits, also with much memory in use.
[$out, $status] = child('$all = []; for ($i = 0; $i < 6; $i++) $all[] = Types\large("string", 1000000); echo strlen(implode("", array_map(fn($s) => $s[0], $all)));');
if ([$out, $status] !== ['6shutdown', 0]) fail('values that fit', "$out, status $status");
// No limit, and a limit that the code changes.
[$out, $status] = child('ini_set("memory_limit", "-1"); echo strlen(Types\large("string", 40000000)); ini_set("memory_limit", "100M"); echo strlen(Types\large("string", 40000000));');
if ([$out, $status] !== ['4000000040000000shutdown', 0]) fail('no limit', "$out, status $status");
echo "memory limit OK\n";
