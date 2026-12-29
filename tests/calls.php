<?php
// Calls from Blood to PHP: callbacks, names, references, named arguments, exceptions and nested calls.
namespace Test;
use Error, Exception, Throwable, Types, ReflectionFunction;

set_error_handler(function ($level, $message) { global $warnings; $warnings[] = $message; return true; });
function fail(string $what, mixed $got, mixed $want): never { echo "FAIL $what\n"; var_dump($got, $want); exit(1); }
function same(string $what, mixed $got, mixed $want): void { if ($got !== $want) fail($what, $got, $want); }
function attempt(callable $call): mixed {
    try { return $call(); } catch (Throwable $e) { return get_class($e) . ': ' . $e->getMessage(); }
}
function twice(int $x): int { return 2 * $x; }
final class Helper {
    function __construct(private int $n = 3) {}
    function times(int $x): int { return $this->n * $x; }
    static function minus(int $x): int { return -$x; }
    function compare(int $x, int $y): int { return $x <=> $y; }
    private function hidden(): void {}
    function __invoke($x) { return [$x]; }
    static function __callStatic($name, $arguments) { return "$name $arguments[0]"; }
}

// Each kind of callable, against array_map().
$n = 10; $calls = 0;
$callables = ['strrev', 'Test\twice', fn($x) => $x + $n, function ($x) use (&$calls) { $calls++; return $x; }, [new Helper, 'times'], [Helper::class, 'minus'],
    'Test\Helper::minus', new Helper, twice(...), (new Helper(5))->times(...), [Helper::class, 'magic'], 'Types\is_even'];
foreach ($callables as $i => $f) same("map $i", attempt(fn() => Types\map($f, [2, 4])), attempt(fn() => array_map($f, [2, 4])));
same('calls', $calls, 4);
same('give', Types\give($callables[2]), $callables[2]);
same('give', Types\give('strrev'), 'strrev');
same('give', Types\give($callables[5]), $callables[5]);
same('kinds', [Types\kinds(), Types\kinds(null, 5, 'strrev', '7', fn() => 1), Types\kinds('strrev')], ['null;', 'null;int 5;callable;int 7;callable;', 'callable;']);
same('text or callable', [Types\text_or_callable('strrev'), Types\text_or_callable(fn() => 1)], ['string 6 strrev;', 'callable;']);

// Wrong callables, against array_map() and a PHP function with a union type.
function union(callable|int $f) {}
function text_or_callable(string|callable $f): string { return ''; }
foreach (['no_such', [Helper::class, 'none', 1], [new Helper, 'hidden'], ['NoClass', 'x'], 5, 1.5, [], new \stdClass, '%s%n'] as $i => $f) {
    $want = str_replace(['array_map()', '($callback)', ' or null'], ['Types\map()', '($f)', ''], attempt(fn() => array_map($f, [1])));
    same("wrong callable $i", attempt(fn() => Types\map($f, [1])), $want);
    same("nullable callable $i", str_replace('Types\kinds()', 'array_map()', attempt(fn() => Types\kinds($f))), str_replace('($callback)', '($f)', attempt(fn() => array_map($f, [1]))));
}
same('union', attempt(fn() => Types\kinds(null, 'none')), 'TypeError: Types\kinds(): Argument #2 must be of type ' . (new ReflectionFunction('Test\union'))->getParameters()[0]->getType() . ', string given');
$want = attempt(fn() => text_or_callable([]));
same('union text', str_replace('Types', 'Test', attempt(fn() => Types\text_or_callable([]))), substr($want, 0, strpos($want, ', called')));
same('reflection', [(string) (new ReflectionFunction('Types\kinds'))->getParameters()[0]->getType(), (string) (new ReflectionFunction('Types\kinds'))->getParameters()[1]->getType()],
    [(string) (new ReflectionFunction(fn(?callable $f) => 1))->getParameters()[0]->getType(), (string) (new ReflectionFunction('Test\union'))->getParameters()[0]->getType()]);

