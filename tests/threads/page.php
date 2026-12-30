<?php
// One request of tests/threads/run.php. With `test`, it runs a file of tests/. With `threads`, it waits until this
// number of requests run at the same time, and then all of them use the extensions.
if (isset($_GET['test'])) {
    foreach (['STDIN', 'STDOUT', 'STDERR'] as $name) if (!defined($name)) define($name, fopen('php://memory', 'r+'));
    $argv = [$_GET['test']];
    require dirname(__DIR__) . '/' . basename($_GET['test']) . '.php';
    return;
}
require dirname(__DIR__) . '/fpm/work.php';
use Types\{Amount, Document, Labeled, Level};

/** Waits until all requests of the group are here. Then each request has a thread of its own. */
function meet(string $folder, int $threads): void {
    touch("$folder/" . bin2hex(random_bytes(8)));
    for ($end = microtime(true) + 20; count(scandir($folder)) - 2 < $threads; usleep(500)) need(microtime(true) < $end, "only " . count(scandir($folder)) - 2 . " threads");
}

/** Values that belong to this thread. A different thread must not change them. */
function rounds(int $id, int $rounds): void {
    need(Types\count_calls() === 1 && Types\state('t') === 'nothing', 'values of a request');
    $document = new Document("d$id"); $file = Types\text_open("r$id"); $list = []; $number = Types\shared_number();
    Types\set_state('t', ["thread $id", $document]);
    ini_set('blood_types.int', (string) $id);
    for ($n = 1; $n <= $rounds; $n++) {
        work(); // It uses the shared value one time.
        need(Types\shared_number() === $number + 2 * $n, 'shared value');
        need(Types\state('t') === ["thread $id", $document] && Types\count_calls() === $n + 1, 'state');
        need(Types\settings()[0] === $id, 'setting');
        need($document->push("$n") === $n + 1 && str_ends_with($document->text(), " $n"), 'native value');
        need(str_starts_with(Types\text_read($file), "r$id"), 'resource');
        need(Labeled::DEFAULT_LEVEL === Level::Low && (new Amount($id) + $n)->n === $id + $n, 'class constant and operator');
        $item = &Types\pick($list, 'k'); $item = "$id $n"; need($list === ['k' => "$id $n"], 'reference'); unset($item);
        need(file_get_contents('php://filter/read=types.upper/resource=data:,a' . $id) === "A$id", 'filter');
        need(array_sum(Types\map(fn($x) => $x * $id, [1, 2])) === 3 * $id, 'callback');
        try { types_summary([PHP_INT_MAX, 1]); need(false, 'no trap'); } catch (Error $e) { need(str_starts_with($e->getMessage(), 'types_summary(): Blood trap: integer_overflow'), 'trap'); }
        $s = new Example\SearchIndex(); $s->add("a$id", "goat $n farm"); $s->add('b', 'cow');
        need(array_column($s->search('goat'), 'id') === ["a$id"], 'search');
    }
}

function answer(): void {
    if (isset($_GET['threads'])) { meet($_GET['folder'], (int) $_GET['threads']); rounds((int) $_GET['id'], (int) $_GET['rounds']); }
    else work();
    echo 'OK';
}
// A worker of FrankenPHP uses one PHP request for all its web requests. So the values of a request stay.
if (isset($_SERVER['FRANKENPHP_WORKER'])) { while (frankenphp_handle_request(function () { work(); echo 'OK'; })); }
else answer();
