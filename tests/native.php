<?php
// Blood values in objects. Each value has 100 KB that are not zero, so a leak is visible in the memory of the process.
require_once __DIR__ . '/child.php';
require __DIR__ . '/rss.php';
use Types\{Document, Report, Buffer, Number, NoNative};
function check(mixed $got, mixed $want, string $what): void { if ($got !== $want) { echo "FAIL $what\ngot:  "; var_dump($got); echo 'want: '; var_dump($want); exit(1); } }
function error(Closure $run): string { try { $run(); } catch (Throwable $e) { return get_class($e) . ': ' . $e->getMessage(); } return 'no error'; }
function starts(Closure $run, string $want, string $what): void { $got = error($run); check(str_starts_with($got, $want), true, "$what: $got"); }

$d = new Document('a b');
check([$d->push('c'), $d->push('d'), $d->text(), $d->id()], [3, 4, 'a b c d', 7], 'the value stays');
$e = new Document('x'); check([$e->text(), $d->text()], ['x', 'a b c d'], 'each object has its own');
check([$e->add($d), $e->text(), $d->text()], [1, 'x a b c d', 'a b c d'], 'two objects');
check([Document::make('m n')->text(), Types\count_words($d)], ['m n', 4], 'static method and function');
check([Types\fill_document($d, 'new'), $d->text()], [true, 'new'], 'a function sets the value');
$d->__construct('second time'); check($d->text(), 'second time', 'second constructor call');
$d->id = 9; check([$d->id(), $d->text()], [9, 'second time'], 'property');
check(print_r($d, true), "Types\\Document Object\n(\n    [id] => 9\n)\n", 'print_r');

// Objects without a value.
$no = 'Error: Types\Document::text(): The object has no native value, because no constructor set it';
$empty = (new ReflectionClass(Document::class))->newInstanceWithoutConstructor();
check([error(fn() => $empty->text()), error(fn() => (new Document('', 'nothing'))->text())], [$no, $no], 'no constructor');
check(error(fn() => Types\count_words($empty)), 'Error: The object has no native value', 'no value in a function');
check(error(fn() => Types\count_words(new stdClass)), 'Error: The object has no native value', 'other class');
check(error(fn() => Types\count_words(new ArrayObject)), 'Error: The object has no native value', 'other internal class');
check(error(fn() => Types\count_words(new Number(1))), 'Error: The native value of the object has a different type', 'other type');
check(error(fn() => Types\fill_document(new Number(1), 'a')), 'Error: The native value of the object has a different type', 'set other type');
check(error(fn() => Types\fill_document(new stdClass, 'a')), 'Error: The class of the object has no native value', 'set in other class');
check([Types\fill_document($empty, 'now it has one'), $empty->text()], [true, 'now it has one'], 'value without a constructor');
starts(fn() => (new Number(3))->wrong(), 'Error: Types\Number::wrong(): Blood trap', 'wrong type in a method');
starts(fn() => (new NoNative)->set(), 'Error: Types\NoNative::set(): Blood trap', 'class without c.native');
check((new Number(5))->get(), 5, 'other struct');

// Errors in the constructor.
check(error(fn() => new Document('a', 'error')), 'Error: refused', 'error in the constructor');
starts(fn() => new Document('a', 'trap'), 'Error: Types\Document::__construct(): Blood trap', 'trap in the constructor');
$seen = null; $GLOBALS['seen'] = &$seen;
function during_constructor(Document $d) { $GLOBALS['seen'] = $d->text(); throw new LogicException('from PHP'); }
check([error(fn() => new Document('p q', 'during_constructor')), $seen], ['LogicException: from PHP', 'p q'], 'PHP code during the constructor');

