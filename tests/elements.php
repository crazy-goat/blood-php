<?php
// $object[$key] and foreach for a class of the extension, compared with the same class in PHP.
require __DIR__ . '/rss.php';
use Types\{Rows, RowsChild, RowsOther, Doubles};
function check(mixed $got, mixed $want, string $what): void { if ($got !== $want) { echo "FAIL $what\ngot:  "; var_dump($got); echo 'want: '; var_dump($want); exit(1); } }
function error(Closure $run): string { try { $run(); } catch (Throwable $e) { return get_class($e) . ': ' . $e->getMessage(); } return 'no error'; }

class PhpRows implements ArrayAccess, IteratorAggregate {
    public function __construct(public array $items = [], public mixed $hook = null) {}
    private function hook(string $what, mixed $key): void { if ($this->hook !== null) ($this->hook)($what, $key); }
    public function offsetExists(mixed $offset): bool { $this->hook('has', $offset); return array_key_exists($offset ?? '', $this->items); }
    public function offsetGet(mixed $offset): mixed {
        $this->hook('get', $offset);
        if ($offset === 'refused') throw new Error('refused');
        if (!array_key_exists($offset ?? '', $this->items)) { trigger_error('no element', E_USER_WARNING); return null; }
        return $this->items[$offset];
    }
    public function offsetSet(mixed $offset, mixed $value): void {
        $this->hook('set', $offset);
        if ($offset === null) $this->items[] = $value; elseif (is_int($offset) || is_string($offset)) $this->items[$offset] = $value; else throw new TypeError('wrong key');
    }
    public function offsetUnset(mixed $offset): void { $this->hook('unset', $offset); unset($this->items[$offset]); }
    public function getIterator(): Iterator { yield from $this->items; }
}

