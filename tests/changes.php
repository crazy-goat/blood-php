<?php
// on_change and on_info.
require_once __DIR__ . '/child.php';

function equal(string $what, mixed $got, mixed $want): void { if ($got !== $want) { echo "FAIL $what: "; var_dump($got); exit(1); } }

$folder = dirname(getenv('EXTENSION'));
function run(string $code, array $names = ['blood_types'], string $options = ''): string {
    global $folder;
    $files = ['blood_types' => 'types', 'blood_hello' => 'hello', 'blood_money' => 'money'];
    $load = '';
    foreach ($names as $name) { $load .= ' -d ' . escapeshellarg("extension=$folder/$files[$name].so"); }
    return (string) shell_exec(escapeshellarg(PHP_BINARY) . " -n -d display_errors=0 -d log_errors=1 -d error_log= $options$load" . script($code) . ' 2>&1');
}
function watched(string $out): array { preg_match_all('/watched (![a-z]*)/', $out, $found); return $found[1]; }

// At the start, ini_set, ini_restore, and the end of the request.
$out = run('ini_set("blood_types.watched", "!a"); echo "restore\n"; ini_restore("blood_types.watched"); ini_set("blood_types.watched", "!b"); echo "end\n";', options: '-d blood_types.watched=!ini');
equal('order', watched($out), ['!ini', '!a', '!ini', '!b', '!ini']);
equal('the end of the request', strrpos($out, 'watched !ini') > strpos($out, "end\n"), true);

// PHP code runs from on_change in ini_set, also inside a hook of the request.
equal('a call', str_contains(run('ini_set("blood_types.watched", "!call");'), "called\n"), true);
equal('state', str_contains(run('ini_set("blood_types.watched", "!state"); echo "ok";'), 'ok'), true);

// At the end of the request and at the start, a call to PHP is an error and not a crash.
foreach (['!call', '!state', '!class'] as $value) {
    $out = run('ini_set("blood_types.watched", "!x"); echo "end\n";', options: "-d blood_types.watched=$value");
    equal("$value without PHP", [substr_count($out, 'on_change failed: Blood trap: assertion_failed in php:php.current_call'), str_contains($out, "end\n")], [2, true]);
}

// The rows of this moment, for phpinfo() and php --ri.
equal('no row', str_contains(run('(new ReflectionExtension("blood_types"))->info();'), 'Watched'), false);
equal('a row', str_contains(run('ini_set("blood_types.watched", "!a"); (new ReflectionExtension("blood_types"))->info();'), 'Watched => !A'), true);
$ri = shell_exec(escapeshellarg(PHP_BINARY) . ' -n -d blood_types.watched=!ri -d ' . escapeshellarg("extension=$folder/types.so") . ' --ri blood_types 2>&1');
equal('--ri', str_contains($ri, 'Watched => !RI'), true);
