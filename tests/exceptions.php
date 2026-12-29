<?php
// Exceptions that Blood throws and catches, and the exception classes of an extension.
namespace Test;
use DomainException, Error, Exception, LogicException, ReflectionClass, RuntimeException, Throwable, TypeError, Types, Types\Failure, WeakReference;

function fail(string $what, mixed $got, mixed $want): never { echo "FAIL $what\n"; var_dump($got, $want); exit(1); }
function same(string $what, mixed $got, mixed $want): void { if ($got !== $want) fail($what, $got, $want); }
function thrown(callable $call): ?Throwable { try { $call(); } catch (Throwable $e) { return $e; } return null; }
function text(?Throwable $e): string { return $e === null ? 'none' : get_class($e) . ': ' . $e->getMessage(); }
class Own extends Failure { public $extra; function __construct($m, $extra = 'x') { parent::__construct($m, 77); $this->extra = $extra; } }
abstract class Half extends Exception {}

// Throw.
$line = __LINE__ + 1;
$e = thrown(fn() => Types\throw_new('RuntimeException', "100% żółć %s"));
same('throw', [text($e), $e->getCode(), $e->getPrevious(), $e->getFile(), $e->getLine()], ['RuntimeException: 100% żółć %s', 0, null, __FILE__, $line]);
same('trace', array_column($e->getTrace(), 'function')[0], 'Types\throw_new');
$want = thrown(fn() => throw new Own('own'));
same('class from PHP', [text($e = thrown(fn() => Types\throw_new('test\OWN', 'own'))), $e->getCode(), $e->extra], [text($want), 77, 'x']);
$previous = new Exception('first');
$e = thrown(fn() => Types\throw_full('DomainException', 'second', 12, $previous));
same('full', [text($e), $e->getCode(), $e->getPrevious()], ['DomainException: second', 12, $previous]);
same('object', thrown(fn() => Types\throw_object($previous)), $previous);
foreach (['Test\None' => 'Error: Class "Test\None" not found', 'Throwable' => 'Error: Cannot instantiate interface Throwable', 'Test\Half' => 'Error: Cannot instantiate abstract class Test\Half',
    'stdClass' => 'Error: Cannot throw objects that do not implement Throwable'] as $class => $want) same("throw $class", text(thrown(fn() => Types\throw_new($class, 'x'))), $want);
same('throw an object of a different class', text(thrown(fn() => Types\throw_object(fn() => 1))), 'Error: Cannot throw objects that do not implement Throwable');
same('throw a string', str_starts_with(text(thrown(fn() => Types\throw_object('x'))), 'Error: Types\throw_object(): Blood trap: '), true);
same('throw a resource', str_starts_with(text(thrown(fn() => Types\throw_object(STDIN))), 'Error: Types\throw_object(): Blood trap: '), true);
$v = 1; same('reference after an exception', [text(thrown(function () use (&$v) { Types\throw_and_set($v); })), $v], ['LogicException: not set', 1]);

// Catch.
$throw = fn(string $class, string $m = 'm') => fn() => throw new $class($m);
same('catch', [Types\try_call($throw('DomainException'), 'LogicException'), Types\try_call(fn() => 1, 'Exception'), Types\try_call(fn() => strlen([]), 'TypeError')],
    ['DomainException: m', 'no exception', 'TypeError: strlen(): Argument #1 ($string) must be of type string, array given']);
