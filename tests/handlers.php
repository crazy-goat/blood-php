<?php
// Problems in operators, comparisons and casts, child classes, and the memory.
require __DIR__ . '/rss.php';
use Types\{Amount, Odd, OddChild, Total};
function check(mixed $got, mixed $want, string $what): void { if ($got !== $want) { echo "FAIL $what\ngot:  "; var_dump($got); echo 'want: '; var_dump($want); exit(1); } }
function error(Closure $run): string { try { $run(); } catch (Throwable $e) { return get_class($e) . ': ' . $e->getMessage(); } return 'no error'; }

// Errors and traps.
$all = ['+' => fn($o) => $o + 1, '1 +' => fn($o) => 1 + $o, '+=' => function ($o) { $o += 1; }, '~' => fn($o) => ~$o, '++' => function ($o) { $o++; }, '==' => fn($o) => $o == 1, '<' => fn($o) => 1 < $o, 'int' => fn($o) => (int) $o, 'float' => fn($o) => (float) $o, 'bool' => fn($o) => (bool) $o, 'if' => function ($o) { if ($o) echo 'x'; }, 'string' => fn($o) => (string) $o, 'text' => fn($o) => "a $o", 'number' => fn($o) => $o == 'a'];
foreach ($all as $name => $run) {
    check(error(fn() => $run(new Odd('error'))), 'Error: refused', "error in $name");
    check((bool) preg_match('/^Error: Types\\\\Odd::\{(operator|compare|cast)\}\(\): Blood trap: assertion_failed in php:/', error(fn() => $run(new Odd('class')))), true, "no called class in $name");
    $got = error(fn() => $run(new Odd('trap'))); check((bool) preg_match('/^Error: Types\\\\Odd::\{(operator|compare|cast)\}\(\): Blood trap: assertion_failed in types:types.odd_result at /', $got), true, "trap in $name: $got");
    check(error(fn() => $run(new Odd(fn() => throw new LogicException('from PHP')))), 'LogicException: from PHP', "PHP exception in $name");
}
// The exception stops the code at once.
$after = false; try { $x = new Odd('error') + 1; $after = true; } catch (Error) {} check($after, false, 'code after an exception');
$a = $keep = new Odd('error'); try { $a += 1; } catch (Error) {} check($a, $keep, '+= keeps the value after an exception');
$f = function () { try { return new Odd('error') . 'a'; } finally { $GLOBALS['done'] = true; } }; check([error($f), $done], ['Error: refused', true], 'finally');
// Wrong types.
$wrong = 'Error: Types\Odd::{cast}(): The extension returned a value of a wrong type';
foreach (['int' => 'name', 'float' => 'int', 'bool' => 'int', 'string' => 'int'] as $to => $mode) check(error(fn() => $all[$to](new Odd($mode))), $wrong, "wrong type for $to");
check([new Odd('int') + 1, new Odd('name') . '', (string) new Odd('name'), (int) new Odd('int')], [5, 'odd', 'odd', 5], 'results');
// The JIT compiler of PHP expects these types, so the library checks them.
$bad = 'Error: Types\Odd::{operator}(): The extension returned a value of a wrong type';
$give = fn($v) => new Odd(fn() => $v);
$ops = ['+' => fn($a, $b) => $a + $b, '-' => fn($a, $b) => $b - $a, '*' => fn($a, $b) => $a * $b, '/' => fn($a, $b) => $a / $b, '**' => fn($a, $b) => $a ** $b, '%' => fn($a, $b) => $a % $b, '<<' => fn($a, $b) => $a << $b, '>>' => fn($a, $b) => $a >> $b, '|' => fn($a, $b) => $a | $b, '&' => fn($a, $b) => $a & $b, '^' => fn($a, $b) => $a ^ $b, '.' => fn($a, $b) => $a . $b, '~' => fn($a, $b) => ~$a, 'xor' => fn($a, $b) => $a xor $b, '+=' => function ($a, $b) { $a += $b; return $a; }, '++' => function ($a, $b) { $a++; return $a; }, '--' => function ($a, $b) { return --$a; }];
$types = ['int' => 3, 'float' => 2.5, 'false' => false, 'true' => true, 'null' => null, 'string' => 'text', 'array' => [1]];
$allowed = ['.' => 'string', '~' => 'int', 'xor' => 'false true', '++' => '', '--' => ''] + array_fill_keys(['%', '<<', '>>', '|', '&', '^'], 'int false') + array_fill_keys(['+', '-', '*', '/', '**', '+='], 'int float false');
foreach ($ops as $op => $run) foreach ($types as $type => $value) foreach ([7, 1.5, 'x', [2]] as $other) {
    $good = in_array($type, explode(' ', $allowed[$op])) && !($type === 'int' && $other === 1.5 && str_contains('+-**/+=', $op));
    $got = null; $error = error(function () use (&$got, $run, $give, $value, $other) { $got = $run($give($value), $other); });
    check([$error, $got], $good ? ['no error', $value] : [$bad, null], "$op gives $type with " . json_encode($other));
}
check(error(function () use ($give) { $a = $give(3); $a += 1; }), $bad, '+= 1 is the same as ++');
foreach ($ops as $op => $run) if ($op !== '.' && $op !== 'xor') {
    check(get_class($run(new Odd(fn() => new ArrayObject), 7)), 'ArrayObject', "$op gives a new object");
    $kept = new ArrayObject; check(error(fn() => $run($give($kept), 7)), 'Error: Types\Odd::{operator}(): The result must be a new object', "$op gives an old object"); check($kept->count(), 0, 'the old object');
}
check(error(fn() => (new Odd(fn() => true)) == 1), 'Error: Types\Odd::{compare}(): The extension returned a value of a wrong type', 'a failed comparison without an error');
// No result: as without the code.
set_error_handler(function ($k, $m) { $GLOBALS['warning'] = $m; return true; });
check(error(fn() => new Odd('none') + 1), 'TypeError: Unsupported operand types: Types\Odd + int', 'no operator');
check(error(fn() => (string) new Odd('none')), 'Error: Object of class Types\Odd could not be converted to string', 'no string');
check([(int) new Odd('none'), $warning, (bool) new Odd('none')], [1, 'Object of class Types\Odd could not be converted to int', true], 'no int');
restore_error_handler();

