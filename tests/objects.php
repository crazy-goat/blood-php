<?php
// Objects as arguments, results, elements and properties, against the same functions in PHP.
namespace Test;
use ArrayObject, Closure, DateTime, DateTimeImmutable, Error, Exception, ReflectionFunction, ReflectionMethod, ReflectionProperty, Throwable, Types, Types\Node, WeakReference, stdClass;

$warnings = [];
set_error_handler(function ($level, $message) { global $warnings; $warnings[] = $message; return true; });
function fail(string $what, mixed $got, mixed $want): never { echo "FAIL $what\n"; var_dump($got, $want); exit(1); }
function same(string $what, mixed $got, mixed $want): void { if ($got !== $want) fail($what, $got, $want); }
/** The result or the exception, and the warnings. */
function attempt(callable $call): array {
    global $warnings; $warnings = [];
    try { $result = $call(); } catch (Throwable $e) { $result = get_class($e) . ': ' . $e->getMessage(); }
    return [$result, $warnings];
}
class Text { public $n = 1; function __toString(): string { return 'text'; } }
class Base { public $open = 'o'; protected $kept = 'k'; private $hidden = 'h'; public ?int $typed = 5; public int $empty; public readonly int $fixed; public $none = null;
    function __construct(int $fixed = 1) { $this->fixed = $fixed; }
    function add(int $a, int ...$more): int { return $a + array_sum($more); }
    function swap(&$a, &$b): string { [$a, $b] = [$b, $a]; return 'swapped'; }
    function me(): static { return $this; }
    function stop() { throw new Exception('stop'); }
    private function own() { return 'own'; }
    static function start(): string { return 'start'; }
}
final class Child extends Base implements \Countable { function count(): int { return 3; } }
final class Magic { public $log = []; private $real = 1;
    function __get($n) { $this->log[] = "get $n"; if ($n === 'stop') throw new Exception('get'); return $n === 'null' ? null : [$n, new Text]; }
    function __isset($n) { $this->log[] = "isset $n"; return $n !== 'gone'; }
    function __set($n, $v) { $this->log[] = "set $n"; if ($n === 'stop') throw new Exception('set'); }
    function __unset($n) { $this->log[] = "unset $n"; if ($n === 'stop') throw new Exception('unset'); }
    function __call($n, $a) { return [$n, $a]; } }

// Each type, against the same type in PHP. `Test\Missing` never exists, and the check must not load it.
$types = ['object', '?object', '\DateTimeInterface', '?\DateTime', '\DateTime|\stdClass|null', '\Countable|int', '\stdClass|string', '\Test\Missing|array', 'iterable', '?iterable', '\Closure|bool', 'object|string|null', 'callable|\DateTime', 'float|\datetimezone'];
$loaded = []; spl_autoload_register(function ($c) use (&$loaded) { $loaded[] = $c; });
$values = [null, true, 5, 1.5, 'a', 'strrev', '7', [], [1], new DateTime, new DateTimeImmutable, new stdClass, new ArrayObject, new Text, fn() => 1, new \DateTimeZone('UTC'), STDIN, new Child];
foreach ($types as $i => $type) {
    eval("namespace Test; function object$i($type \$v): mixed { return \$v; } function give$i(mixed \$v): $type { return \$v; }");
    // Reflection of a PHP function shows "iterable". The functions of PHP itself show the full type.
    $shown = fn($f) => str_replace(['?iterable', 'iterable'], ['Traversable|array|null', 'Traversable|array'], (string) $f);
    same("type $type", (string) (new ReflectionFunction("Types\\object$i"))->getParameters()[0]->getType(), $shown((new ReflectionFunction("Test\\object$i"))->getParameters()[0]->getType()));
    same("result type $type", (string) (new ReflectionFunction("Types\\give$i"))->getReturnType(), $shown((new ReflectionFunction("Test\\give$i"))->getReturnType()));
    foreach ($values as $j => $v) {
        $want = attempt(fn() => "Test\\object$i"($v))[0];
        if (is_string($want)) $want = preg_replace(['/^(TypeError: )Test\\\\/', '/, called in .*/'], ['$1Types\\', ''], $want);
        // For null, PHP has a different rule for scalar types of internal functions.
        if ($v === null && in_array($i, [5, 6, 10, 13])) continue;
        foreach (['object', 'direct_object'] as $f) same("$f$i, value $j", attempt(fn() => "Types\\$f$i"($v))[0], is_string($want) ? str_replace('Types\object', "Types\\$f", $want) : $want);
        $fits = attempt(fn() => "Test\\object$i"($v))[0] === $v;
        $got = attempt(fn() => "Types\\give$i"($v))[0];
        // A result has only one conversion, from an int to a float.
        $want = $fits ? $v : "Error: Types\\give$i(): The extension returned a value of a wrong type";
        if ($i === 13 && is_int($v)) $want = (float) $v;
        same("give$i, value $j", $got, $want);
    }
}
same('no class loaded', $loaded, []);

