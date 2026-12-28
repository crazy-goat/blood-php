<?php
// Direct functions: strings and arrays that stay in PHP memory.
namespace Test;
use Error, Exception, Throwable, Types;

function fail(string $what, mixed $got, mixed $want): never { echo "FAIL $what\n"; var_dump($got, $want); exit(1); }
function same(string $what, mixed $got, mixed $want): void { if ($got !== $want) fail($what, $got, $want); }
function attempt(callable $call): mixed {
    try { return $call(); } catch (Throwable $e) { return get_class($e) . ': ' . preg_replace('/ in (types|php):.*/', '', $e->getMessage()); }
}
function text(string $s): string { return $s . mt_rand(); } // Not an interned string.

// The same value comes back, also an object, a closure and a resource.
$x = 5; $holes = range(0, 9); unset($holes[0], $holes[4], $holes[9]); $hash = ['a' => 1, 'b' => 2, 7 => 3]; unset($hash['a']);
$arrays = [[], [1, 2, 3], [PHP_INT_MIN => 1, -1 => 2, PHP_INT_MAX => 3], ['' => 1, "\0" => 2, 'ż' => 3, '08' => 4, '-0' => 5], $holes, $hash,
    [&$x, 'k' => [&$x]], [new \stdClass, fn() => 1, STDIN, null, true, false, 1.5], range(1, 10000), [text('a'), [text('b')]]];
foreach ([...$arrays, null, true, false, 3, 1.5, '', 'a', "a\0b", text('c'), new \stdClass, fn() => 1, STDIN] as $i => $v) same("value $i", Types\direct($v), $v);
foreach ($arrays as $i => $a) {
    $want = []; foreach ($a as $k => $v) $want[$k] = $v;
    $got = Types\direct_rebuild($a);
    same("elements $i", $got, $want);
    if (!isset($a[PHP_INT_MAX])) { $got[] = 'n'; $want[] = 'n'; same("next key $i", $got, $want); }
    foreach ([0, 1, 7, -1, 'k', 'b', '', '08', '7', "\0", 'none', PHP_INT_MAX] as $k)
        same("find $i " . json_encode($k), Types\direct_find($a, $k), array_key_exists($k, $a) ? $a[$k] : 'none');
}
same('info', Types\direct_info('abc', [1, 2], 5, null, new \stdClass, ''), 'string 3;array 2;scalar;scalar;other;string 0;');
same('defaults', [Types\direct_defaults(), Types\direct_defaults('x', [1], 'yz')], ['string 2;array 0;scalar;', 'string 1;array 1;string 2;']);
same('no conversion of the variable', [Types\direct_defaults($x), $x], ['string 1;array 0;scalar;', 5]);
set_error_handler(function ($level, $message) use (&$warning) { $warning = $message; return true; });
same('null for a string', [Types\direct_part(null, 0, 0), $warning], ['', 'Types\direct_part(): Passing null to parameter #1 ($s) of type string is deprecated']);
same('null for variadic strings', [Types\direct_bytes('ab', null, 'c'), Types\direct_bytes(null, x: null, y: 'abc'), Types\direct_bytes(12, 3.5)], [3, 3, 5]);
restore_error_handler();
same('wrong type', attempt(fn() => Types\direct_rebuild('a')), 'TypeError: Types\direct_rebuild(): Argument #1 ($a) must be of type array, string given');
same('named', Types\direct_named(1, b: [2], c: 'x'), ['b' => [2], 'c' => 'x']);

// Parts of a string and copies.
$s = "ab\0cd";
same('part', [Types\direct_part($s, 1, 4), Types\direct_part($s, 5, 5), Types\direct_part($s, 0, 5)], ["b\0c", '', $s]);
foreach ([[2, 1], [0, 6], [6, 6]] as [$from, $to]) same("part $from $to", attempt(fn() => Types\direct_part($s, $from, $to)), 'Error: Types\direct_part(): Blood trap: assertion_failed');
same('copy', [Types\direct_copy($s), Types\direct_copy([1, ['a' => $s]])], [$s, [1, ['a' => $s]]]);
$o = new \stdClass; same('copy of an object', [Types\direct_copy($o), Types\direct_copy([$o])], [$o, [$o]]);
$deep = []; for ($i = 1; $i < 300; $i++) $deep = [$deep];
same('copy of a deep array', attempt(fn() => Types\direct_copy($deep)), 'Error: The array must not contain more than 256 levels of arrays');