// A static method, which the extension looks for one time. Each other callable, PHP checks in each call.
class Base {
    static function twice($x) { return 2 * $x; }
    static function who($x) { return static::class . $x; }
    private static function secret($x) { return -$x; }
    static function forms(): array { return ['self::who', 'static::who', [self::class, 'secret'], [static::class, 'secret'], 'Test\Base::secret']; }
    static function map($f): array { return [Types\map($f, [1, 2]), array_map($f, [1, 2])]; }
}
class Derived extends Base { static function who($x) { return "derived$x"; } }
foreach (['Test\Base::twice', '\test\BASE::TWICE', [Base::class, 'twice'], ['Test\Derived', 'twice'], 'Test\Derived::who', [Base::class, 'who'],
    [Derived::class, 'Test\Base::who'], [Derived::class, 'parent::who'], 'Test\Helper::magic'] as $i => $f) {
    $list = range(1, 50);
    same("static method $i", @Types\map($f, $list), @array_map($f, $list));
}
foreach (Derived::forms() as $i => $f) same("static method in a class $i", ...@Derived::map($f));
// With `$this` of the class or a child, PHP uses the class of `$this` for `static::`.
class Outer { function run($f) { return [Types\map($f, [1, 2]), array_map($f, [1, 2])]; } }
class Inner extends Base { function run($f) { return [Types\map($f, [1, 2]), array_map($f, [1, 2])]; } }
class Last extends Inner {}
foreach (['Test\Base::who', [Base::class, 'who'], 'Test\Inner::who', [Last::class, 'who'], 'Test\Derived::who'] as $i => $f) {
    foreach ([new Outer, new Inner, new Last] as $object) same("static method with \$this $i " . $object::class, ...$object->run($f));
}
$method = 'twice'; $class = Base::class;
$pair = [&$class, &$method];
class Step { static function one($x) { global $method; $method = 'two'; return "one$x"; } static function two($x) { global $class; $class = Derived::class; $GLOBALS['method'] = 'who'; return "two$x"; } }
$class = Step::class; $method = 'one';
same('array with references', Types\map($pair, [1, 2, 3]), ['one1', 'two2', 'derived3']);

// Calls by name.
same('name', [Types\call_name('strlen', 'abcd'), Types\call_name('Test\Helper::minus', 4), Types\call_name('max', 1, 5, 3), Types\call_name('pi')], [4, -4, 5, pi()]);
same('no function', attempt(fn() => Types\call_name('no_such')), attempt(fn() => throw new Error('Invalid callback no_such, function "no_such" not found or invalid function name')));
same('wrong type', attempt(fn() => Types\call_name('strlen', [])), attempt(fn() => strlen([])));
same('too few', attempt(fn() => Types\call_name('strlen')), attempt(fn() => \call_user_func('strlen')));
same('weak types', Types\call_name('strlen', 12345), 5);
$deep = []; for ($i = 1; $i < 300; $i++) $deep = [$deep];
same('deep result', attempt(fn() => Types\map(fn($x) => $deep, [1])), 'Error: callback(): The result must not contain more than 256 levels of arrays');
$o = new Helper; same('object result', [Types\map(fn($x) => [$o], [1]), Types\call_name('date_create', '2020-01-02')->format('Y')], [[[$o]], '2020']);
$array = range(1, 1000);
same('large array', Types\call_name('array_sum', $array), 500500);
function &reference(): array { static $a = [1, 2]; return $a; }
same('result by reference', Types\call_name('Test\reference'), [1, 2]);

// References.
$a = [3, 1, 2]; $copy = $a;
same('sort', [Types\call_refs('sort', $a), $a, $copy], [true, [1, 2, 3], [3, 1, 2]]);
$subject = 'a1b22'; $pattern = '/\d+/';
same('preg_match_all', [Types\call_refs('preg_match_all', $pattern, $subject, $found), $found], [2, [['1', '22']]]);
$list = [3, 1, 2]; $down = fn($x, $y) => $y <=> $x;
same('usort', [Types\sort_by($list, $down), $list, Types\sort_by($list, [new Helper, 'compare'])], [[3, 2, 1], [3, 1, 2], [1, 2, 3]]);
same('usort with an exception', attempt(fn() => Types\sort_by($list, fn() => throw new Exception('stop'))), 'Exception: stop');
same('preg_replace_callback_array', Types\replace_all('baab a', fn($m) => strlen($m[0])), ['b2b 1', 2]);
function make_object(&$x) { $x = new Helper; }
$x = 1;
Types\call_refs('Test\make_object', $x); same('object by reference', $x::class, Helper::class);
$warnings = []; $a = [2, 1]; Types\call_name('sort', $a);
same('no reference', [$a, $warnings], [[2, 1], ['sort(): Argument #1 ($array) must be passed by reference, value given']]);