// Objects inside arrays and resources stay the same.
$list = [new Text, ['a' => fn() => 1, 'b' => [STDIN, new Child]]];
same('array', types_array($list), $list);
same('count', Types\count_all([new Child, 5, new ArrayObject([1, 2])]), 5);

// Properties: the same results, exceptions and warnings as in PHP code.
$names = ['open', 'kept', 'hidden', 'typed', 'empty', 'fixed', 'none', 'missing', '', '5', "\0x", 'null', 'gone', 'stop', 'log', 'real', 'n'];
$make = [fn() => new Base, fn() => new Child(2), fn() => new Magic, fn() => new stdClass, fn() => (object) ['5' => 'five', 'open' => [1]], fn() => new ArrayObject(['x' => 1]), fn() => fn() => 1, fn() => new DateTime('2020-01-01')];
$text = fn($o) => preg_replace('/#\d+/', '', print_r($o, true));
foreach ($make as $i => $new) foreach ($names as $name) {
    [$a, $b] = [$new(), $new()];
    $case = "object $i, property " . json_encode($name);
    $want = attempt(fn() => $a->$name);
    foreach (['get', 'get_direct'] as $f) { $o = $new(); $got = attempt(fn() => "Types\\$f"($o, $name)); same("$f $case", [$text($got[0]), $got[1]], [$text($want[0]), $want[1]]); same("$f log $case", $text($o), $text($a)); }
    $a = $new();
    same("has $case", attempt(fn() => Types\has($b, $name)), attempt(fn() => isset($a->$name)));
    same("has log $case", $text($b), $text($a));
    foreach ([5, 'x', null, [1], new Text] as $v) same("set $case", [attempt(fn() => Types\set($b, $name, $v)), $text($b)], [attempt(function () use ($a, $name, $v) { $a->$name = $v; return true; }), $text($a)]);
    same("unset $case", [attempt(fn() => Types\remove($b, $name)), $text($b)], [attempt(function () use ($a, $name) { unset($a->$name); return true; }), $text($a)]);
}
// A function of the extension sees only public properties, also if a class calls it.
final class Inside { private $own = 1; function look() { return Types\get($this, 'own'); } function run() { return Types\invoke($this, 'method'); } private function method() { return 'private'; } }
same('private', attempt(fn() => (new Inside)->look())[0], 'Error: Cannot access private property Test\Inside::$own');
same('private method, as for a callback', [(new Inside)->run(), str_contains(attempt(fn() => Types\invoke(new Inside, 'method'))[0], 'cannot access private method')], ['private', true]);
$o = new stdClass; $x = 1; $o->ref = &$x; Types\set($o, 'ref', 2); same('reference', [$x, Types\get($o, 'ref')], [2, 2]);

// Classes.
same('class', [Types\class_of(new Child), Types\class_of(fn() => 1)], [Child::class, 'Closure']);
foreach ([Child::class, 'test\BASE', '\Countable', 'Countable', 'Iterator', 'Test\None', '', 'stdClass'] as $c) same("is $c", Types\is(new Child, $c), (new Child) instanceof $c);
same('is with an int', Types\is(5, 'stdClass'), false);
same('is with a resource', Types\is(STDIN, 'stdClass'), false);

