<?php
// The Blood values of resources. Each value has 100 KB that are not zero, so a leak is visible in the memory of the process.
require_once __DIR__ . '/child.php';
require __DIR__ . '/rss.php';
use function Types\{ends, ended, text_open, text_counted, text_read, text_close, text_call, text_trap, text_wrong, text_unknown, text_keep, text_any};
function check(mixed $got, mixed $want, string $what): void { if ($got !== $want) { echo "FAIL $what\ngot:  "; var_dump($got); echo 'want: '; var_dump($want); exit(1); } }
function error(Closure $run): string { try { $run(); } catch (Throwable $e) { return get_class($e) . ': ' . $e->getMessage(); } return 'no error'; }
/** The output of a new PHP process that runs `$code`. */
function run(string $code): string { return (string) shell_exec(escapeshellarg(PHP_BINARY) . ' -n -d display_errors=1 -d html_errors=0 -d extension=' . escapeshellarg(getenv('TYPES_EXTENSION')) . script($code) . ' 2>&1'); }

$ends = ends();
$a = text_counted('a', $ends); $b = $a; unset($a);
check([ended($ends), text_read($b)], [0, 'a'], 'a second variable');
unset($b); check(ended($ends), 1, 'the last use');
$a = text_counted('a', $ends); text_close($a); check(ended($ends), 2, 'close');
unset($a); check(ended($ends), 2, 'one time');
text_counted('a', $ends); check(ended($ends), 3, 'a result that nobody uses');
$list = [text_counted('a', $ends), (object) ['x' => text_counted('b', $ends)]]; $list = null; check(ended($ends), 5, 'in an array and in an object');

$a = text_counted('a', $ends);
check(text_call($a, fn() => 1), null, 'call'); check(text_read($a), 'a+', 'the change stays');
$busy = 'Error: A different call uses the value of the resource';
check(error(fn() => text_call($a, fn() => text_read($a))), $busy, 'use in use');
check(error(fn() => text_call($a, fn() => text_close($a))), $busy, 'close in use');
check([text_read($a), ended($ends)], ['a+++', 5], 'the value is still there');
check(error(fn() => text_call($a, fn() => throw new LogicException('stop'))), 'LogicException: stop', 'exception in use');
check(text_read($a), 'a++++', 'after an exception');
text_call($a, function () use (&$a) { $a = null; }); check(ended($ends), 6, 'PHP removes the variable in use');

$a = text_counted('a', $ends);
check(str_starts_with($got = error(fn() => text_trap($a)), 'Error: Types\text_trap(): Blood trap: division_by_zero'), true, $got);
check([error(fn() => text_read($a)), error(fn() => text_close($a))], [$busy, $busy], 'after a trap');
unset($a); check(ended($ends), 6, 'the trap lost the value');
$a = text_open('x');
check(error(fn() => text_wrong($a)), 'Error: The value of the types text resource has a different type', 'different type');
check(text_read($a), 'x', 'after a different type');
check(error(fn() => text_unknown($a, false)), 'Error: The extension has no resource type nothing', 'unknown type');
check(str_starts_with(error(fn() => text_unknown($a, true)), 'Error: Types\text_unknown(): Blood trap: assert'), true, 'new resource of an unknown type');
check([text_any($a), text_any('a'), text_any(false), error(fn() => text_any([]))], ['resource', 'string', 'false', 'TypeError: Types\text_any(): Argument #1 ($v) must be of type resource|string|false, array given'], 'union');

$warnings = []; set_error_handler(function (int $n, string $text) use (&$warnings) { $warnings[] = $text; return true; });
$a = text_open('!abc'); text_close($a); restore_error_handler();
check([count($warnings), str_starts_with($warnings[0] ?? '', 'The value of a resource did not end: Blood trap: assert')], [1, true], 'trap at the end');

// The end of the request.
$warning = 'Warning: The value of a resource did not end: Blood trap: assert';
foreach (['$a = Types\text_open("!abc");' => 1, 'Types\text_keep(Types\text_open("!abc"));' => 1, '$a = Types\text_open("!abc"); exit(3);' => 1, '$a = Types\text_open("!abc"); nothing();' => 1,
    '$a = [Types\text_open("!abc"), Types\text_open("!abc")]; $a[] = &$a;' => 2, // `text_call` adds one byte. A fatal error that does not come back to `with_resource` loses the value.
    'Types\text_call(Types\text_open("!ab"), fn() => exit);' => 1, 'Types\text_call(Types\text_open("!ab"), fn() => nothing());' => 1,
    'Types\text_call(Types\text_open("!ab"), fn() => eval("class stdClass {}"));' => 0, 'ini_set("memory_limit", "4M"); $a = Types\text_open("!abc"); str_repeat("a", 9000000);' => 1] as $code => $count) {
    check(substr_count($out = run($code . ' echo "";'), $warning), $count, "$code: $out");
}

for ($i = 0; $i < 300; $i++) { $a = text_counted('a', 0); if ($i % 2) text_close($a); }
$before = rss();
for ($i = 0; $i < 3000; $i++) { $a = text_counted('a', 0); if ($i % 2) text_close($a); if ($i % 3) error(fn() => text_call($a, fn() => throw new Exception)); }
check(rss() - $before < 30000, true, 'memory: ' . (rss() - $before) . ' KB');
echo "resource_values OK\n";
