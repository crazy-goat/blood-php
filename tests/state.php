<?php
// Values that stay for one request, and code at the start and the end of a request and of the process.
require_once __DIR__ . '/child.php';
use function Types\{state, direct_state, set_state, set_direct_state, unset_state, count_calls};
function check(mixed $got, mixed $want, string $what): void { if ($got !== $want) { echo "FAIL $what\ngot:  "; var_dump($got); echo 'want: '; var_dump($want); exit(1); } }

check([state('a'), direct_state('a')], ['nothing', null], 'no value');
$o = new ArrayObject([1]); $f = fn() => 5; $big = str_repeat('x', 100000);
foreach (['int' => 7, 'float' => 1.5, 'true' => true, 'null' => null, 'text' => "a\0b", 'array' => ['k' => [1, $o]], 'object' => $o, 'closure' => $f, 'big' => $big, '7' => 'number', '' => 'empty name', "n\0l" => 'nul'] as $name => $value) {
    foreach (['Types\set_state', 'Types\set_direct_state'] as $set) {
        $set((string) $name, $value);
        check([state((string) $name), direct_state((string) $name)], [$value, $value], "$set $name");
    }
}
check([state('07'), state('n')], ['nothing', 'nothing'], 'similar names');
unset_state('int'); unset_state('int'); check(state('int'), 'nothing', 'unset');
check([count_calls(), count_calls(), count_calls()], [1, 2, 3], 'count');

// A copy in PHP does not change the value.
$a = direct_state('array'); $a[] = 'more'; check(count(state('array')), 1, 'copy');

// The value keeps the object, and a new value releases it.
class Note { public function __construct(public string $name, public ?Closure $end = null) {} public function __destruct() { $GLOBALS['log'][] = $this->name; if ($this->end) ($this->end)(); } }
$log = [];
set_state('note', new Note('one')); check($log, [], 'the object lives');
set_state('note', new Note('two')); check($log, ['one'], 'a new value releases the old one');
unset_state('note'); check($log, ['one', 'two'], 'unset releases');
// The destructor changes the values during the change.
set_state('note', new Note('three', function () { for ($i = 0; $i < 100; $i++) set_state("more $i", $i); set_state('note', 'inner'); }));
set_state('note', 'outer'); check([state('note'), state('more 99'), $log], ['inner', 99, ['one', 'two', 'three']], 'change in a destructor');
$before = 0;
for ($i = 0; $i < 30000; $i++) { set_state('big', [$i, $big . $i, new stdClass]); direct_state('big'); if ($i === 10000) $before = memory_get_usage(); }
check(memory_get_usage() - $before < 100000, true, 'memory');

// A function outside of the extension that calls the extension.
check(array_map('Types\state', ['7', 'true']), ['number', true], 'as a callback');
$g = (function () { set_state('gen', 1); yield state('gen'); yield count_calls(); })(); check([...$g], [1, 4], 'generator');

// Each part runs in its own process, because the start and the end are not visible here.
$run = function (string $hooks, string $code, string $more = ''): string {
    $command = escapeshellarg(PHP_BINARY) . " -n $more -d display_errors=stderr -d html_errors=0 -d log_errors=0 -d " . escapeshellarg('extension=' . getenv('EXTENSION')) . ' -d ' . escapeshellarg("blood_types.hooks=$hooks") . script($code) . ' 2>&1';
    exec($command, $lines, $status);
    return implode("\n", array_filter($lines, fn($l) => $l !== '')) . "\nstatus $status";
};
// The other tests start processes in the same way.
$jit = 'function_exists("opcache_get_status") && ($s = opcache_get_status()) && ($s["jit"]["on"] ?? false) && count($s["scripts"]) > 0';
check($run('', "echo json_encode($jit);"), json_encode(eval("return $jit;")) . "\nstatus 0", 'the JIT compiler in a new process');
check($run('', 'echo Types\state("started");'), "nothing\nstatus 0", 'no hooks');
check($run('error_log', 'echo json_encode([Types\state("started"), Types\state("requests")]), "\n";'), "request start 1\n[true,1]\nrequest end 2\nstatus 0", 'hooks that call PHP');
check($run('printf', 'echo "page\n";'), "request start 1page\nrequest end 2\nstatus 0", 'text from the hooks');
foreach (['exit(3);' => 3, 'throw new Exception("lost");' => 255, 'ini_set("memory_limit", "3M"); str_repeat("x", 9 << 20);' => 255, 'eval("class A {} class A {}");' => 255, 'set_error_handler(fn() => exit(4)); echo $none;' => 4] as $code => $status) {
    $out = $run('error_log', "Types\\set_state('kept', new ArrayObject([1])); $code");
    check([str_starts_with($out, 'request start 1'), str_ends_with($out, "request end 2\nstatus $status")], [true, true], "$code gives $out");
}

// `exit` in on_request_start does not stop the page (docs/state.md). Before PHP 8.4, `exit` is not a function, so the hook fails with a message.
$out = $run('exit', 'echo "page\n";');
$end = PHP_VERSION_ID >= 80400 ? "request end 2\nstatus 0" : "\nstatus 0";
check(str_contains($out, "page\n") && str_ends_with($out, $end), true, "exit in a hook: $out");
// The safe way: `exit` in auto_prepend_file stops the request before the page.
$guard = tempnam(getenv('OUT') . '/test', 'guard');
$page = tempnam(getenv('OUT') . '/test', 'page');
file_put_contents($guard, '<?php if (Types\state("requests") === 1) { echo "refused"; exit(3); }');
file_put_contents($page, '<?php echo "page";');
exec(escapeshellarg(PHP_BINARY) . ' -n -d ' . escapeshellarg('extension=' . getenv('EXTENSION')) . ' -d blood_types.hooks=error_log -d log_errors=0 -d ' . escapeshellarg("auto_prepend_file=$guard") . ' ' . escapeshellarg($page) . ' 2>/dev/null', $lines, $status);
check([implode("\n", $lines), $status], ['refused', 3], 'exit in auto_prepend_file');
unlink($guard); unlink($page);

// A trap and an exception show a message, and the process continues.
$out = $run('trap', 'echo "page\n";');
foreach (['on_start failed: Blood trap: assertion_failed in types:types.process_hook', 'on_request_start failed: Blood trap: assertion_failed in types:types.request_hook', "\npage\n", 'on_request_end failed: Blood trap', 'on_end failed: Blood trap', "\nstatus 0"] as $part) check(str_contains("\n$out", $part), true, "trap: $part in $out");
$out = $run('intdiv', 'echo "page\n";');
check(substr_count($out, 'Warning: Uncaught ArgumentCountError: intdiv() expects exactly 2 arguments, 1 given') === 2 && str_contains($out, "\npage\n") && str_ends_with($out, 'status 0'), true, "exception: $out");
$out = $run('no_such_function', 'echo "page\n";');
check(str_contains($out, 'page') && str_ends_with($out, 'status 0'), true, "unknown function: $out");
echo "state OK\n";