// Named arguments.
function named(int $a, int $b = 2, int ...$rest) { return [$a, $b, $rest]; }
same('named', Types\call_with('Test\named', b: 5, a: 1), [1, 5, []]);
same('named', Types\call_with('Test\named', 1, 2, 3, x: 4), [1, 2, [3, 'x' => 4]]);
same('unknown name', attempt(fn() => Types\call_with('strlen', other: 1)), attempt(fn() => \call_user_func('strlen', other: 1)));
same('named variadic', [Types\ints(1, 2, x: 3, y: '4'), Types\ints(...['k' => 5]), Types\ints()], [['x' => 3, 'y' => 4, 1, 2], ['k' => 5, ], []]);
$list = ['n' => '7']; Types\ints(...$list); same('named argument is a copy', $list, ['n' => '7']);
same('wrong named', attempt(fn() => Types\ints(1, x: 'a')), 'TypeError: Types\ints(): Argument #2 must be of type int, string given');

// Exceptions.
$throw = function ($x = 0) { throw new Exception("from PHP $x"); };
same('exception', attempt(fn() => Types\map($throw, [7, 8])), 'Exception: from PHP 7');
try { Types\map($throw, [1]); } catch (Exception $e) { same('trace', $e->getTrace()[1]['function'], 'Types\map'); }
$calls = 0;
same('exception without a stop', attempt(fn() => Types\ignore(function () use (&$calls) { $calls++; throw new Exception("call $calls"); })), 'Exception: call 1');
same('no exception', Types\ignore(fn() => 0), 1);
try { Types\trap_after($throw); } catch (Error $e) {
    same('trap after an exception', [str_contains($e->getMessage(), 'assertion_failed in types:types.trap_after'), $e->getPrevious()->getMessage()], [true, 'from PHP 0']);
}
final class Loud { function __destruct() { throw new Exception('destructor'); } }
same('destructor', attempt(fn() => Types\call_name('Test\make_loud')), 'Exception: destructor');
function make_loud(): int { $GLOBALS['loud'] = new Loud; Types\call_refs('Test\clear', $GLOBALS['loud2']); unset($GLOBALS['loud']); return 1; }
function clear(&$x) { $x = 1; }

// Nested calls. An inner trap does not stop the outer function.
$depth = function (int $n) use (&$depth) { return $n === 0 ? 0 : 1 + Types\map($depth, [$n - 1])[0]; };
same('depth', $depth(100), 100);
$trap = function ($x) { try { Types\trap_after(fn() => 1); } catch (Error $e) { return $x . (int) str_contains($e->getMessage(), 'trap_after'); } };
same('inner trap', Types\map($trap, [1, 2]), ['11', '21']);
same('inner trap to the outside', substr(attempt(fn() => Types\map(fn() => Types\trap_after(fn() => 1), [1])), 0, 55), 'Error: Types\trap_after(): Blood trap: assertion_failed');
same('usort', (function () { $a = [3, 1, 2]; usort($a, fn($x, $y) => Types\call_name('strcmp', "$x", "$y")); return $a; })(), [1, 2, 3]);

// Methods.
$o = new Types\Caller(fn($n) => $n);
same('constructor', $o->calls, 1);
same('method', [$o->run(fn($n) => "call $n"), $o->calls, Types\Caller::start(fn() => 'static')], ['call 2', 2, 'static']);
same('nested method', $o->run(fn() => $o->run(fn($n) => $n)), 3);
same('method with an exception', [attempt(fn() => $o->run($throw)), $o->calls], ['Exception: from PHP 4', 3]);
same('constructor with an exception', attempt(fn() => new Types\Caller($throw)), 'Exception: from PHP 1');

// A callback that removes its own last variable.
$self = function () use (&$self) { $self = null; return str_repeat('x', 3); };
same('own variable', Types\ignore($self), 1);

