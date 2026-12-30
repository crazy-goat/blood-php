<?php
// Functions and methods that return a reference. The same class in PHP must give the same results.
function check(mixed $got, mixed $want, string $what): void { if ($got !== $want) { echo "FAIL $what\ngot:  "; var_dump($got); echo 'want: '; var_dump($want); exit(1); } }
function error(Closure $run): string { try { $run(); } catch (Throwable $e) { return get_class($e) . ': ' . $e->getMessage(); } return 'no error'; }

class Shelf implements Types\GivesReference {
    public array $items = []; public ?array $maybe = null; private int $count = 1; public int $empty;
    public readonly int $fixed; public $any = 5; public static int $total = 0; public static $list = [];
    public function &item(string $key): mixed { return $this->items[$key]; }
    public function &property(string $name): mixed { return $this->$name; }
    public function &maybe_item(int $key): mixed { return $this->maybe[$key]; }
    public function &count(): int { return $this->count; }
    public static function &total(): int { return self::$total; }
    public static function &list(string $class, string $name): mixed { return $class::${$name}; }
}
function &pick(array &$list, string $key): mixed { return $list[$key]; }

/** What code sees with an object of the class. */
function results(string $class, string $pick): array {
    $out = [];
    $o = new $class();
    $a = &$o->item('a'); $a = 1; $a++; $o->item('b')[] = 5; $o->item('12')['x']['y'] = 'z';
    $out[] = [$a, $o->items, array_keys($o->items)];
    $copy = $o->items; $b = $o->item('c'); $b = 7; $out[] = [$o->items, $copy];
    unset($a); $clone = clone $o; $c = &$clone->item('new'); $c = 'n'; $out[] = [$o->items, $clone->items];
    $m = &$o->maybe_item(3); $m = 'three'; $out[] = $o->maybe;
    $n = &$o->count(); $n = 41; $n++; $out[] = [$o->count(), $o->count() + 1, -$o->count(), "{$o->count()}"];
    $out[] = error(function () use (&$n) { $n = 'text'; });
    $n = '7'; $out[] = [$n, $o->count()];
    $any = &$o->property('any'); $any = 'other'; $out[] = $o->any;
    $t = &$class::total(); $t += 5; $out[] = [$class::$total, $class::total() * 2]; $t = 0;
    $out[] = error(function () use (&$t) { $t = []; });
    $l = &$class::list($class, 'list'); $l['k'] = 1; $out[] = $class::$list; $l = [];
    foreach ([1, 2] as $i) { foreach ($o->item('loop') ?? [] as $v) $out[] = $v; $o->item('loop')[] = $i; }
    $f = $o->item(...); $x = &$f('closure'); $x = 'c'; $y = call_user_func([$o, 'item'], 'a'); $y = 'no'; $out[] = $o->items;
    $list = ['one' => 1]; $other = $list; $p = &$pick($list, 'one'); $p = 2; $q = &$pick($list, 'two'); $q = 3; $out[] = [$list, $other];
    $r = $pick($list, 'one') . 'x'; $s = [$pick($list, 'one'), ...[$pick($list, 'two')]]; $out[] = [$r, $s, match ($pick($list, 'one')) { 2 => 'two', default => 'no' }];
    $constant = [1, 2, 3]; $u = &$pick($constant, 'n'); $u = 4; $out[] = $constant;
    $method = new ReflectionMethod($class, 'item'); $out[] = [$method->returnsReference(), (new ReflectionMethod($class, 'total'))->returnsReference(), (new ReflectionFunction($pick))->returnsReference()];
    $out[] = str_replace($class, 'Shelf', error(function () use ($o) { $e = &$o->property('empty'); }));
    return $out;
}
set_error_handler(function (int $kind, string $text): bool { global $notices; $notices[] = str_replace('Types\\', '', $text); return true; });
for ($i = 0; $i < 3; $i++) {
    $notices = []; $want = results('Shelf', 'pick'); $first = $notices;
    $notices = []; $got = results('Types\Shelf', 'Types\pick');
    foreach ($want as $k => $v) check(str_replace('Types\\\\', '', var_export($got[$k], true)), var_export($v, true), "result $k");
    check($notices, $first, 'the messages');
}