// PHP code while a method uses the value.
$log = []; check([$e->each(function ($w) use (&$log) { $log[] = $w; }), $log], [7, ['x', 'a', 'b', 'c', 'd']], 'callback');
check(error(fn() => $e->each(fn() => throw new LogicException('stop'))), 'LogicException: stop', 'exception in a callback');
starts(fn() => $e->each(fn() => $e->text()), 'Error: Types\Document::text(): Blood trap', 'second use');
check(error(fn() => $e->each(fn() => Types\count_words($e))), 'Error: A different call uses the native value of the object', 'second use in a function');
check(error(fn() => $e->add($e)), 'Error: A different call uses the native value of the object', 'the same object two times');
check([$e->text(), $e->each(fn() => $e->id())], ['x a b c d', 7], 'the value is still there');
$run = function () { $d = new Document('1 2 3'); $d->each(function ($w) { Fiber::suspend($w); }); return $d->text(); };
$fibers = [new Fiber($run), new Fiber($run)]; $order = [];
foreach ($fibers as $f) $order[] = $f->start();
for ($i = 0; $i < 3; $i++) foreach ($fibers as $f) $order[] = $f->resume();
check([$order, $fibers[0]->getReturn(), $fibers[1]->getReturn()], [['1', '1', '2', '2', '3', '3', null, null], '1 2 3', '1 2 3'], 'fibers');
$f = new Fiber($run); $f->start(); unset($f); gc_collect_cycles();
// The object goes away while a method uses it.
$t = new Document('t u'); check([$t->each(function () { $GLOBALS['t'] = null; gc_collect_cycles(); }), $t], [7, null], 'unset in a callback');

// After a trap, the object has lost its value, but nothing crashes.
$lost = new Document('a'); starts(fn() => $lost->trap(), 'Error: Types\Document::trap(): Blood trap: assertion_failed in types:types', 'trap');
starts(fn() => $lost->__construct("b"), "Error: Types\\Document::__construct(): Blood trap", "a new value after a trap"); starts(fn() => $lost->text(), 'Error: Types\Document::text(): Blood trap', 'after a trap'); check($lost->id(), 7, 'the properties are still there'); unset($lost);

// Clone.
$uncloneable = 'Error: Trying to clone an uncloneable object of class ';
check([error(fn() => clone $d), error(fn() => clone new Report('a'))], [$uncloneable . 'Types\Document', $uncloneable . 'Types\Report'], 'clone is not possible');
check([(new ReflectionClass(Document::class))->isCloneable(), (new ReflectionClass(Buffer::class))->isCloneable()], [false, true], 'isCloneable');
$b = new Buffer('a b'); $b->extra = new ArrayObject([1]);
$c = clone $b; $c->push('c'); check([$b->text(), $c->text(), $b->extra === $c->extra, $b == $c], ['a b', 'a b c', true, true], 'clone');
$empty = (new ReflectionClass(Buffer::class))->newInstanceWithoutConstructor();
check(error(fn() => (clone $empty)->text()), 'Error: Types\Buffer::text(): The object has no native value, because no constructor set it', 'clone without a value');
check(error(fn() => $b->during(fn() => clone $b)), 'Error: Cannot clone Types\Buffer: A different call uses the native value of the object', 'clone during a use');
foreach (['trap', 'php'] as $mode) starts(fn() => clone new Buffer($mode), 'Error: Cannot clone Types\Buffer: Blood trap: assertion_failed', "clone with $mode");
// The documentation says that the old object loses its value after a trap in the clone code. It must not crash.
$b2 = new Buffer('trap'); error(fn() => clone $b2);
check(error(fn() => clone $b2), 'Error: Cannot clone Types\Buffer: A different call uses the native value of the object', 'second clone after a trap');
starts(fn() => $b2->text(), 'Error: Types\Buffer::text(): Blood trap', 'the old object after a trap in clone'); unset($b2);
class Watched extends Buffer {
    public array $log = [];
    public function __clone() { $this->log[] = 'clone ' . $this->text(); $this->push('after'); }
    public function __destruct() { $GLOBALS['ends'][] = get_class($this); }
    public function __get($name) { return "magic $name"; }
}
$ends = []; $w = new Watched('w'); $v = clone $w;
check([$w->log, $v->log, $w->text(), $v->text(), $w->none], [[], ['clone w'], 'w', 'w after', 'magic none'], '__clone in a child class');
unset($w, $v); check($ends, ['Watched', 'Watched'], 'destructors');
starts(fn() => clone new Watched('trap'), 'Error: Cannot clone Watched: Blood trap', 'clone of a child class'); check(count($ends), 3, 'no destructor for the incomplete copy');
if (PHP_VERSION_ID >= 80500) {
    $c = eval('return clone($b, ["extra" => 5]);'); $c->push('z'); check([$c->extra, $c->text(), $b->text()], [5, 'a b z', 'a b'], 'clone with');
}