// The reference counts are correct: no value stays, and no value goes too early.
$run = function () {
    for ($i = 0; $i < 3000; $i++) {
        $text = str_repeat('y', 50) . $i; $list = [$text, [$text]]; $f = fn($x) => $x;
        if (Types\map($f, $list) !== $list || Types\give($f) !== $f) fail('values', $i, null);
        Types\call_refs('array_push', $list, $text); Types\call_with($f, x: $list); Types\sort_by($list, fn() => 0); Types\replace_all($text, $f(...)); Types\ints(...['a' . $i => 1]);
        try { Types\map(fn() => throw new Exception($text), $list); } catch (Exception) {}
        attempt(fn() => Types\map('no_such' . $i, []));
    }
    gc_collect_cycles();
};
$run(); $before = memory_get_usage(); $run();
if (memory_get_usage() - $before > 1000) fail('memory', memory_get_usage() - $before, 0);

// The class for `static::`.
class Child extends Types\Maker { static function viaParent(): object { return parent::make(); } }
$anonymous = new class extends Types\Maker {};
same('called class', array_map('get_class', [Types\Maker::make(), Child::make(), Child::viaParent(), call_user_func([Child::class, 'make']), $anonymous::make()]),
    [Types\Maker::class, Child::class, Child::class, Child::class, get_class($anonymous)]);
same('called class of an object', [(new Child)->name(), $anonymous->name()], [Child::class, get_class($anonymous)]);
same('no called class', str_starts_with(attempt(fn() => Types\called_class()), 'Error: Types\called_class(): Blood '), true);

// Output goes through the output buffers, with zero bytes and wrong UTF-8.
ob_start(); Types\write("a\0b", '', "\xff\xfe"); same('write', ob_get_clean(), "a\0b\xff\xfe");
ob_start(); ob_start(fn($s) => "<$s>", 1); Types\write('x', 'y'); ob_end_flush(); same('write with a callback', ob_get_clean(), '<x><y><>');
// The callback of ob_start calls the extension again.
ob_start(); ob_start(fn($s) => Types\map('strrev', [$s])[0], 1); Types\write('ab'); ob_end_flush(); same('nested write', ob_get_clean(), 'ba');
ob_start(); ob_start(fn($s) => throw new Exception('full'), 1);
$got = attempt(fn() => Types\write('lost', 'never'));
ob_end_clean(); ob_end_clean(); same('write with an exception', $got, 'Exception: full');
require_once __DIR__ . '/child.php';
function ini_get_extension(): string { return getenv('TYPES_EXTENSION'); }
$command = escapeshellarg(PHP_BINARY) . ' -n -d display_errors=stderr -d extension=' . escapeshellarg(ini_get_extension());
$script = "ob_start(function (\$s) { exit(0); }, 1); register_shutdown_function(fn() => fwrite(STDERR, 'end')); Types\\write('a', 'b'); fwrite(STDERR, 'not here');";
same('exit in the callback of ob_start', shell_exec($command . script($script) . ' 2>&1 >/dev/null'), 'end');
// The reader goes away, as a client that disconnects. PHP ends the request in the write.
$script = "register_shutdown_function(fn() => fwrite(STDERR, json_encode(Types\\map('strrev', ['ab'])))); while (true) Types\\write(str_repeat('x', 8192));";
$process = proc_open($command . script($script), [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
fread($pipes[1], 1); fclose($pipes[1]);
$output = stream_get_contents($pipes[2]); proc_close($process);
if (!str_ends_with($output, '["ba"]')) fail('disconnect', $output, '["ba"]');

// After `exit` or a fatal error in a callback, the extension still works.
foreach (['exit(0);' => '', 'ini_set("memory_limit", "3M"); str_repeat("x", 9000000);' => 'Allowed memory size'] as $code => $want) {
    $script = "register_shutdown_function(function () { try { Types\\trap_after(fn() => 1); } catch (Error \$e) { echo 'trap,'; } echo json_encode(Types\\map('strrev', ['ab'])); });
        Types\\map(fn() => Types\\map(function () { $code }, [1]), [1]); echo 'not here';";
    $output = shell_exec(escapeshellarg(PHP_BINARY) . ' -n -d display_errors=1 -d extension=' . escapeshellarg(ini_get_extension()) . script($script) . ' 2>&1');
    if (!str_ends_with($output, 'trap,["ba"]') || !str_contains($output, $want)) fail("after $code", $output, $want);
}
echo "calls OK\n";