$o = new Types\Shelf();
check(error(fn () => $o->wrong()), 'Error: Types\Shelf::wrong(): The extension returned a value of a wrong type', 'a wrong type');
check(error(fn () => $o->not_reference()), 'Error: Types\Shelf::not_reference(): The extension returned a reference, but the signature has no & before the name', 'no & in the signature');
check(error(fn () => $o->property('fixed')), 'Error: Cannot take a reference to Types\Shelf::$fixed', 'a readonly property');
check(error(fn () => $o->property('empty')), 'Error: Cannot access uninitialized non-nullable property Types\Shelf::$empty by reference', 'a property without a value');
$notices = []; $p = &$o->plain(); check([$p, $notices], [3, ['Only variables should be assigned by reference']], 'a value from a function with &');
check(error(fn () => Types\Shelf::list('Types\Shelf', 'none')), 'Error: Access to undeclared static property Types\Shelf::$none', 'no static property');
check(error(fn () => Types\Shelf::list('NoClass', 'none')), 'Error: Class "NoClass" not found', 'no class');

$v = null; $e = &Types\pick_direct($v, 'k'); $e = 1; check($v, ['k' => 1], 'null becomes an array');
$v = 'text'; check(error(function () use (&$v) { Types\pick_direct($v, 'k'); }), 'Error: Cannot take a reference to an element: the value is not an array', 'an element of a string');
function &pick_float(array &$list, string $key): float { return $list[$key]; }
class IntProperty { public int $n = 5; }
foreach (['pick_float', 'Types\pick_float'] as $f) {
    $l = []; $l['f'] = 1.5; $x = &$f($l, 'f'); $x = 5; $f($l, 'f'); check([$x, $l], [5.0, ['f' => 5.0]], "$f changes an int to a float");
    unset($x); $l = ['f' => 7]; check([$f($l, 'f') / 2, $l['f']], [3.5, 7.0], "$f without a reference");
    $int = new IntProperty(); $l = ['f' => &$int->n];
    $seen[] = [error(function () use ($f, &$l) { $f($l, 'f'); }), $int->n];
    unset($l);
}
check($seen, [['TypeError: pick_float(): Return value must be of type float, int returned', 5], ['Error: Types\pick_float(): The extension returned a value of a wrong type', 5]], 'an int property in a result of the type float');
$fresh = &Types\fresh('x'); $fresh[] = 'y'; check($fresh, ['x', 'y'], 'a new variable');

class Typed { public int $n = 1; public ?string $s = null; private int $hidden = 1; public $magic; public function __construct() { unset($this->magic); } public function __get($name) { return "get $name"; } }
$t = new Typed();
check(Types\write_property($t, 'n', '5'), 5, 'the type of a property');
check(error(fn () => Types\write_property($t, 'n', 'text')), 'TypeError: Cannot assign string to reference held by property Typed::$n of type int', 'a wrong type for a property');
check([Types\write_property($t, 's', 'a'), $t->s], ['a', 'a'], 'a property that can be null');
check(error(fn () => Types\write_property($t, 'magic', 1)), 'Error: Cannot take a reference to Typed::$magic', 'a property from __get');
check(error(fn () => Types\write_property($t, 'hidden', 1)), 'Error: Cannot take a reference to Typed::$hidden', 'a private property');
if (PHP_VERSION_ID >= 80400) {
    eval('class Hooked { public int $h { get => 5; } public private(set) int $p = 1; }');
    check(error(fn () => Types\write_property(new Hooked(), 'h', 1)), 'Error: Cannot take a reference to Hooked::$h', 'a property with a hook');
    check(error(fn () => Types\write_property(new Hooked(), 'p', 2)), 'Error: Cannot take a reference to Hooked::$p', 'a property with private(set)');
}
$free = new stdClass(); $free->old = 1; $copy = (array) $free;
check([Types\write_property($free, 'new', 5), Types\write_property($free, 'old', 2), (array) $free, $copy], [5, 2, ['old' => 2, 'new' => 5], ['old' => 1]], 'properties that no class declares');
check(error(fn () => (new Types\Shelf())->property('dynamic')), 'Error: Cannot create dynamic property Types\Shelf::$dynamic', 'a property that the class does not have');
class Child extends Types\Shelf { public function &item(string $key): mixed { $v = &parent::item($key); return $v; } }
$child = new Child(); $z = &$child->item('z'); $z = 9; check($child->items, ['z' => 9], 'a child class');

// The memory does not grow.
$big = str_repeat('x', 1000); $before = 0;
for ($i = 0; $i < 20000; $i++) {
    $o = new Types\Shelf(); $a = &$o->item("k$i"); $a = "$big$i"; $n = $o->item("k$i"); $g = &Types\fresh($a); $l = ['q' => $a]; $w = &Types\pick($l, 'q'); $w .= 'x'; $o->property('any'); Types\Shelf::total() + 1;
    if ($i === 1000) $before = memory_get_usage();
}
check(memory_get_usage() - $before < 5000, true, 'the memory');
echo "ok\n";