// Serialize.
$not = "Exception: Serialization of 'Types\Document' is not allowed";
check([error(fn() => serialize($d)), error(fn() => serialize(new Report('a')))], [$not, "Exception: Serialization of 'Types\Report' is not allowed"], 'serialize is not possible');
check(error(fn() => unserialize('O:14:"Types\Document":0:{}')), "Exception: Unserialization of 'Types\Document' is not allowed", 'unserialize');
$c = unserialize(serialize($b)); $c->push('s'); check([$c->text(), $b->text()], ['a b s', 'a b'], 'own serialize methods');
check(error(fn() => unserialize('O:12:"Types\Buffer":0:{}')), 'Error: no text', 'bad data');

// Child classes.
$r = new Report('r s'); check([$r->text(), $r->title(), $r->words_here(), $r->push('t'), $r->id(), Types\count_words($r)], ['r s', 'none', 2, 3, 7, 3], 'child in Blood');
class Child extends Report {
    public array $more = [1, 2]; public ?Child $me = null; public mixed $x = 'x';
    public function __construct(bool $call = true) { if ($call) parent::__construct('from child'); }
    public function text(): string { return '[' . parent::text() . ']'; }
}
check((new Types\Kid('a b'))->text(), 'a b kid', 'child in Blood that calls the parent constructor');
$k = new Child; check([$k->text(), $k->words_here(), $k->more, $k->x, $k->title()], ['[from child]', 2, [1, 2], 'x', 'none'], 'child in PHP');
check([error(fn() => (new Child(false))->text()), error(fn() => clone $k)], [$no, $uncloneable . 'Child'], 'child without the parent constructor');
$anonymous = new class('one two') extends Document { public int $z = 3; }; check([$anonymous->text(), $anonymous->z], ['one two', 3], 'anonymous class');

// Memory. The value goes away with the object, also with a cycle, an error or a trap in the constructor.
$cases = [
    'new' => function () { new Document('a b'); },
    'constructor in the constructor' => function () { check((new Document('outer', 'again'))->text(), 'outer', 'constructor in the constructor'); },
    'child' => function () { new Child; },
    'cycle' => function () { $a = new Child; $a->me = $a; unset($a); gc_collect_cycles(); },
    'clone' => function () use ($b) { clone $b; },
    'serialize' => function () use ($b) { unserialize(serialize($b)); },
    'error in the constructor' => function () { try { new Document('a', 'error'); } catch (Error) {} },
    'trap in the constructor' => function () { try { new Document('a', 'trap'); } catch (Error) {} },
    'set again' => function () use ($d) { Types\fill_document($d, 'a'); $d->__construct('b'); },
    'use' => function () use ($d) { $d->text(); $d->each(fn() => null); },
];
foreach ($cases as $name => $run) {
    for ($i = 0; $i < 300; $i++) $run();
    $rss = rss(); $memory = memory_get_usage();
    for ($i = 0; $i < 3000; $i++) $run();
    $memory = memory_get_usage() - $memory; $rss = rss() - $rss;
    // A leak of each value would need 300 MB.
    check($memory < 1000 && $rss < 10000, true, "$name: $memory bytes, RSS $rss KB");
}

// The end of a process with live objects.
$run = function (string $code): string {
    exec(escapeshellarg(PHP_BINARY) . ' -n -d display_errors=stderr -d html_errors=0 -d log_errors=0 -d ' . escapeshellarg('extension=' . getenv('EXTENSION')) . script('$d = new Types\Document("a b"); ' . $code) . ' 2>&1', $lines, $status);
    return implode("\n", array_filter($lines, fn($l) => $l !== '')) . "\nstatus $status";
};
check($run('echo $d->text(), "\n"; exit(3);'), "a b\nstatus 3", 'exit');
check($run('$d->each(function () { exit(4); });'), "\nstatus 4", 'exit during a use');
foreach (['$d->each(function () { ini_set("memory_limit", "3M"); str_repeat("x", 9 << 20); });', '$d->me = 1;', 'ini_set("memory_limit", "3M"); str_repeat("x", 9 << 20);', 'eval("class A {} class A {}");'] as $code) {
    $out = $run($code); check([str_contains($out, 'Fatal error'), str_ends_with($out, "\nstatus 255")], [true, true], "$code gives $out");
}
echo "native OK\n";
