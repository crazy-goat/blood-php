<?php
// Compares the classes of blood_types with the same classes in plain PHP.
namespace Plain {
    final class Counter {
        private int $count = 0; public int $step = 1; public string $label = 'none'; private array $history = []; public ?float $note = null;
        public function __construct(int $start = 0, ?string $label = null) {
            if ($start < 0) throw new \ValueError('Plain\Counter::__construct(): Argument #1 ($start) must be greater than or equal to 0');
            $this->count = $start; $this->label = $label ?? $this->label;
        }
        public function add(int $times = 1): int {
            $n = $this->count + $this->step * $times;
            if ($n < 0) throw new \Error('The count must not be negative');
            $this->history[] = $this->count; $this->note = 0.5;
            return $this->count = $n;
        }
        public function count(): int { return $this->count; }
        public function history(): array { return $this->history; }
        public function reset(): void { $this->count = 0; $this->history = []; $this->note = null; }
        public function __toString(): string { return "$this->label: $this->count"; }
        public static function sum(array $numbers): int { return array_sum($numbers); }
    }
}
namespace {
    function dump(mixed $v): string { ob_start(); var_dump($v); echo serialize($v), json_encode($v), var_export($v, true), print_r($v, true); return preg_replace('/#\d+/', '#', ob_get_clean()); }
    /** The result or the error of $f, with the class name of the PHP version. */
    function run(callable $f): string {
        try { $r = dump($f()); } catch (Throwable $e) { $r = get_class($e) . ': ' . $e->getMessage(); }
        return str_replace(['Blood\\', 'Blood\\\\'], ['Plain\\', 'Plain\\\\'], $r);
    }
    $n = 0;
    function same(callable $f, string $what): void {
        global $n; $n++;
        [$a, $b] = [run(fn() => $f('Blood\Counter')), run(fn() => $f('Plain\Counter'))];
        if ($a !== $b) { $at = strspn($a ^ $b, "\0"); echo "FAIL $what\n--- Blood\n", substr($a, max(0, $at - 80), 200), "\n--- PHP\n", substr($b, max(0, $at - 80), 200), "\n"; exit(1); }
    }
    foreach ([
        'new' => fn($c) => new $c, 'args' => fn($c) => new $c(5, 'x'), 'named' => fn($c) => new $c(label: 'żó'), 'negative' => fn($c) => new $c(-1),
        'add' => function ($c) { $o = new $c(2); $o->step = 3; $r = [$o->add(), $o->add(2), $o->count(), $o->history()]; return [$o, $r]; },
        'failed add' => function ($c) { $o = new $c(2); $o->add(); try { $o->add(-9); } catch (Error $e) { return [$o, $e->getMessage()]; } },
        'clone' => function ($c) { $o = new $c(2); $o->add(); $p = clone $o; $p->add(); $p->label = 'p'; return [$o, $p, $o == $p]; },
        'serialize' => function ($c) { $o = new $c(2, 'q'); $o->add(); $p = unserialize(serialize($o)); $p->add(5); return [$o, $p]; },
        'string' => fn($c) => (string) new $c(7, 'seven') . strlen(new $c), 'stringable' => fn($c) => new $c instanceof Stringable,
        'static' => fn($c) => $c::sum([1, 2, 3]), 'static on object' => fn($c) => (new $c)->sum([4]), 'callable' => fn($c) => array_map([new $c(1), 'add'], [1, 2, 3]),
        'first class' => function ($c) { $o = new $c; $f = $o->add(...); $f(); $f(4); return $o; }, 'static callable' => fn($c) => call_user_func("$c::sum", [5]),
        'reset' => function ($c) { $o = new $c(3); $o->add(); $r = $o->reset(); return [$o, $r]; }, 'construct again' => function ($c) { $o = new $c(3); $o->__construct(8); return $o; },
        'reference' => function ($c) { $o = new $c; $r = &$o->step; $r = 10; $o->add(); $l = &$o->note; $o->add(); $r = 1; return [$o->step, $o->count(), $l]; },
        'private read' => fn($c) => (new $c)->count, 'private write' => function ($c) { $o = new $c; $o->count = 1; }, // Not compared: a normal PHP class allows dynamic properties.
        'property type' => function ($c) { $o = new $c; $o->step = 'x'; }, 'property int from string' => function ($c) { $o = new $c; $o->step = '4'; $o->add(); return $o; },
        'no method' => fn($c) => (new $c)->nothing(), 'instance as static' => fn($c) => $c::add(), 'foreach' => function ($c) { foreach (new $c as $k => $v) $r[$k] = $v; return $r; },
        'array' => fn($c) => array_values((array) new $c(3)), 'isset' => fn($c) => [isset((new $c)->note), isset((new $c)->step), isset((new $c)->count)],
        'reflection' => function ($c) { $r = new ReflectionClass($c); return [$r->isFinal(), $r->getParentClass(), array_keys($r->getInterfaces()), array_map(fn($p) => [(string) $p->getType(), $p->isPrivate(), $p->getDefaultValue()], $r->getProperties()), array_map(fn($m) => [$m->name, $m->isStatic(), (string) $m->getReturnType(), array_map(fn($p) => str_replace('= NULL', '= null', (string) $p), $m->getParameters())], $r->getMethods())]; },
    ] as $what => $f) same($f, $what);
    mt_srand(3);
    for ($i = 0; $i < 3000; $i++) {
        $ops = []; for ($j = mt_rand(1, 12); $j > 0; $j--) $ops[] = [mt_rand(0, 7), mt_rand(-3, 20)];
        same(function ($c) use ($ops) {
            $o = new $c(10); $r = [];
            foreach ($ops as [$op, $v]) try { $r[] = match ($op) { 0, 1, 2 => $o->add($v), 3 => $o->step = $v, 4 => $o->label = "l$v", 5 => [$o->reset()], 6 => count((array) ($o = clone $o)), 7 => (string) ($o = unserialize(serialize($o))) }; } catch (Error $e) { $r[] = $e->getMessage(); }
            return [$o, $r];
        }, "random $i");
    }
    echo "$n comparisons OK\n";