// The code gets the operands and can call PHP with them.
$got = null; $o = new Odd(function (...$v) use (&$got) { $got = $v; gc_collect_cycles(); return 6; });
check([$o + [1, 'k' => [2]], $got], [6, [$o, [1, 'k' => [2]]]], 'right operand'); check(['1.5' - $o, $got], [6, ['1.5', $o]], 'left operand'); check([~$o, $got], [6, [$o, null]], 'one operand');
$o = new Odd(fn() => (string) (new Amount(1) + 2)); check($o . 'x', '#3', 'operator in an operator');
$o = new Odd(fn($l) => count(debug_backtrace())); check($o + 1 > 1, true, 'backtrace');
$trace = null; $o = new Odd(function () use (&$trace) { $trace = array_map(fn($f) => ($f['class'] ?? '') . '|' . $f['function'], debug_backtrace()); return 1; }); $o + 1;
check(in_array('Types\Odd|{operator}', $trace), true, 'name in the backtrace');
$fiber = new Fiber(fn() => new Odd(fn() => Fiber::suspend('in')) + 1); check(error(fn() => $fiber->start()), 'FiberError: Cannot switch fibers in current execution context', 'fiber');
$loop = new Odd(function () { $GLOBALS['loop'] = null; return 9; }); check([$loop + 1, $loop], [9, null], 'the operand goes away');
// The operand goes away, and the code gives no result. Then PHP continues with the operand from before.
// A read of $GLOBALS['g'] gives PHP a copy, and then the object does not go away. So this is a real variable.
$gone = ['==' => function () { global $g; return $g == 1; }, '<' => function () { global $g; return $g < 1; }, '1 <' => function () { global $g; return 1 < $g; }, '== object' => function () { global $g; return $g == new Amount(1); }, 'sort' => function () { $l = [&$GLOBALS['g'], 1]; sort($l); }, 'int' => function () { global $g; return (int) $g; }, 'float' => function () { global $g; return (float) $g; }, 'bool' => function () { global $g; return (bool) $g; }, 'string' => function () { global $g; return (string) $g; }, '+' => function () { global $g; return $g + 1; }, '1 +' => function () { global $g; return 1 + $g; }, '+=' => function () { $GLOBALS['g'] += 1; }, '~' => function () { global $g; return ~$g; }, 'both' => function () { global $g; return $g + new Amount(1); }, '.' => function () { global $g; return $g . 'a'; }, '++' => function () { global $g; $g++; }, '-- before' => function () { global $g; --$g; }, 'property ++' => function () { global $g; $o = new stdClass; $o->p = &$g; $o->p++; }, 'text' => function () { global $g; return "a $g"; }, 'settype' => function () { global $g; settype($g, 'string'); }];
set_error_handler(fn() => true);
foreach ($gone as $name => $run) foreach ([null, 7, 'text', [1]] as $new) foreach ([false, true] as $keep) {
    // PHP itself uses the variable after a cast without a result. An extension in C has the same limit.
    $cast = in_array($name, ['int', 'float', 'string', 'text', 'settype']); if ($cast && $keep) continue;
    $other = null; $g = new Odd(function () use ($new, $keep) { if ($keep) $GLOBALS['other'] = $GLOBALS['g']; $GLOBALS['g'] = $new; gc_collect_cycles(); return 'no result'; });
    $message = error($run);
    // With opcache.jit=function, PHP uses the operator "." for "a $g" and not the cast. Then there is no problem.
    if ($name === 'text' && $message === 'no error' && function_exists('opcache_get_status') && (opcache_get_status()['jit']['on'] ?? false)) continue;
    if ($cast) check($message, 'Error: The object of the class Types\Odd went away during its conversion', "$name with an operand that goes away");
    if (str_contains($name, '++') || str_contains($name, '--')) check($message, 'Error: The object went away during its operator', "$name with an operand that goes away");
}
restore_error_handler();
check(array_filter((new ReflectionClass(Odd::class))->getMethods(), fn($m) => $m->name[0] === '{'), [], 'no methods in reflection');
check(is_callable([Odd::class, '{operator}']), false, 'not callable');

