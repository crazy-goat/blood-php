<?php
// Compares inheritance and interfaces of an extension with the same code in PHP.
namespace Plain {
    interface HasArea extends \Countable { const UNIT = 'cm'; const SIDES = 0; public function area(): float; public static function make(int $n): static; }
    interface Named { final const NAMED = true; public function name(): string; }
    abstract class Figure implements HasArea, Named, \JsonSerializable {
        const UNIT = 'mm'; protected const LEVEL = 1; private static int $made = 0; protected static array $names = []; private int $id = 1; protected string $name = 'figure';
        public function count(): int { return $this->id; }
        public function name(): string { return $this->name; }
        public function jsonSerialize(): mixed { return ['id' => $this->id, 'area' => $this->area()]; }
        public function set_id(int $id): static { $this->id = $id; return $this; }
    }
    class Box extends Figure {
        const SIDES = 4; const LEVEL = 2; private static string $made = 'box'; public int $side = 2; private string $id = 'own';
        public function area(): float { return $this->side ** 2 + 0.5; }
        public static function make(int $n): static { $o = new self; $o->side = $n; return $o; }
        public function own(): array { return [$this->id, $this->id, self::$made, $this->name]; }
        public function count(): int { return parent::count() + 100; }
        public function rename(string $name): void { $this->id = 'changed'; $this->name = $name; }
    }
    final class BigBox extends Box {}
    interface First { const X = 1; }
    interface Second { const X = 2; const Y = 2; }
    class Base {
        const X = 3; protected const Y = 3; protected int $x = 1; public ?self $link = null; protected \Countable|int|null $either = 5; protected readonly string $once; protected static int $total = 10;
        public function base_x(): int { return $this->x; }
        public function base_set(int $x): void { $this->x = $x; }
        public static function base_total(): int { return self::$total; }
    }
    class Next extends Base implements First, Second {
        const X = 4; const Y = 4; public int $x = 7; public ?\plain\BASE $link = null; protected int|null|\countable $either = null; public readonly string $once; public static int $total = 20;
        public function next_x(): int { return $this->x; }
        public function next_set(int $x): void { $this->x = $x; }
        public function next_read(): int { return $this->x; }
        public function next_change(int $x): int { return $this->x = $x; }
        public function next_ready(): bool { return isset($this->x); }
        public static function next_total(): int { return self::$total; }
    }
    readonly class Fixed { public int $a; public function __construct(int $a) { $this->a = $a; } }
    readonly class FixedChild extends Fixed { public int $b; public function set_b(int $b): void { $this->b = $b; } }
    class Bag implements \IteratorAggregate, \ArrayAccess, \Countable {
        private array $items = [];
        public function getIterator(): \Iterator { return new \ArrayIterator($this->items); }
        public function offsetExists(mixed $offset): bool { return array_key_exists($offset, $this->items); }
        public function offsetGet(mixed $offset): mixed { if (!$this->offsetExists($offset)) throw new \OutOfBoundsException('no such key'); return $this->items[$offset]; }
        public function offsetSet(mixed $offset, mixed $value): void { if ($offset === null) $this->items[] = $value; else $this->items[$offset] = $value; }
        public function offsetUnset(mixed $offset): void { unset($this->items[$offset]); }
        public function count(): int { return count($this->items); }
    }
    class Range implements \Iterator {
        private int $at = 0; private int $to = 0;
        public function __construct(int $to) { $this->to = $to; }
        public function current(): mixed { return $this->at * 10; }
        public function key(): mixed { return $this->at; }
        public function next(): void { $this->at++; }
        public function rewind(): void { $this->at = 0; }
        public function valid(): bool { return $this->at < $this->to; }
    }
    class Items extends \ArrayObject { private string $label = 'items'; public function count(): int { $this->label = 'counted'; return parent::count() * 2; } public function label(): string { return $this->label; } }
    class Anything extends \stdClass { public int $known = 1; }
    class Traced extends \Exception { private string $trace = 'mine'; private ?int $previous = 3; public function mine(): string { return "$this->trace $this->previous"; } }
    function area_of(HasArea $shape): float { return $shape->area(); }
}
namespace {
    function text(mixed $v): string { ob_start(); var_dump($v); return preg_replace('/#\d+/', '#', ob_get_clean()); }
    function run(callable $f, string $space): string {
        try { $r = text($f($space)); } catch (Throwable $e) { $r = get_class($e) . ': ' . preg_replace('/, called in .*/', '', $e->getMessage()); }
        return preg_replace_callback('/string\(\d+\) "([^"]*Plain[^"]*)"/', fn($m) => "string \"$m[1]\"", str_replace(['Types', 'types'], ['Plain', 'plain'], $r));
    }
    function same(string $what, callable $f): void {
        [$a, $b] = [run($f, 'Types'), run($f, 'Plain')];
        if ($a !== $b) { $at = strspn($a ^ $b, "\0"); echo "FAIL $what\n--- Blood\n", substr($a, max(0, $at - 200), 500), "\n--- PHP\n", substr($b, max(0, $at - 200), 500), "\n"; exit(1); }
    }
    foreach (['Types', 'Plain'] as $space) eval("namespace Child$space;
        class Tiny extends \\$space\\Box { private \$id = 'tiny'; const UNIT = 'nm'; function tiny() { return [\$this->id, parent::own(), static::LEVEL, self::\$names]; } function area(): float { return 1 + parent::area(); } }
        class Circle extends \\$space\\Figure { function area(): float { return 3.5; } static function make(int \$n): static { return new static; } }
        class Own implements \\$space\\HasArea, \\$space\\Named { function area(): float { return 9; } static function make(int \$n): static { return new static; } function count(): int { return 3; } function name(): string { return 'own'; } }
        class More extends \\$space\\Bag { function offsetGet(mixed \$offset): mixed { return 'more ' . parent::offsetGet(\$offset); } }
        class Trace2 extends \\$space\\Traced { private \$trace = 'second'; function both() { return \$this->trace . \$this->mine(); } }");

    foreach (['HasArea', 'Named', 'Figure', 'Box', 'BigBox', 'First', 'Second', 'Base', 'Next', 'Fixed', 'FixedChild', 'Bag', 'Range', 'Items', 'Anything', 'Traced'] as $class) {
        same("reflection of $class", function ($space) use ($class) {
            $r = new ReflectionClass("$space\\$class"); $names = $r->getInterfaceNames(); sort($names); $sort = function ($list) { usort($list, fn($a, $b) => [$a->class, $a->name] <=> [$b->class, $b->name]); return $list; };
            return [$r->isInterface(), $r->isFinal(), $r->isAbstract(), $r->isInstantiable(), $r->isIterable(), $r->getParentClass() ? $r->getParentClass()->name : null, $names,
                array_map(fn($c) => [$c->class, $c->name, Reflection::getModifierNames($c->getModifiers()), $c->getValue()], $sort($r->getReflectionConstants())),
                array_map(fn($p) => [$p->class, $p->name, Reflection::getModifierNames($p->getModifiers()), preg_replace('/\bself\b/', $p->class, (string) $p->getType()), $p->hasDefaultValue()], $sort($r->getProperties())),
                array_map(fn($m) => [$m->class, $m->name, Reflection::getModifierNames($m->getModifiers()), (string) $m->getReturnType()], $sort($r->getMethods()))];
        });
    }
    foreach ([
        'constants' => fn($s) => array_map(fn($c) => constant("$s\\$c"), ['HasArea::UNIT', 'Figure::UNIT', 'Figure::SIDES', 'Box::SIDES', 'Box::UNIT', 'Box::LEVEL', 'BigBox::NAMED', 'HasArea::SIDES']), 'protected constant' => fn($s) => constant("$s\\Figure::LEVEL"),
        'new interface' => fn($s) => new ("$s\\HasArea"), 'new abstract' => fn($s) => new ("$s\\Figure"),
        'box' => function ($s) { $b = ("$s\\Box")::make(3); $b->set_id(7); $r = [$b, $b->own(), count($b), $b->name(), json_encode($b), $b->area()]; $b->rename('new'); return [$r, $b, $b->own(), clone $b, unserialize(serialize($b)) == $b]; },
        'final child' => function ($s) { $b = new ("$s\\BigBox"); return [$b, $b->own(), count($b), $b->set_id(2) === $b]; },
        'instanceof' => function ($s) { $b = new ("$s\\Box"); return array_map(fn($c) => $b instanceof $c, ["$s\\Figure", "$s\\HasArea", "$s\\Named", 'Countable', 'JsonSerializable', 'Traversable', "$s\\BigBox"]); },
        'interface as a type' => fn($s) => [("$s\\area_of")(new ("$s\\Box")), ("$s\\area_of")(new ("Child$s\\Own"))], 'wrong type' => fn($s) => ("$s\\area_of")(new ("$s\\Bag")),
        'PHP child' => function ($s) { $t = new ("Child$s\\Tiny"); return [$t, $t->tiny(), $t->area(), count($t), json_encode($t), ("Child$s\\Tiny")::UNIT]; },
        'PHP child of the abstract class' => fn($s) => [json_encode((new ("Child$s\\Circle"))->set_id(8)), ("Child$s\\Circle")::make(1)], 'PHP class with the interfaces' => fn($s) => [count(new ("Child$s\\Own")), ("Child$s\\Own")::UNIT, ("Child$s\\Own")::NAMED],
        'declared again' => function ($s) { $n = new ("$s\\Next"); $r = [$n, $n->base_x(), $n->next_x(), $n->next_ready()]; $n->base_set(8); $r[] = [$n->x, $n->next_x()]; $n->next_set(9); $n->link = new ("$s\\Base"); return [$r, $n->base_x(), $n, (array) $n, clone $n, unserialize(serialize($n)) == $n]; },
        'declared again, static' => function ($s) { $c = "$s\\Next"; $r = [$c::$total, $c::base_total(), $c::next_total()]; $c::$total = 21; return [$r, $c::base_total(), $c::next_total(), $c::X, $c::Y, constant("$s\\Base::X")]; },
        'readonly child' => function ($s) { $f = new ("$s\\FixedChild")(1); $f->set_b(2); $r = [$f, clone $f]; try { $f->set_b(3); } catch (Error $e) { $r[] = $e->getMessage(); } return $r; },
        'declared again, type' => function ($s) { $n = new ("$s\\Next"); $n->link = new stdClass; },
        'bag' => function ($s) { $b = new ("$s\\Bag"); $b[] = 'a'; $b['k'] = [1]; $b[7] = null; $b[] = 'z'; unset($b['k'], $b['none']); foreach ($b as $k => $v) $r[] = [$k, $v]; return [$b, count($b), $r, isset($b[0]), isset($b[7]), isset($b[9]), empty($b[0]), $b[0], $b[7] ?? 'd', $b['q'] ?? 'default', [...$b], iterator_to_array($b)]; },
        'bag without a key' => fn($s) => (new ("$s\\Bag"))['x'], 'bag, not direct' => function ($s) { $b = new ("$s\\Bag"); $b['a'] = [1]; return @$b['a'][] = 2; }, 'PHP child of the bag' => function ($s) { $b = new ("Child$s\\More"); $b['x'] = 'y'; return [$b['x'], count($b), [...$b]]; },
        'range' => function ($s) { $r = new ("$s\\Range")(3); foreach ($r as $k => $v) foreach (clone $r as $w) $out[] = [$k, $v, $w]; return [$out, iterator_to_array($r), array_sum([...$r]), iterator_count(new LimitIterator($r, 1, 1))]; },
        'yield from' => function ($s) { $f = function () use ($s) { yield from new ("$s\\Range")(2); yield from (function () use ($s) { $b = new ("$s\\Bag"); $b['a'] = 1; return $b; })(); }; foreach ($f() as $k => $v) $r[] = [$k, $v]; return $r; },
        'array object' => function ($s) { $i = new ("$s\\Items")([3, 1, 2]); $i[] = 9; $i->uasort(fn($a, $b) => $a <=> $b); return [count($i), $i->label(), $i, $i->getArrayCopy(), (clone $i)->label(), unserialize(serialize($i)) == $i]; },
        'dynamic property of stdClass' => function ($s) { $a = new ("$s\\Anything"); $a->new = 2; return [$a, (array) $a]; },
        'private names of Exception' => function ($s) { $e = new ("$s\\Traced")('m', 5, new Error('before')); return [$e->mine(), $e->getMessage(), $e->getPrevious()->getMessage(), count($e->getTrace()) > 0, strlen($e->getTraceAsString()) > 5, str_contains((string) $e, 'before')]; },
        'the same name three times' => function ($s) { $e = new ("Child$s\\Trace2")('t'); return [$e->both(), is_array($e->getTrace()), $e->getPrevious()]; },
        'throw it' => function ($s) { try { throw new ("$s\\Traced")('t', 1, new Error('p')); } catch (Exception $e) { return [$e->mine(), $e->getPrevious()->getMessage()]; } },
        'a child must have the methods' => fn($s) => array_map(fn($m) => $m->name, array_values(array_filter((new ReflectionClass("$s\\Figure"))->getMethods(), fn($m) => $m->isAbstract()))),
    ] as $what => $f) same($what, $f);
    if (!in_array('SPL', array_keys((new ReflectionExtension('blood_types'))->getDependencies())) && (new ReflectionExtension('blood_types'))->getDependencies() !== ['spl' => 'Required']) { echo 'FAIL dependencies'; exit(1); }

    same('read', function ($s) { $n = new ("$s\\Next"); return [$n->next_read(), $n->next_change(5), $n->next_read(), $n]; });
    if (PHP_VERSION_ID >= 80400) {
        // `this` has a copy of the properties, so it cannot run a hook. Its message must show this.
        foreach (['Types', 'Plain'] as $s) eval("class SetHook$s extends $s\\Next { public int \$x = 3 { set => \$value + 1; } } class WriteOnly$s extends $s\\Next { public int \$x { set { echo ''; } } }");
        same('set hook', function ($s) { $h = new ("SetHook$s"); $r = [$h->next_x(), $h->next_ready()]; $h->x = 5; $r[] = [$h->next_x(), $h->base_x()]; $h->next_set(10); return [$r, $h->x, $h->next_x(), $h]; });
        if (!str_contains(run(fn($s) => (new ("WriteOnly$s"))->next_x(), 'Types'), 'Blood trap')) { echo "FAIL write only\n"; exit(1); }
        // `read` runs the hook, also a hook that calls a method of the object or throws. PHP 8.4 to 8.6 with opcache.jit=function
        // can crash for the same classes in PHP code, so this does not compare with them.
        eval('class GetHook extends Types\Next { public int $n = 0; public int $x { get => ++$this->n + $this->next_total(); set => $value; } }
            class ThrowHook extends Types\Next { public int $x { get => throw new LogicException("hook"); } }');
        Types\Next::$total = 21; $h = new GetHook; $r = [$h->next_read(), $h->next_total(), $h->n, $h->next_read(), $h->n, $h->next_change(4), $h->n, $h->next_read()];
        if ($r !== [22, 21, 1, 23, 2, 4, 2, 24]) { echo 'FAIL get hook ', json_encode($r), "\n"; exit(1); }
        if (($r = run(fn() => (new ThrowHook)->next_read(), 'Types')) !== 'LogicException: hook') { echo "FAIL hook with an exception: $r\n"; exit(1); }
        eval('class Hooked extends Types\Next { public int $x { get => 42; set => $value * 2; } } class Virtual extends Types\Next { public int $x { get => $this->next_total(); } }');
        $h = new Hooked; $h->next_set(4);
        $raw = (new ReflectionProperty('Hooked', 'x'))->getRawValue($h);
        $text = '';
        foreach (['next_x', 'next_ready'] as $method) try { $h->$method(); } catch (Error $e) { $text .= $e->getMessage(); }
        if ($raw !== 8 || $h->x !== 42 || !preg_match('/assertion_failed in php:php.Object.get .*assertion_failed in php:php.Object.is_set /', $text) || (new Virtual)->x !== 21) { echo "FAIL hooks\n"; var_dump($raw, $h->x, $text); exit(1); }
    }

    // An exception that nothing catches also uses the private properties of Exception.
    $php = escapeshellarg(PHP_BINARY) . ' -n -d display_errors=1 -d html_errors=0 -d ' . escapeshellarg('extension=' . getenv('TYPES_EXTENSION'));
    require_once __DIR__ . '/child.php';
    $out = shell_exec($php . script('throw new Types\Traced("lost", 1, new Error("first"));') . ' 2>&1');
    if (!str_contains($out, 'Uncaught Error: first') || !str_contains($out, 'Next Types\Traced: lost')) { echo "FAIL uncaught\n$out"; exit(1); }

    $work = function () {
        for ($i = 0; $i < 3000; $i++) {
            $b = Types\Box::make($i); $b->rename("n$i"); $b->own(); count($b); json_encode($b); $c = unserialize(serialize($b));
            $g = new Types\Bag; $g["k$i"] = "v$i"; $g[] = [$i]; foreach ($g as $v); isset($g['x']); unset($g["k$i"]); try { $g['none']; } catch (OutOfBoundsException) {}
            [...new Types\Range(4)]; count(new Types\Items([$i])); $a = new Types\Anything; $a->{"p$i"} = "v$i"; (string) new Types\Traced("m$i", 0, new Exception("p$i")); (new ChildTypes\Tiny)->tiny();
        }
    };
    $work(); gc_collect_cycles(); $before = memory_get_usage(); $work(); gc_collect_cycles(); if (memory_get_usage() - $before > 1000) { echo 'FAIL memory ', memory_get_usage() - $before, "\n"; exit(1); }
    echo "inherit OK\n";
}