// Methods.
$o = new Child;
same('call', [Types\invoke($o, 'add', 1, 2, 3), Types\invoke($o, 'ME'), Types\invoke($o, 'start'), Types\invoke(fn($x) => $x * 2, '__invoke', 4)], [6, $o, 'start', 8]);
same('__call', Types\invoke(new Magic, 'any', $o), ['any', [$o]]);
same('exception', attempt(fn() => Types\invoke($o, 'stop'))[0], 'Exception: stop');
same('wrong argument', attempt(fn() => Types\invoke($o, 'add', 'x'))[0], attempt(fn() => array_map([$o, 'add'], ['x']))[0]);
foreach (['none', 'own', ''] as $name) same("no method $name", str_contains(attempt(fn() => Types\invoke($o, $name))[0], 'Error: Invalid callback Test\Child::' . $name), true);
same('empty name', [str_contains(attempt(fn() => Types\invoke(fn() => 'called', ''))[0], 'Error: Invalid callback Closure::'), str_contains(attempt(fn() => Types\call_name(''))[0], 'Error: Invalid callback ')], [true, true]);
[$a, $b] = [1, [$o]]; same('references', [Types\invoke_refs($o, 'swap', $a, $b), $a, $b], ['swapped', [$o], 1]);
$list = [fn() => 1, fn() => 2]; $sorted = new ArrayObject($list); $want = $list; usort($want, fn($x, $y) => $y() <=> $x());
same('sort a list of closures', Types\sort_by($list, fn($x, $y) => $y() <=> $x()), $want);
same('method as a callable', [Types\method_of($o, 'add')(1, 2), Types\method_of($o, 'add')], [3, [$o, 'add']]);
same('date', Types\invoke(new DateTime('2020-01-02'), 'format', 'd.m.Y'), '02.01.2020');

// New objects.
same('create', [Types\create('DateTime', '2020-01-02')->format('Y'), Types\create('\Test\Child', 9)->fixed, get_class(Types\create('stdClass', 1))], ['2020', 9, 'stdClass']);
same('create with an object', Types\create('ArrayObject', [$o])[0], $o);
foreach (['Test\None' => 'Class "Test\None" not found', 'Countable' => 'Cannot instantiate interface Countable', 'Closure' => 'Instantiation of class Closure is not allowed'] as $c => $want) same("create $c", attempt(fn() => Types\create($c))[0], "Error: $want");
same('load a class', $loaded, ['Test\None', ...array_slice($loaded, 1)]);
class Secret { private function __construct() {} }
class Guarded { protected function __construct() {} }
foreach (['Secret' => 'private', 'Guarded' => 'protected'] as $c => $access) same("$access constructor", str_starts_with(attempt(fn() => Types\create("Test\\$c"))[0], "Error: Call to $access Test\\$c::__construct() from "), true);
same('constructor with an exception', attempt(fn() => Types\create('DateTimeZone', 'no/zone'))[0], attempt(fn() => new \DateTimeZone('no/zone'))[0]);
same('wrong constructor argument', str_contains(attempt(fn() => Types\create('Test\Child', 'x'))[0], 'must be of type int, string given'), true);
spl_autoload_register(function ($c) { if ($c === 'Test\Late') { eval('namespace Test; class Late { public $v = 1; }'); } if ($c === 'Test\Fail') throw new Exception('load'); });
same('autoload', [Types\create('Test\Late')->v, attempt(fn() => Types\create('Test\Fail'))[0]], [1, 'Exception: load']);
final class Stops { static $ended = 0; function __construct() { throw new Exception('new'); } function __destruct() { self::$ended++; } }
same('no destructor after a failed constructor', [attempt(fn() => Types\create('Test\Stops'))[0], Stops::$ended], ['Exception: new', 0]);