// Each use of an element. The result, the calls and the warnings must be the same.
$uses = [
    'read' => fn($o) => [$o[1], $o['a'], $o['none']],
    'variable key' => function ($o) { $k = 'a'; $r = &$k; return [$o[$k], $o[$r]]; },
    'isset' => fn($o) => [isset($o[1]), isset($o['none']), isset($o['null']), isset($o[null])],
    'empty' => fn($o) => [empty($o[1]), empty($o['none']), empty($o['null']), empty($o['zero']), empty($o['list'])],
    '??' => fn($o) => [$o[1] ?? 'x', $o['none'] ?? 'x', $o['null'] ?? 'x', $o['list'][1] ?? 'x', $o['none']['deep'] ?? 'x', isset($o['list'][0]), isset($o['list'][9])],
    'set' => function ($o) { $x = ($o['b'] = 5); $o[7] = [1, [2]]; $o['a'] = null; $o['o'] = $v = new stdClass; return [$x, $o->items['o'] === $v, array_keys($o->items)]; },
    'push' => function ($o) { $o[] = 1; $o[] = 2; return $o->items; },
    'unset' => function ($o) { unset($o[1], $o['none']); return $o->items; },
    '+=' => function ($o) { $o[1] .= 'x'; $o['zero'] += 5; return [$o[1], $o['zero']]; },
    '??=' => function ($o) { $o['n'] ??= 4; $o[1] ??= 5; return $o->items; },
    '++' => function ($o) { $o['zero']++; return $o->items; },
    'deep write' => function ($o) { $o['list'][] = 9; return $o->items; },
    'deep unset' => function ($o) { unset($o['list'][0]); return $o->items; },
    'object in an element' => function ($o) { $o['p'] = new PhpRows([1, 2]); $o['p'][] = 3; return [$o['p']->items, $o['p'][0]]; },
    'list' => function ($o) { [1 => $x, 'list' => [, $y]] = $o; return [$x, $y]; },
    'by reference' => function ($o) { $f = function (&$v) { $v = 1; }; $f($o['list']); return $o->items; },
    'wrong key' => function ($o) { $o[1.5] = 1; },
    'refused' => fn($o) => $o['refused'],
    'refused ??' => fn($o) => [$o['refused'] ?? 'x'],
    'in an expression' => fn($o) => [$o[1] . $o['a'], "text $o[a] {$o['list'][0]}", -$o['zero'], [...$o['list']]],
    'foreach' => function ($o) { $r = []; foreach ($o as $k => $v) $r[] = [$k, $v]; foreach ($o as $v) $r[] = $v; return $r; },
    'two loops' => function ($o) { $r = []; foreach ($o as $k => $a) foreach ($o as $l => $b) { $r[] = "$k$l"; if ($l === 'a') continue 2; } return $r; },
    'break' => function ($o) { foreach ($o as $k => $v) break; return [$k, $v]; },
    'functions' => fn($o) => [iterator_to_array($o), iterator_count($o), iterator_apply($o, fn() => true)],
    'spread' => fn($o) => [[...$o], (fn(...$a) => $a)(...$o)],
    'yield from' => fn($o) => iterator_to_array((function () use ($o) { yield from $o; })()),
    'SPL' => fn($o) => [iterator_to_array(new IteratorIterator($o)), iterator_to_array(new LimitIterator(new IteratorIterator($o), 1, 2)), iterator_to_array(new CachingIterator(new IteratorIterator($o), CachingIterator::FULL_CACHE))],
    'change in the loop' => function ($o) { $r = []; foreach ($o as $k => &$v) $r[] = $k; return $r; },
    'getIterator' => function ($o) { $i = $o->getIterator(); $r = []; while ($i->valid()) { $r[] = [$i->key(), $i->current(), $i->current()]; $i->next(); } $i->next(); $i->next(); return [$r, $i->valid(), $i->key(), $i->current(), $i instanceof Iterator]; },
    'interfaces' => fn($o) => [$o instanceof ArrayAccess, $o instanceof Traversable, is_iterable($o), is_array($o), (new ReflectionClass($o))->isIterable()],
    'methods' => fn($o) => [$o->offsetGet(1), $o->offsetExists('none'), $o->offsetSet('q', 1), $o->offsetUnset('a'), $o->items],
];
$items = [1 => 'one', 'a' => 'A', 'null' => null, 'zero' => 0, 'list' => [3, 4]];
$use = function (string $class, Closure $run) use ($items): array {
    $calls = [];
    set_error_handler(function (int $kind, string $text) use (&$calls, $class) { $calls[] = str_replace(["Types\\Rows::{element}(): ", $class], ['', 'CLASS'], $text); return true; });
    $o = new $class($items, function ($what, $key) use (&$calls) { if ($what !== 'step') $calls[] = [$what, $key]; });
    $out = null; $error = error(function () use ($run, $o, &$out) { $out = $run($o); });
    restore_error_handler();
    return [$out, $error, $calls];
};
class PhpChild extends Rows {}
for ($i = 0; $i < 4; $i++) foreach ($uses as $name => $run) {
    $want = $use('PhpRows', $run);
    // A generator gives the value by reference if the function has &.
    if ($name === 'change in the loop') $want = [null, 'Error: An iterator cannot be used with foreach by reference', []];
    foreach ([Rows::class, 'PhpChild'] as $class) check(serialize($use($class, $run)), serialize($want), "$class: $name");
}

