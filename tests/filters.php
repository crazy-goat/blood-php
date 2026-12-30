<?php
// Stream filters with a class of the extension.
require_once __DIR__ . '/child.php';
function check(mixed $got, mixed $want, string $what): void { if ($got !== $want) { echo "FAIL $what\ngot:  "; var_dump($got); echo 'want: '; var_dump($want); exit(1); } }
function error(Closure $run): string { try { $run(); } catch (Throwable $e) { return get_class($e) . ': ' . $e->getMessage(); } return 'no error'; }
function run(string $code): string { return (string) shell_exec(escapeshellarg(PHP_BINARY) . ' -n -d display_errors=1 -d html_errors=0 -d extension=' . escapeshellarg(getenv('TYPES_EXTENSION')) . script($code) . ' 2>&1'); }

check(array_values(array_filter(stream_get_filters(), fn ($f) => str_starts_with($f, 'types'))), ['types.upper', 'types.drop.*'], 'the names');
function memory(string $text) { $f = fopen('php://memory', 'w+'); fwrite($f, $text); rewind($f); return $f; }
$text = str_repeat("line of text x\n", 5000);
$f = memory($text); stream_filter_append($f, 'types.upper', STREAM_FILTER_READ); check(stream_get_contents($f), strtoupper($text), 'read');
$f = memory(''); $filter = stream_filter_append($f, 'types.upper', STREAM_FILTER_WRITE); check(fwrite($f, 'abc'), 3, 'the length of a write');
stream_filter_remove($filter); fwrite($f, 'def'); rewind($f); check(stream_get_contents($f), 'ABCdef', 'write');
$f = memory('axbxxc'); stream_filter_append($f, 'types.drop.any', STREAM_FILTER_READ, 'on'); stream_filter_append($f, 'types.upper', STREAM_FILTER_READ); check(stream_get_contents($f), 'ABC', 'two filters');
$f = memory('xxxx'); stream_filter_append($f, 'types.drop.any', STREAM_FILTER_READ, 'on'); check(stream_get_contents($f), '', 'a part without a result');
check(file_get_contents('php://filter/read=types.upper/resource=data:,hello'), 'HELLO', 'php://filter');
check(@stream_filter_append(memory(''), 'types.drop.any', STREAM_FILTER_READ, false), false, 'onCreate gives false');
$f = memory('a!'); check(str_starts_with(error(function () use ($f) { stream_filter_append($f, 'types.drop.any', STREAM_FILTER_READ, 'on'); stream_get_contents($f); }), 'Error: Types\DropFilter::filter(): Blood trap: assertion_failed'), true, 'a trap');
unset($f, $filter);

$before = 0;
for ($i = 0; $i < 3000; $i++) {
    $f = memory("some text $i"); stream_filter_append($f, 'types.upper'); stream_get_contents($f); fclose($f);
    if ($i === 500) $before = memory_get_usage();
}
check(memory_get_usage() - $before < 5000, true, 'the memory');
check(run('stream_filter_register("types.upper", "php_user_filter"); var_dump(stream_filter_register("other", "Types\UpperFilter"), file_get_contents("php://filter/read=other/resource=data:,a"));'), "bool(true)\nstring(1) \"A\"\n", 'PHP code uses the class');
echo "ok\n";
