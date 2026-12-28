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
check([new Odd('array') + 1, new Odd('null') + 1, new Odd('name') . '', (string) new Odd('name'), (int) new Odd('int')], [[], null, 'odd', 'odd', 5], 'results');
// No result: as without the code.
set_error_handler(function ($k, $m) { $GLOBALS['warning'] = $m; return true; });
check(error(fn() => new Odd('none') + 1), 'TypeError: Unsupported operand types: Types\Odd + int', 'no operator');
check(error(fn() => (string) new Odd('none')), 'Error: Object of class Types\Odd could not be converted to string', 'no string');
check([(int) new Odd('none'), $warning, (bool) new Odd('none')], [1, 'Object of class Types\Odd could not be converted to int', true], 'no int');
restore_error_handler();

// The code gets the operands and can call PHP with them.
$got = null; $o = new Odd(function (...$v) use (&$got) { $got = $v; gc_collect_cycles(); return 'result'; });
check([$o + [1, 'k' => [2]], $got], ['result', [$o, [1, 'k' => [2]]]], 'right operand'); check([1.5 - $o, $got], ['result', [1.5, $o]], 'left operand'); check([~$o, $got], ['result', [$o, null]], 'one operand');
$o = new Odd(fn() => (string) (new Amount(1) + 2)); check($o . 'x', '#3', 'operator in an operator');
$o = new Odd(fn($l) => count(debug_backtrace())); check($o + 1 > 1, true, 'backtrace');
$trace = null; $o = new Odd(function () use (&$trace) { $trace = array_map(fn($f) => ($f['class'] ?? '') . '|' . $f['function'], debug_backtrace()); return 1; }); $o + 1;
check(in_array('Types\Odd|{operator}', $trace), true, 'name in the backtrace');
$fiber = new Fiber(function () { return new Odd(fn() => Fiber::suspend('in')) + 1; }); check([$fiber->start(), $fiber->resume('back'), $fiber->getReturn()], ['in', null, 'back'], 'fiber');
$loop = new Odd(function () { $GLOBALS['loop'] = null; return 'gone'; }); check([$loop + 1, $loop], ['gone', null], 'the operand goes away');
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

// Memory.
$long = str_repeat('x', 1000);
$cases = [
    'operator' => function () { $a = new Amount(1); $a += 2; $a .= 5; },
    'operands' => function () use ($long) { (new Odd('name')) . [$long . rand()][0]; (new Odd('name')) + [$long . rand()]; },
    'error' => function () { try { new Odd('error') + 1; } catch (Error) {} },
    'compare' => function () { new Amount(1) == new Amount(2); new Amount(1) < 'abc'; },
    'cast' => function () { (string) new Amount(5); (int) new Amount(5); try { (string) new Odd('error'); } catch (Error) {} },
    'value' => function () { $t = new Total(1); $t += 1; },
];
foreach ($cases as $name => $run) {
    for ($i = 0; $i < 3000; $i++) $run();
    $rss = rss(); $memory = memory_get_usage();
    for ($i = 0; $i < 30000; $i++) $run();
    $memory = memory_get_usage() - $memory; $rss = rss() - $rss;
    check($memory < 100 && $rss < 1500, true, "$name: $memory bytes, RSS $rss KB");
}
echo "handlers OK\n";
