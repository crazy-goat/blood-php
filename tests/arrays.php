<?php
require __DIR__ . '/rss.php';
// Compares the array functions of blood_types with plain PHP.
function same(mixed $got, mixed $want, string $what): void {
    static $n = 0;
    if ($what === 'count') { echo "$n comparisons OK\n"; return; }
    if (serialize($got) !== serialize($want)) { echo "FAIL $what\n"; var_dump($got, $want); exit(1); }
    $n++;
}
function rebuild(array $a): array { $r = []; foreach ($a as $k => $v) $r[$k] = is_array($v) ? rebuild($v) : $v; return $r; }
function error(callable $f): string { try { $f(); return 'no error'; } catch (Throwable $e) { return get_class($e) . ': ' . preg_replace('/ at \S+\.blood:\d+/', ' at FILE:LINE', $e->getMessage()); } }

$x = 5; $inner = ['i' => 1]; $refs = [&$x, 'k' => &$inner, 3 => [&$x]];
$holes = range(0, 9); unset($holes[0], $holes[4], $holes[9]);
$hash = ['a' => 1, 'b' => 2, 7 => 3]; unset($hash['a']);
foreach ([[], [1, 2, 3], [null, true, false, 1.5, -0.0, NAN, INF, "a\0b", '', []], [PHP_INT_MIN => 1, -1 => 2, PHP_INT_MAX => 3], ['' => 1, "\0" => 2, 'ż' => 3, '08' => 4, '-0' => 5],
    [5 => 'a', 2 => 'b', 'k' => [1 => ['deep' => [[]]]]], $refs, $holes, $hash, range(1, 100000), array_fill_keys(range('a', 'z'), str_repeat('x', 1000)), $GLOBALS['argv']] as $i => $a) {
    $r = types_array($a);
    same($r, rebuild($a), "case $i");
    // The result must be a normal array: change it and compare again.
    if (!isset($a[PHP_INT_MAX])) { $w = $a === $refs ? rebuild($a) : $a; $r[] = 'n'; $w[] = 'n'; $r['q'] = 1; $w['q'] = 1; unset($r[1], $w[1]); same($r, $w, "changed case $i"); }
}
$r = types_array($refs); $r[0] = 99; $r['k']['i'] = 99; same([$x, $inner], [5, ['i' => 1]], 'references stay unchanged');

mt_srand(7);
$random = function (int $depth) use (&$random) {
    $a = [];
    for ($n = mt_rand(0, 8); $n > 0; $n--) {
        $v = match (mt_rand(0, $depth > 0 ? 7 : 5)) { 0 => null, 1 => mt_rand() % 2 === 0, 2 => mt_rand() - 1000000000, 3 => mt_rand() / 7, 4 => str_repeat('ż', mt_rand(0, 20)), 5 => "\0", default => $random($depth - 1) };
        match (mt_rand(0, 3)) { 0, 1 => $a[] = $v, 2 => $a[mt_rand(-5, 50)] = $v, 3 => $a[substr(md5((string) mt_rand()), 0, mt_rand(0, 6))] = $v };
    }
    if ($a && mt_rand(0, 3) === 0) unset($a[array_rand($a)]);
    return $a;
};
for ($i = 0; $i < 20000; $i++) { $a = $random(4); same(types_array($a), rebuild($a), "random $i"); }

same(types_maybe_array(), null, 'default null'); same(types_maybe_array(null), null, 'null'); same(types_maybe_array([1]), [1], 'maybe');
same(types_array_or_empty(), [], 'default []'); same(types_array_or_empty([2]), [2], 'given');
same(types_summary([1, 2, 'k' => 4]), ['count' => 3, 'sum' => 7, 'even' => [2, 4]], 'summary');
same(types_find(['a' => 'x', 'b' => 5], 'a'), 'x', 'find'); same(types_find(['a' => 'x', 'b' => 5], 'b'), null, 'find int'); same(types_find([], 'a'), null, 'find none');
$w = [-5 => 'negative']; $w[] = true; $w[10] = null; $w[] = 0.5; $w['12'] = 1; $w[''] = 2; $w['x'] = 4;
same(types_keys(), $w, 'keys');
// Keys and the next free key.
foreach (['0', '12', '-7', '-0', '', '-', '007', '1x', ' 1', '+1', '1.0', '9223372036854775806', '9223372036854775808', '-9223372036854775808', '-9223372036854775809', '99999999999999999999'] as $k) {
    same(types_find([$k => 'x', 'other' => 'y'], $k), 'x', "find key '$k'");
    foreach ([['a' => 1], [3 => 1], [-3 => 1]] as $w) { $got = fn() => types_push($w, $k); $want = function () use ($w, $k) { $w[$k] = null; $w[] = 1; $w[] = 2; return $w; };
        if ($k === '9223372036854775806') { same(substr(error($got), 0, 6), 'Error:', 'no key is left'); same(substr(error($want), 0, 6), 'Error:', 'no key is left in PHP'); continue; }
        same($got(), $want(), "push after '$k'"); }
}
$w = [1, 2, 3]; unset($w[2]); $got = types_push($w, 'k'); $w['k'] = null; $w[] = 1; $w[] = 2; same($got, $w, 'push after unset');
foreach ([[1, 2, 3], [5 => 'a', 9 => 'b'], ['k' => 1, 4 => 2], [PHP_INT_MAX - 1 => 1]] as $w) { array_pop($w); $r = types_array($w); $r[] = 'n'; $w[] = 'n'; same($r, $w, 'next key after a call'); }
$w = [PHP_INT_MAX => 1]; unset($w[PHP_INT_MAX]); $r = types_array($w); $r[] = 'n'; $w[] = 'n'; same($r, $w, 'the largest key is free again');
$deep = []; for ($i = 1; $i < 256; $i++) $deep = [$deep]; same(types_array($deep), $deep, 'depth 256');
same('', '', 'count');

$loop = [1]; $loop['self'] = &$loop;
foreach ([fn() => types_array(5), fn() => types_array(null), fn() => types_array('a'), fn() => types_array(new ArrayObject), fn() => types_maybe_array(1), fn() => types_array(), fn() => types_array([new stdClass]),
    fn() => types_array([[STDIN]]), fn() => types_array([$deep]), fn() => types_array($loop), fn() => types_summary([1, 'x']), fn() => types_summary([PHP_INT_MAX, 1])] as $f) echo error($f), "\n";
echo new ReflectionFunction('types_array_or_empty'), new ReflectionFunction('types_maybe_array');
$run = function () use ($deep) { for ($i = 0; $i < 20000; $i++) { types_array(["k$i" => ["a$i", [$i]], 5 => "v$i"]); types_keys(); error(fn() => types_array(["s$i", new stdClass])); } };
$run(); gc_collect_cycles(); $rss = rss(); $m = memory_get_usage(); $run(); gc_collect_cycles();
$m = memory_get_usage() - $m; $rss = rss() - $rss;
if ($m > 0 || $rss > 1024) { echo "FAIL memory growth: $m bytes, RSS $rss KB\n"; exit(1); }
$big = range(1, 100000); $t = hrtime(true); for ($i = 0; $i < 20; $i++) types_array($big); fprintf(STDERR, "100000 ints, in and out: %.2f ms", (hrtime(true) - $t) / 2e7);
$t = hrtime(true); for ($i = 0; $i < 20; $i++) rebuild($big); fprintf(STDERR, "; the same loop in PHP: %.2f ms\n", (hrtime(true) - $t) / 2e7);
