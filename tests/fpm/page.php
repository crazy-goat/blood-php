<?php
// One request of test_fpm/run.py. "work" checks the results; the other actions stop a call in different ways.
function need(bool $ok, string $what): void { if (!$ok) { echo "FAIL $what"; exit; } }
function work(): void {
    $i = mt_rand();
    need(blood_levenshtein("zażółć$i", "zazolc$i") === 4, 'levenshtein');
    need(blood_reverse("a$i") === strrev("a$i"), 'reverse');
    need(blood_count_byte(str_repeat('ab', 500), 97) === 500, 'count');
    $a = ["k$i" => [$i, 1.5, null, ["x$i" => true]], 7 => "v$i", 'long' => str_repeat("$i", 100)];
    need(types_array($a) === $a, 'array');
    need(types_optional("s$i", m: $i) === 'string ' . strlen("s$i") . " s$i;int -5;float 4611686018427387904;bool true;null;string 9 it's \\ ok;int $i;", 'optional');
    $o = new Blood\Counter($i, "l$i"); $o->add(2); $p = clone $o; $p->add();
    need((string) $o === "l$i: " . ($i + 2) && $p->history() === [$i, $i + 2] && unserialize(serialize($p)) == $p, 'class');
    need((new BloodBag)->items === [] && (new Blood\Counter)->label === 'none', 'class defaults');
    try { types_int("x$i"); need(false, 'no TypeError'); } catch (TypeError) {}
    // The file of the last request is gone. One request can call this function more than one time.
    static $first = true; need(!$first || !file_exists('types-mem://page'), 'stream of a different request'); $first = false;
    need(file_put_contents('types-mem://page', "$i") === strlen("$i") && file_get_contents('types-mem://page') === "$i", 'stream');
    need(Types\shared_number() > 7, 'shared value');
    $o = new stdClass; need(types_array([$o]) === [$o] && Types\create('ArrayObject', [$i])[0] === $i, 'objects');
    try { Types\object2($o); need(false, 'no TypeError'); } catch (TypeError) {}
}
class Text { function __construct(public Closure $f) {} function __toString(): string { return ($this->f)(); } }
$n = (int) ($_GET['n'] ?? 1);
switch ($_GET['action']) {
    // The real state of opcache. run.py stops if it is not the requested one.
    case 'opcache': echo (int) (function_exists('opcache_get_status') && (opcache_get_status(false)['opcache_enabled'] ?? false)); exit;
    // The settings of the pool, and a change that must end with the request.
    case 'settings':
        need(Types\settings()[0] === 4096 && Types\settings()[7] === 'pool' && Types\settings()[8] === 9, 'settings of the pool: ' . json_encode(Types\settings()));
        need(ini_set('blood_types.int', '1') === false && ini_set('blood_types.positive', '-1') === false && ini_set('blood_types.positive', '8') === '9' && Types\settings()[8] === 8, 'ini_set');
        // A shared value stays from the work of an earlier request.
        need(Types\shared_number() > 8, 'shared value of an earlier request');
        // The values of the last request are gone.
        need(Types\count_calls() === 1 && Types\state('old') === 'nothing', 'values of a request'); Types\set_state('old', [str_repeat('x', 100000), new ArrayObject]);
        ob_start(); phpinfo(INFO_MODULES);
        $info = str_replace('&nbsp;', ' ', ob_get_clean()); // PHP 8.2 writes the spaces of a setting like this.
        need(str_contains($info, '<tr><td class="e">Library </td><td class="v">Blood &amp; PHP 100% </td></tr>') && str_contains($info, '<td class="v">a &lt;b&gt; text</td>'), 'phpinfo');
        break;
    case 'trap':
        for ($i = 0; $i < $n; $i++) try { types_summary([PHP_INT_MAX, 1]); need(false, 'no trap'); } catch (Error $e) { need(preg_match('/^types_summary\(\): Blood trap: integer_overflow in .* at \S+\.blood:\d+$/', $e->getMessage()) === 1, 'trap'); }
        break;
    case 'memory_string':
        $s = str_repeat('x', 8 << 20); ini_set('memory_limit', (string) (memory_get_usage(true) + (4 << 20)));
        types_string($s); need(false, 'no memory error');
    case 'memory_array':
        $a = []; for ($i = 0; $i < 200000; $i++) $a[] = ["s$i"]; ini_set('memory_limit', (string) (memory_get_usage(true) + (4 << 20)));
        types_array($a); need(false, 'no memory error');
    case 'memory_object':
        $o = new BloodBag; $o->items = array_fill(0, 200000, 'x'); $o->limit = null; ini_set('memory_limit', (string) (memory_get_usage(true) + (4 << 20)));
        $o->put('y'); need(false, 'no memory error');
    // Far above the hard limit of PHP, which stops the process.
    case 'memory_result': ini_set('memory_limit', (string) (memory_get_usage(true) + (4 << 20))); Types\large('string', 50 << 20); need(false, 'no memory error');
    case 'reenter':
        set_error_handler(function () { work(); return true; });
        need(blood_reverse(null) === '', 'null'); need(blood_reverse(new Text(function () { work(); return 'ab'; })) === 'ba', 'object');
        try { types_optional(new Text(fn() => throw new Exception('stop'))); need(false, 'no exception'); } catch (Exception $e) { need($e->getMessage() === 'stop', 'exception'); }
        try { blood_reverse(new Text(function () { try { types_summary([PHP_INT_MAX, 1]); } catch (Error) {} return 'ab'; })); } catch (Error $e) { need(false, 'inner trap reached the outer call'); }
        restore_error_handler();
        break;
    case 'callback_exit': Types\map(function () { echo 'exited'; exit; }, range(1, 1000)); need(false, 'no exit');
    // PHP does not come back to Blood, so the memory of the call stays. The list is short because of this.
    case 'callback_fatal': Types\map(function () { eval('class Same {} class Same {}'); }, range(1, 10)); need(false, 'no fatal error');
    // The list stays in PHP memory, so a long list does not make the process larger.
    case 'direct_fatal': Types\direct_map(function () { eval('class Same {} class Same {}'); }, range(1, 100000)); need(false, 'no fatal error');
    case 'exit': blood_reverse(new Text(function () { echo 'exited'; exit; })); need(false, 'no exit');
    case 'fatal': blood_reverse(new Text(function () { ini_set('memory_limit', '3M'); return str_repeat('x', 50 << 20); })); need(false, 'no fatal error');
    // Each call is short, because PHP stops the process if one call continues for 2 s after the limit (hard_timeout).
    case 'timeout': set_time_limit(1); $s = str_repeat('a', 10000); for (;;) blood_levenshtein($s, $s . 'b');
}
work();
echo 'OK ', getmypid();