    $b = new BloodBag; var_dump($b->put('a'), $b->put('b'), $b->put('c'), $b->put('d'), $b->has_owner()); $b->owner = 'me'; $b->limit = null; var_dump($b->put('d'), $b->has_owner(), $b);
    // The place of a trap changes with the code.
    $message = fn(Throwable $e) => preg_replace('/ at \S+\.blood:\d+/', ' at FILE:LINE', $e->getMessage());
    $fails = ['type' => fn() => $b->break_type(), 'trap' => fn() => $b->break_trap(), 'object in array' => function () use ($b) { $b->items = [new stdClass]; $b->put('x'); }, 'extra argument' => fn() => $b->put(), 'constructor' => fn() => new BloodBag(1), 'dynamic property' => function () use ($b) { $b->other = 1; }];
    foreach ($fails as $what => $f) try { var_dump($f()); } catch (Throwable $e) { echo $what, ': ', get_class($e), ': ', $message($e), "\n"; }
    var_dump($b->open, $b->weight, $b->owner);
    unset($b->limit); $b->items = []; try { $b->put('x'); } catch (Error $e) { echo 'unset: ', $message($e), "\n"; }
    // Threads share the name of a class, so it must have no reference count.
    foreach (['Blood\Counter', 'BloodBag', 'ArrayObject'] as $c) debug_zval_dump((new $c)::class);
    $x = false; $o = new BloodEnd; $o->ended = &$x; unset($o); echo 'destructor: ', var_export($x, true), "\n";
    // PHP refuses null for `note`, because the reference also has the type float.
    final class Holder { public float $x = 0.0; }
    $o = new BloodEnd; $o->note = 0.5; $h = new Holder; $h->x = &$o->note;
    try { $o->change(); echo "FAIL no TypeError\n"; } catch (TypeError $e) { echo 'refused: ', $e->getMessage(), "\n"; } var_dump($o->note, $o->last); // PHP must not write `last` after the exception.
    $work = function () { for ($i = 0; $i < 30000; $i++) { $o = new Blood\Counter($i, "l$i"); $o->add(); $o->add(); $p = clone $o; $p->add(); (string) $p; try { $p->add(-$i - 99); } catch (Error) {} } };
    $work(); $m = memory_get_usage(); $work(); echo 'memory growth: ', memory_get_usage() - $m, " bytes\n";
    $o = new Blood\Counter; $t = hrtime(true); for ($i = 0; $i < 300000; $i++) $o->count(); $a = (hrtime(true) - $t) / 3e5;
    $o = new Plain\Counter; $t = hrtime(true); for ($i = 0; $i < 300000; $i++) $o->count(); fprintf(STDERR, "one count() call: %.0f ns, in PHP %.0f ns\n", $a, (hrtime(true) - $t) / 3e5);
}