// A class of the extension with objects in its properties.
[$a, $b] = [new Node, new Node];
same('link', [$a->next(), $a->link($b), $a->next()], [null, $a, $b]);
same('chain', $a->chain(function ($me) use ($a) { same('this', $me, $a); }), $a);
same('make', [Node::make(5)->value, Node::make(5)::class], [5, Node::class]);
same('private of a different object', $a->peek($b), 7);
same('live', $a->live(function () use ($a) { $a->value = 12; }), 12);
$a->value = new ArrayObject; $a->data = new stdClass;
same('wrong property', attempt(fn() => $a->value = new Text)[0], 'TypeError: Cannot assign Test\Text to property Types\Node::$value of type DateTimeInterface|Countable|int');
same('wrong property in Blood', attempt(fn() => $a->break_type(new Text))[0], 'TypeError: Cannot assign Test\Text to property Types\Node::$value of type DateTimeInterface|Countable|int');
same('wrong scalar in Blood', attempt(fn() => $a->break_type([]))[0], 'Error: Types\Node::break_type(): The extension set property $value to a value of a wrong type');
same('wrong argument', attempt(fn() => $a->link(new Text))[0], 'TypeError: Types\Node::link(): Argument #1 ($next) must be of type self, Test\Text given');
same('static result', [Node::wrong($a), attempt(fn() => Node::wrong(new Text))[0]], [$a, 'Error: Types\Node::wrong(): The extension returned a value of a wrong type']);
same('property types', array_map(fn($p) => (string) (new ReflectionProperty(Node::class, $p))->getType(), ['next', 'value', 'data']), ['?self', 'DateTimeInterface|Countable|int', '?stdClass']);
same('method types', [(string) (new ReflectionMethod(Node::class, 'link'))->getReturnType(), (string) (new ReflectionMethod(Node::class, 'next'))->getReturnType()], ['static', '?self']);
$c = clone $a; same('clone', $c->next(), $b);
same('serialize', unserialize(serialize($a))->next() == $b, true);
same('string in place of an object', substr(attempt(fn() => Types\not_an_object(5))[0], 0, 42), 'Error: Types\not_an_object(): Blood trap: ');

// The package reads a property without other code itself. PHP must give the same result.
class Plain {
    public $a = 1; public ?string $s = null; public array $list = [1, [2]]; public int $none; public static $static = 'static'; protected $protected = 'p'; private $private = 'q';
    public readonly int $read; public $unset = 1; public $ref;
    function __construct() { $this->read = 5; unset($this->unset); $this->ref = &$this->a; }
}
class WithGet extends Plain { public $gone = 1; function __construct() { parent::__construct(); unset($this->gone); } function __get($n) { return "get $n"; } }
$many = 'class Many { ' . implode(' ', array_map(fn($i) => "public \$p$i = $i;", range(0, 299))) . ' }'; eval(str_contains(__NAMESPACE__, 'Test') ? 'namespace Test; ' . $many : $many);
$manyName = __NAMESPACE__ === '' ? 'Many' : __NAMESPACE__ . '\Many';
$interval = new \DateInterval('P1Y2D'); $props = new \ArrayObject(['x' => 'from the array'], \ArrayObject::ARRAY_AS_PROPS);
$dynamic = new \stdClass; $dynamic->{'12'} = 'number'; $dynamic->{'a b'} = 'space';
$cases = [[new Plain, ['a', 's', 'list', 'none', 'static', 'protected', 'private', 'read', 'unset', 'ref', 'A', 'missing', 'żółć']], [new WithGet, ['a', 'none', 'gone', 'protected', 'private', 'unset', 'missing', '']],
    [new $manyName, ['p0', 'p7', 'p150', 'p299', 'p300']], [$interval, ['y', 'd', 'days', 'none']], [$props, ['x']], [$dynamic, ['12', 'a b', 'c']], [new \Exception('text'), ['message', 'previous']]];
if (PHP_VERSION_ID >= 80400) {
    eval('class Hooks { public $plain = 1; public int $twice { get => $this->plain * 2; } public $back = 3 { get => $this->back . "!"; } public private(set) int $set = 4; }');
    $lazy = (new \ReflectionClass(Plain::class))->newLazyGhost(function ($o) { $o->__construct(); $o->a = 'lazy'; });
    $cases[] = [new \Hooks, ['plain', 'twice', 'back', 'set']]; $cases[] = [$lazy, ['a', 's']];
}
$read = function (callable $f): string {
    $notes = []; set_error_handler(function ($kind, $text) use (&$notes) { $notes[] = $text; return true; });
    try { $out = var_export($f(), true); } catch (\Throwable $e) { $out = get_class($e) . ': ' . $e->getMessage(); }
    restore_error_handler(); return $out . ' ' . implode(',', $notes);
};
$outside = fn($o, $n) => $o->$n;
foreach ($cases as [$o, $names]) foreach ($names as $n) {
    $want = $read(fn() => $outside($o, $n));
    same(get_class($o) . "::$n", $read(fn() => Types\get($o, $n)), $want); same(get_class($o) . "::$n direct", $read(fn() => Types\get_direct($o, $n)), $want);
}
// A child class with a property of the same name: a method of the parent sees its own private property.
class Shadow extends \Types\Node { public $secret = 'child'; }
same('private property of the parent', [(new \Types\Node)->peek(new Shadow), Types\get(new Shadow, 'secret'), (new \Types\Node)->peek(new \Types\Node)], [7, 'child', 7]);
\class_alias(Plain::class, 'PlainAlias');
same('class names', [Types\is(new Plain, Plain::class), Types\is(new Plain, strtolower(Plain::class)), Types\is(new Plain, '\\' . Plain::class), Types\is(new Plain, 'PlainAlias'), Types\is(new WithGet, Plain::class),
    Types\is(new Plain, WithGet::class), Types\is(new Plain, ''), Types\is(new Plain, substr(Plain::class, 0, -1))], [true, true, true, true, true, false, false, false]);