// A child class in PHP code has its own methods.
class OwnGet extends Rows { public function offsetGet(mixed $offset): mixed { return 'own ' . ($offset === 'up' ? parent::offsetGet(1) : ''); } }
class OwnExists extends Rows { public function offsetExists(mixed $offset): bool { return $offset === 'yes'; } }
class OwnSet extends Rows { public function offsetSet(mixed $offset, mixed $value): void { parent::offsetSet($offset, [$value]); } }
class OwnUnset extends Rows { public function offsetUnset(mixed $offset): void { $this->items = []; } }
class OwnIterator extends Rows { public function getIterator(): Iterator { yield 'first' => 0; yield from parent::getIterator(); } }
class GrandChild extends OwnGet {}
foreach ([OwnGet::class, GrandChild::class] as $class) { $o = new $class($items); check([$o[5], $o['up'], isset($o[1]), $o[1] ?? 0, $o['none'] ?? 0, empty($o['null'])], ['own ', 'own one', true, 'own ', 0, false], $class); }
$o = new OwnExists(['yes' => 1, 'no' => 2]); check([isset($o['yes']), isset($o['no']), $o['no'] ?? 0, $o['yes'] ?? 0, $o['no'], empty($o['yes'])], [true, false, 0, 1, 2, false], 'own offsetExists');
$o = new OwnSet; $o[] = 1; $o['k'] = 2; check($o->items, [[1], 'k' => [2]], 'own offsetSet');
$o = new OwnUnset($items); unset($o[1]); check($o->items, [], 'own offsetUnset');
$o = new OwnIterator([4]); $r = []; foreach ($o as $k => $v) $r[] = "$k=$v"; check($r, ['first=0', '0=4'], 'own getIterator');
// A child class in Blood.
$o = new RowsChild([5]); $r = []; foreach ($o as $k => $v) $r[] = [$k, $v]; check([$r, isset($o[9]), $o[0]], [[[null, 1], [null, 2]], true, 5], 'child in Blood');
check([iterator_to_array(new RowsOther([5])), (new RowsOther([5]))[0]], [[], 5], 'child in Blood with getIterator');
$o = new class([6]) extends RowsChild {}; $r = []; foreach ($o as $v) $r[] = $v; check([$r, isset($o[9]), $o[0]], [[1, 2], true, 6], 'anonymous child of a child');
// `parent::getIterator()` uses the steps of that class, and not the ones of the class of the object.
class UpIterator extends RowsChild { public function getIterator(): Iterator { return Rows::getIterator(); } public function middle(): Iterator { return parent::getIterator(); } }
$o = new UpIterator([7, 8, 9]); check([iterator_to_array($o), iterator_to_array($o->middle(), false)], [[7, 8, 9], [1, 2]], 'getIterator of a parent');
$o = new Types\RowsParent([7, 8]); check([iterator_to_array($o), iterator_to_array($o->parentIterator()), iterator_to_array((new ReflectionMethod(Rows::class, 'getIterator'))->invoke($o))], [[], [7, 8], [7, 8]], 'getIterator of a parent in Blood');

// A reference from the code of the class.
$o = new Rows([1]); $o['all'][] = 2; $o['all']['x']['y'] = 3; $copy = $o['all']; $copy[] = 4; check($o->items, [1, 2, 'x' => ['y' => 3]], 'reference');
$r = &$o['all']; $r = [0]; check($o->items, [0], 'variable with the reference'); unset($r); check([$o['all'] ?? 1, $o->offsetGet('all')], [1, [0]], 'reference for a read');

// Errors and traps.
$o = new Rows(['refused' => 1]);
check(error(function () use ($o) { foreach ($o as $v) echo 'x'; }), 'Error: refused', 'error in a step');
check(error(fn() => $o->getIterator()->current()), 'Error: refused', 'error in getIterator');
check(error(function () { foreach (new Rows(['no error' => 1]) as $v) echo 'x'; }), 'Error: The value in Failed is not an error', 'no error in Failed');
check((bool) preg_match('/^Error: Types\\\\Rows::\{iterate\}\(\): Blood trap: assertion_failed in types:/', $got = error(function () { foreach (new Rows([1, 'trap' => 1]) as $v); })), true, "trap in a step: $got");
check((bool) preg_match('/^Error: Types\\\\Rows::\{element\}\(\): Blood trap: assertion_failed in types:/', $got = error(fn() => $o['trap'])), true, "trap in an element: $got");
check(error(fn() => isset($o['wrong'])), 'Error: Types\Rows::{element}(): The extension returned a value of a wrong type', 'wrong type for isset');
check(error(function () use ($o) { $o['wrong'] = 1; }), 'Error: Types\Rows::{element}(): The extension returned a value of a wrong type', 'wrong type for a write');
foreach (['get' => fn($o) => $o[0], 'has' => fn($o) => isset($o[0]), 'set' => function ($o) { $o[0] = 1; }, 'unset' => function ($o) { unset($o[0]); }, 'step' => function ($o) { foreach ($o as $v) echo 'x'; }] as $what => $run) {
    check(error(fn() => $run(new Rows([1], fn($now) => $now === $what ? throw new LogicException($what) : null))), "LogicException: $what", "exception in $what");
}
$o = new Rows([1, 2, 3], function ($what, $key) { if ($what === 'step' && $key === 1) throw new LogicException('later'); });
$r = []; check([error(function () use ($o, &$r) { foreach ($o as $v) $r[] = $v; }), $r], ['LogicException: later', [1]], 'exception in the second step');
check(error(function () { foreach (new Doubles(1) as $k => &$v); }), 'Error: An iterator cannot be used with foreach by reference', 'by reference');
check([error(function () { $d = new Doubles(1); $d[1] = 2; }), (new Doubles(0))[21], iterator_to_array(new Doubles(3))], ['Error: read only', 42, [0, 2, 4]], 'Doubles');
check(error(function () { $i = (new Doubles(2))->getIterator(); $i->next(); $i->rewind(); }), 'no error', 'rewind');