// Child classes.
class Child extends Odd {} check([new Child('int') + 1, (new Child('name')) . ''], [5, 'odd'], 'child in PHP');
$c = new OddChild('', 4); check([$c == new OddChild('', 9), $c == 5, $c->number()], [true, true, 4], 'child with its own compare');
$c = new OddChild('x', 4); $c->what = 'int'; check([$c + 1, (int) $c, $c->number()], [5, 5, 4], 'operators of the parent');
check(error(fn() => clone $c), 'Error: Trying to clone an uncloneable object of class Types\OddChild', 'clone of a child with a value');
$copy = clone new Odd('int'); check($copy + 1, 5, 'clone without a value');
check(unserialize(serialize(new Odd('int'))) + 1, 5, 'serialize without a value');
class Sum extends Total { public int $more = 1; }
$t = new Total(4) + new Sum(5); $t += 1; $u = clone $t; $u += 1; check([$t->number(), $u->number(), get_class($t)], [10, 11, 'Types\Total'], 'Blood value with operators');
check(error(fn() => $t - 1), 'TypeError: Unsupported operand types: Types\Total - int', 'other operator');
check(error(fn() => (new ReflectionClass(Total::class))->newInstanceWithoutConstructor() + 1), 'Error: The object has no native value', 'operator without a value');
// Two classes: the left one gives no result, then PHP asks the right one.
check(error(fn() => new Amount(1) + new Odd('none')), 'TypeError: Unsupported operand types: Types\Amount + Types\Odd', 'two classes');
check(new Amount(1) + new Odd('int'), 5, 'the right class');

// The destructor of the operand throws after the code gave a result.
class Leaving extends Odd { public function __destruct() { throw new LogicException('destructor'); } }
class LeavingText extends Leaving { public function __toString(): string { return str_repeat('y', 1000); } }
$leaving = function (string $class, mixed $value, Closure $run) { global $g; $g = new $class(function () use ($value) { $GLOBALS['g'] = null; return is_callable($value) ? $value() : $value; }); return error($run); };
$leave = [
    'text' => fn() => $leaving(Leaving::class, fn() => str_repeat('x', 1000) . rand(), function () { global $g; return $g . 'a'; }),
    'text in place' => fn() => $leaving(Leaving::class, fn() => str_repeat('x', 1000) . rand(), function () { global $g; $g .= 'a'; }),
    'object' => fn() => $leaving(Leaving::class, fn() => new ArrayObject, function () { global $g; return $g + 1; }),
    'cast' => fn() => $leaving(Leaving::class, fn() => str_repeat('x', 1000) . rand(), function () { global $g; return (string) $g; }),
    '__toString' => fn() => $leaving(LeavingText::class, 'no result', function () { global $g; return (string) $g; }),
];
foreach ($leave as $name => $run) check($run(), 'LogicException: destructor', "destructor: $name");

// Memory.
$long = str_repeat('x', 1000);
$cases = [
    'operator' => function () { $a = new Amount(1); $a += 2; $a .= 5; },
    'operands' => function () use ($long) { (new Odd('name')) . [$long . rand()][0]; (new Odd('int')) + [$long . rand()]; },
    'error' => function () { try { new Odd('error') + 1; } catch (Error) {} },
    'wrong type' => function () use ($long) { try { new Odd(fn() => $long . rand()) + 1; } catch (Error) {} },
    'old object' => function () use ($long) { $o = new ArrayObject([$long . rand()]); try { new Odd(fn() => $o) + 1; } catch (Error) {} },
    'compare' => function () { new Amount(1) == new Amount(2); new Amount(1) < 'abc'; },
    'cast' => function () { (string) new Amount(5); (int) new Amount(5); try { (string) new Odd('error'); } catch (Error) {} },
    'value' => function () { $t = new Total(1); $t += 1; },
] + $leave;
foreach ($cases as $name => $run) {
    for ($i = 0; $i < 3000; $i++) $run();
    $rss = rss(); $memory = memory_get_usage();
    for ($i = 0; $i < 30000; $i++) $run();
    $memory = memory_get_usage() - $memory; $rss = rss() - $rss;
    check($memory < 100 && $rss < 1500, true, "$name: $memory bytes, RSS $rss KB");
}
echo "handlers OK\n";