$original = new LogicException('kept'); $trace = $original->getTraceAsString();
$e = thrown(fn() => Types\try_call(fn() => throw $original, 'RuntimeException'));
same('throw again', [$e === $original, $e->getTraceAsString(), $e->getPrevious()], [true, $trace, null]);
$e = thrown(fn() => Types\wrap($throw('DomainException', 'inner')));
same('wrap', [text($e), $e->getCode(), text($e->getPrevious()), $e->getPrevious()->getPrevious()], ['Types\Failure: wrapped', 3, 'DomainException: inner', null]);
same('wrap a result', Types\wrap(fn() => 'fine'), 'fine');
$got = Types\try_twice(function ($i) { if ($i === 0) throw new Own('zero', [1]); return "call $i"; });
same('continue', [text($got[0]), $got[0]->extra, $got[1]], ['Test\Own: zero', [1], 'call 1']);
same('nothing to catch', Types\caught_nothing(), true);
try { throw new Exception('outside'); } catch (Exception) { same('an exception of the caller', Types\caught_nothing(), true); }
try { try { throw new Exception('waits'); } finally { same('in finally', [Types\try_call($throw('Error'), 'Error'), Types\caught_nothing()], ['Error: m', true]); } } catch (Exception $e) { same('after finally', $e->getMessage(), 'waits'); }
$e = thrown(fn() => Types\catch_then_trap($throw('Exception')));
same('trap after a catch', [str_contains($e->getMessage(), 'Blood trap: assertion_failed'), $e->getPrevious()], [true, null]);
same('nested', Types\try_call(fn() => Types\wrap(fn() => Types\throw_new('Types\DeepFailure', 'deep')), 'Types\Failure'), 'Types\Failure: wrapped');
$x = (function () { foreach ([1, 2] as $i) { try { Types\try_call(fn() => throw new Exception('a'), 'Exception'); throw new Exception("after $i"); } catch (Exception $e) { $out[] = $e->getMessage(); } } return $out; })();
same('PHP code after a catch', $x, ['after 1', 'after 2']);
function generate() { try { yield Types\try_call(fn() => throw new Exception('g'), 'Exception'); } finally { yield 'end'; } }
same('generator', iterator_to_array(generate(), false), ['Exception: g', 'end']);

// The classes of the extension.
foreach (['Failure' => 'RuntimeException', 'DeepFailure' => 'Types\Failure', 'Broken' => 'Error'] as $name => $parent) {
    $c = new ReflectionClass("Types\\$name");
    same("class $name", [$c->getName(), $c->getParentClass()->getName(), $c->isInternal(), $c->isFinal(), $c->isInstantiable(), $c->getExtensionName()], ["Types\\$name", $parent, true, false, true, 'blood_types']);
    $class = "Types\\$name"; $e = new $class('new', 5, $previous);
    same("new $name", [text($e), $e->getCode(), $e->getPrevious(), $e->getLine()], ["Types\\$name: new", 5, $previous, __LINE__ - 1]);
}
$own = new Own('child', 'y');
same('child class', [$own instanceof RuntimeException, $own->extra], [true, 'y']);
same('constructor', text(thrown(fn() => new Types\Thrower(true))), 'Types\DeepFailure: constructor');
$t = new Types\Thrower; same('method', [text(thrown(fn() => $t->fail())), $t->count], ['Types\Broken: method', 0]);
same('serialize', text(unserialize(serialize(new Failure('s')))), 'Types\Failure: s');

// No value stays after a caught exception.
$weak = null; Types\try_call(function () use (&$weak) { $e = new Exception('free'); $weak = WeakReference::create($e); throw $e; }, 'Exception');
same('free after the call', $weak->get(), null);
$run = function () use ($throw, $previous) {
    same('many', Types\catch_all($throw('Exception'), 100), 100);
    for ($i = 0; $i < 3000; $i++) {
        $m = str_repeat('m', 50) . $i;
        Types\try_call($throw('Exception', $m), 'Exception'); thrown(fn() => Types\try_call($throw('Exception', $m), 'Error')); thrown(fn() => Types\wrap($throw('Exception', $m))); Types\try_twice($throw('Error', $m));
        thrown(fn() => Types\throw_new('Test\Own', $m)); thrown(fn() => Types\throw_new('Test\None', $m)); thrown(fn() => Types\throw_new('stdClass', $m)); thrown(fn() => Types\throw_full('Types\Broken', $m, $i, $previous));
        thrown(fn() => Types\throw_object(new \stdClass)); thrown(fn() => Types\catch_then_trap($throw('Exception', $m))); thrown(fn() => new Types\Thrower(true));
    }
    gc_collect_cycles();
};
$run(); $before = memory_get_usage(); $run();
if (memory_get_usage() - $before > 1000) fail('memory', memory_get_usage() - $before, 0);

// `exit` is not an exception.
$extension = escapeshellarg('extension=' . getenv('TYPES_EXTENSION'));
require_once __DIR__ . '/child.php';
$output = shell_exec(escapeshellarg(PHP_BINARY) . " -n -d $extension" . script('register_shutdown_function(function () { echo "end"; }); try { echo Types\try_call(function () { echo "exit,"; exit(3); }, "Throwable"); } finally { echo "not here"; } echo "not here";') . ' 2>&1; echo $?');
same('exit', $output, "exit,end3\n");
echo "exceptions OK\n";