// The code of the class does not run after an exception from an error handler.
set_error_handler(function (int $kind, string $text) { throw new LogicException($text); });
$uses_no = [fn($o) => $o[$no], fn($o) => isset($o[$no]), fn($o) => empty($o[$no]), fn($o) => $o[$no] ?? 1, function ($o) { $o[$no] += 1; }, function ($o) { $o[$no] = 1; }, function ($o) { $o[0] = $no; }, function ($o) { unset($o[$no]); }];
foreach ($uses_no as $i => $run) {
    $got = [];
    foreach ([Rows::class, 'PhpRows'] as $class) { $calls = []; $o = new $class([1], function ($what) use (&$calls) { $calls[] = $what; }); $got[] = [str_replace($class, 'CLASS', error(fn() => $run($o))), $calls]; }
    check($got[0], $got[1], "undefined key $i"); check($got[0][0] === 'no error' || $calls === [], true, "call after an exception $i");
}
// `Doubles` does not call PHP before it uses the key.
check(error(function () { $d = new Doubles(2); return $d[$no]; }), 'LogicException: Undefined variable $no', 'undefined key, Doubles');
restore_error_handler();

// The value can be the object, and the key can have each type.
$o = new Rows(['self' => 1]); foreach ($o as $k => $v) check([$k, $v], [[], $o], 'object as its own value');
// The object goes away while the class uses it.
$o = new Rows([1, 2], function () { unset($GLOBALS['o']); }); check([$o[0], isset($o)], [1, false], 'the object goes away in a read');
$o = new Rows([1, 2], function () { unset($GLOBALS['o']); }); check([$o[1] ?? 0, isset($o)], [2, false], 'the object goes away in ??');
$o = new Rows([1, 2], function () { unset($GLOBALS['o']); }); check(empty($o[1]), false, 'the object goes away in empty');
$o = new Rows([1, 2], function () { unset($GLOBALS['o']); }); $r = []; foreach ($o as $v) $r[] = $v; check($r, [1, 2], 'the object goes away in foreach');
// The same iterator in its own step.
$deep = 0; $i = (new Rows([1, 2, 3], function ($what, $key) use (&$i, &$deep) { if ($key === 1 && $deep++ === 0) $i->next(); }))->getIterator(); $r = []; foreach ($i as $v) { $r[] = $v; if (count($r) > 5) break; } check($r[0], 1, 'iterator in its own step');

// PHP finds a cycle through an iterator. `InternalIterator` of PHP does not show its iterator, so this uses a generator.
gc_collect_cycles(); $o = new Rows(['i' => null]); $seen = WeakReference::create($o);
$i = (function () use (&$o) { $p = $o; unset($o); foreach ((fn() => $p)() as $v) { unset($p); yield $v; } })(); $i->current(); $o->items = ['i' => $i]; unset($i, $o); gc_collect_cycles(); check($seen->get(), null, 'cycle');
$g = (function () { foreach (new Rows([1, 2]) as $v) yield $v; })(); $g->current(); unset($g);

// Memory. With the tracing JIT compiler, PHP 8.6 loses the value after `foreach ($o as $k => $v) break;`, also for its own DatePeriod.
unset($uses['break']);
[$memory, $rss] = growth(function () use ($uses, $use) {
    for ($i = 0; $i < 300; $i++) foreach ($uses as $name => $run) { $use(Rows::class, $run); $use(OwnGet::class, $run); }
}, 2000);
check($memory < 2000 && $rss < 2000, true, "memory: $memory bytes, $rss KB");
echo "elements ok\n";