// A change does not reach the array of the caller.
$a = [1, 'k' => text('old')]; $before = $a; $alias = $a; $want = $a; $want['k'] = 'new'; $want[] = 7;
same('change', [Types\direct_change($a, 'new'), $a, $alias], [$want, $before, $before]);
same('change with itself', Types\direct_change($a, $a), [1, 'k' => $a, 7]);
same('constant array', [Types\direct_change([1, 2], 3), [1, 2]], [[1, 2, 'k' => 3, 7], [1, 2]]);
$copy = $a; Types\direct_change_ref($a, 'x'); same('by reference', [$a, $copy], [[0 => 1, 'k' => $copy['k'], 1 => 'x'], $copy]);
// `set` replaces the element. It does not write to a variable that the element refers to.
$r = &$a['k']; $old = $r; $changed = Types\direct_change($a, 'other'); same('reference in the array', [$r, $a['k'], $changed['k']], [$old, $old, 'other']);
unset($r);
same('no key is left', attempt(fn() => Types\direct_change([PHP_INT_MAX => 1], 1)), 'Error: Types\direct_change(): Blood trap: assertion_failed');
same('build', [Types\direct_build(0), Types\direct_build(1000)], [[], range(0, 999)]);
same('an array in itself', Types\direct_self(), [1, [1], [1, [1]]]);
foreach ([text('v'), [text('w')], new \stdClass] as $v) same('replaced element', Types\direct_old_element($v), [0, 1, 'first text', $v]);

// A value stays valid if a callback changes the variable, the element or the property.
$v = text('variable'); $want = $v . '';
same('variable', Types\direct_after(function () use (&$v) { $v = null; str_repeat('z', strlen('variable') + 9); }, $v), $want);
$v = [text('variable')]; $want = json_encode($v);
same('array variable', json_encode(Types\direct_after(function () use (&$v) { $v[0] = 'changed'; $v = 1; gc_collect_cycles(); }, $v)), $want);
$element = text('element'); $want = $element . ''; $a = [&$element];
same('element', Types\direct_element_after(function () use (&$element) { $element = null; }, $a), $want);
$a = [text('element')]; $want = $a[0] . '';
same('element of a changed array', Types\direct_element_after(function () use (&$a) { $a = null; }, $a), $want);
$o = new Types\Store; $o->data = text('property'); $want = $o->data . '';
same('property', [$o->after(function () use ($o) { $o->data = null; }), $o->data], [$want, null]);
$gone = false;
final class Loud { public $gone; function __construct(&$gone) { $this->gone = &$gone; } function __destruct() { $this->gone = true; } }
$v = new Loud($gone);
same('object', Types\direct_after(function () use (&$v, &$gone) { $v = null; same('not destroyed', $gone, false); }, $v) instanceof Loud, true);
same('destroyed after the call', $gone, true);

// Callbacks and calls by name.
$list = [text('a'), new \stdClass, [1], null]; $f = fn($x) => [$x];
same('map', Types\direct_map($f, $list), array_map($f, $list));
same('map with an exception', attempt(fn() => Types\direct_map(fn() => throw new Exception('stop'), $list)), 'Exception: stop');
same('call', [Types\direct_call('array_reverse', $list), Types\direct_call('strrev', 'ab')], [array_reverse($list), 'ba']);
same('object result', Types\direct_call('date_create', '2020-01-02')->format('Y'), '2020');
same('nested', Types\direct_map(fn($x) => Types\direct_map(fn($y) => Types\direct_change([$y], $x), [1, 2]), ['p']), [[[1, 'k' => 'p', 7], [2, 'k' => 'p', 7]]]);

// Methods and properties.
$o = new Types\Store; $big = [text('q'), new \stdClass];
same('method', [$o->swap($big), $o->data, $o->swap(null), $o->data], ['start', $big, $big, null]);
$list = $o->list; same('list', [$o->add('a'), $o->add([1]), $o->list, $list], [1, 2, ['a', [1]], []]);
$copy = clone $o; $copy->add(3); same('clone', [count($o->list), count($copy->list)], [2, 3]);
same('static', Types\Store::give($big), $big);

// The next key after elements that the extension adds itself.
$a = Types\pushed_items(); $a[] = 9; same('pushed items', $a, [0 => 1, 5 => 2, 6 => 9]);

// No value stays after a call, and no value goes too early.
$run = function () use ($f) {
    for ($i = 0; $i < 3000; $i++) {
        $t = str_repeat('y', 50) . $i; $a = [$t, [$t], "k$i" => $t]; $o = new Types\Store; $v = $t;
        $o->swap($a); $o->add($t); $o->add($a); $o->swap($o->list); $o->after(fn() => $o->data = null);
        $ok = Types\direct($a) === $a && Types\direct_rebuild($a) === $a && Types\direct_map($f, $a) === array_map($f, array_values($a));
        if (!$ok) fail('values', $i, null);
        Types\direct_change($a, $a); Types\direct_change_ref($a, $t); Types\direct_self(); Types\direct_old_element($t); Types\direct_find($a, "k$i"); Types\direct_copy($a);
        Types\direct_named(...['n' . $i => $t]); Types\direct_defaults(); Types\direct_after(function () use (&$v) { $v = null; }, $v); Types\direct_call('strrev', $t);
        attempt(fn() => Types\direct_trap($a)); attempt(fn() => Types\direct_map(fn() => throw new Exception($t), $a)); Types\direct_copy([$o]);
        attempt(fn() => Types\direct_change([PHP_INT_MAX => $t], $t));
    }
    gc_collect_cycles();
};
$run(); $before = memory_get_usage(); $run();
if (memory_get_usage() - $before > 1000) fail('memory', memory_get_usage() - $before, 0);
echo "refs OK\n";
