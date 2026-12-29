<?php
// Blood values that stay for the life of the process. The web server of PHP does all requests in one process.
if (PHP_SAPI === 'cli-server') {
    function shared_start(): string {
        if (isset($_GET['fail'])) { if ($_GET['fail'] === 'throw') throw new Exception('no start'); return 'trap'; }
        return 'new';
    }
    try {
        echo match ($_GET['do']) {
            'add' => Types\shared_add($_GET['item'] ?? 'x'),
            'number' => Types\shared_number(),
            'trap' => Types\shared_trap(),
            'fatal' => Types\shared_nested(fn() => eval('class Same {} class Same {}')),
            'exit' => Types\shared_nested(function () { exit('exited'); }),
        };
    } catch (Throwable $e) {
        echo get_class($e), ': ', $e->getMessage();
    }
    return;
}
require_once __DIR__ . '/child.php';
use function Types\{shared_add, shared_number, shared_trap, shared_nested, shared_wrong};
function check(mixed $got, mixed $want, string $what): void { if ($got !== $want) { echo "FAIL $what\ngot:  "; var_dump($got); echo 'want: '; var_dump($want); exit(1); } }
function error(Closure $f): string { try { $f(); } catch (Throwable $e) { return $e->getMessage(); } return 'no error'; }

check([shared_add('a'), shared_add('b')], ['new a', 'new a b'], 'two uses in one request');
check([shared_number(), shared_number()], [8, 9], 'a second value');

check(str_starts_with(error(fn() => shared_trap()), 'Types\shared_trap(): Blood trap: assertion_failed'), true, 'trap');
check([shared_add('c'), shared_number()], ['new c', 10], 'a new value after a trap; other values stay');

// `make` of a value uses a different value, and traps there. Both are free again, and "number" is not lost.
$number = shared_number();
for ($i = 0; $i < 3; $i++) check(str_starts_with(error(fn() => Types\shared_outer()), 'The shared value outer: Blood trap: assertion_failed'), true, 'trap in make');
check([Types\shared_inner(), shared_number()], [1, $number + 1], 'after a trap in make');

$inner = '';
check(shared_nested(function () use (&$inner) { $inner = error(fn() => shared_add('d')); shared_number(); }), 'new c', 'nested use');
check($inner, 'A different call uses the shared value', 'nested use of the same value');
check(shared_add('e'), 'new c e', 'after a nested use');
// A trap in a nested call of a different value does not lose the value that is in use.
check(shared_nested(fn() => error(fn() => Types\shared_wrong(2))), 'new c e', 'nested error');
check(error(fn() => shared_nested(fn() => throw new Exception('from f'))), 'from f', 'exception in a use');
check(shared_add('f'), 'new c e f', 'the value stays after an exception');

check(error(fn() => shared_wrong(0)), 'The shared value table has a different type', 'a type with the same layout');
check(error(fn() => shared_wrong(1)), 'The shared value number has a different type', 'a different type');
check(error(fn() => shared_wrong(2)), 'The extension has no shared value none', 'unknown name');
check([shared_add('g'), shared_number()], ['new c e f g', 14], 'the values stay after type errors');

// Requests in one process.
$socket = stream_socket_server('tcp://127.0.0.1:0');
$address = stream_socket_get_name($socket, false);
fclose($socket);
$server = proc_open([PHP_BINARY, '-n', ...preg_split('/\s+/', getenv('PHP_FLAGS') ?: '', -1, PREG_SPLIT_NO_EMPTY), '-d', 'extension=' . getenv('EXTENSION'), '-d', 'display_errors=1', '-d', 'html_errors=0', '-S', $address, __FILE__],
    [1 => ['file', '/dev/null', 'w'], 2 => ['file', '/dev/null', 'w']], $pipes);
for ($i = 0; $i < 500 && !($up = @fsockopen('tcp://' . $address)); $i++) usleep(20000);
check((bool) $up, true, 'the server starts');
fclose($up);
$get = fn(string $query): string => (string) file_get_contents("http://$address/?$query");
check($get('do=add&fail=throw'), 'Exception: no start', 'an exception in make');
check(str_starts_with($get('do=add&fail=trap'), 'Error: The shared value table: Blood trap: assertion_failed'), true, 'a trap in make');
check([$get('do=add&item=a'), $get('do=add&item=b'), $get('do=number'), $get('do=number')], ['new a', 'new a b', '8', '9'], 'two requests use one value');
check(str_starts_with($get('do=trap'), 'Error: Types\shared_trap(): Blood trap'), true, 'trap in a request');
check([$get('do=add&item=c'), $get('do=add&item=d')], ['new c', 'new c d'], 'made again after a trap');
check($get('do=exit'), 'exited', 'exit in a use');
check($get('do=add&item=e'), 'new c d e', 'the value stays after exit');
check(str_contains($get('do=fatal'), 'Fatal error'), true, 'fatal error in a use');
check([$get('do=add&item=f'), $get('do=number')], ['new f', '10'], 'made again after a fatal error');
proc_terminate($server);
proc_close($server);
echo "shared OK\n";