// An object lives as long as PHP needs it, and not longer.
$f = function () { $o = new stdClass; $o->value = 'alive'; return $o; };
same('temporary object', Types\get($f(), 'value'), 'alive');
$holder = new stdClass; $holder->inner = $f(); $weak = WeakReference::create($holder->inner);
same('object from a property', Types\get($holder, 'inner')->value, 'alive');
$holder->inner = null; same('free after the call', $weak->get(), null);
$weak = WeakReference::create($x = Types\create('stdClass')); $x = null; same('free after new', $weak->get(), null);
$run = function () use (&$loaded) {
    for ($i = 0; $i < 3000; $i++) {
        $t = str_repeat('y', 50) . $i; $o = new Child; $m = new Magic; $s = new stdClass; $n = new Node;
        Types\set($s, 'p' . $i % 9, [$t, $o]); Types\get($s, 'p' . $i % 9); Types\get_direct($s, 'p' . $i % 9); Types\has($s, 'none'); Types\remove($s, 'p' . $i % 9);
        Types\get($m, 'x'); Types\get_direct($m, $t); Types\has($m, 'x'); attempt(fn() => Types\get($m, 'stop')); attempt(fn() => Types\set($m, 'stop', $t)); attempt(fn() => Types\remove($m, 'stop'));
        attempt(fn() => Types\get($o, 'hidden')); attempt(fn() => Types\set($o, 'typed', $t)); Types\invoke($o, 'me'); attempt(fn() => Types\invoke($o, 'stop')); attempt(fn() => Types\invoke($o, 'none'));
        Types\create('ArrayObject', [$t]); attempt(fn() => Types\create('Test\None')); attempt(fn() => Types\create('Test\Stops')); attempt(fn() => Types\create('Countable'));
        [$a, $b] = [$t, $o]; Types\invoke_refs($o, 'swap', $a, $b); types_array([$o, [$t, $m]]); Types\is($o, 'Test\Base'); Types\is($o, 'None'); Types\method_of($o, 'add');
        $n->link(new Node); $n->next(); $n->chain(fn($x) => $x); Node::make($i); $n->live(fn() => 1); attempt(fn() => $n->break_type($o->me())); attempt(fn() => $n->link($s)); attempt(fn() => Types\object4($m));
    }
    $loaded = []; gc_collect_cycles();
};
// The extension compares a name 8 bytes at a time. Each byte of the name must count, for each length.
foreach ([1, 7, 8, 9, 15, 16, 17, 24, 29] as $length) {
    $name = substr('Q_name_of_a_class_with_29_byte', 0, $length); eval("class $name { public \$$name = $length; }"); $o = new $name;
    same("name of $length bytes", [Types\is($o, $name), Types\get($o, $name)], [true, $length]);
    for ($i = 0; $i < $length; $i++) { $other = $name; $other[$i] = 'z'; same("byte $i of $length", Types\is($o, $other), false); }
    same("other length than $length", [Types\is($o, $name . 'x'), Types\is($o, substr($name, 1))], [false, false]);
}
$run(); $before = memory_get_usage(); $run();
if (memory_get_usage() - $before > 1000) fail('memory', memory_get_usage() - $before, 0);
echo "objects OK\n";
