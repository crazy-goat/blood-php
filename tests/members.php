<?php
// Compares the members of the classes of an extension with the same classes in PHP.
namespace Plain {
    abstract class Shape {
        const SIDES = 0; protected const UNIT = 'cm'; private const SECRET = 1.5; final public const KIND = 'shape'; const NOTHING = null; const FINAL = true;
        public static int $made = 0; private static array $log = []; protected static ?string $last = null; public static string $late;
        protected readonly string $name; private int $id = 0;
        protected function __construct(string $name) { self::$made++; self::$log[] = $name; self::$last = $name; $this->name = $name; $this->id = self::$made; }
        abstract public function area(): float;
        abstract protected function scale(float $by, self|int ...$rest): static;
        final public function describe(): string { return "$this->name $this->id: " . json_encode($this->area()) . ' ' . $this->secret(3); }
        public function twice(): static { return $this->scale(2.0); }
        public function rename(string $name): void { $this->name = $name; }
        private function secret(int $n): string { return 'secret ' . $n + $this->id; }
        public static function log(): array { return self::$log; }
        public static function change_log(string $class, array $log): array { $class::$log = $log; return $class::$log; }
        final protected static function static_part(): int { return 8; }
    }
    final class Point {
        public readonly int $x; private readonly ?int $y;
        public function __construct(int $x, ?int $y = null) { $this->x = $x; $this->y = $y; }
        public function with_x(int $x): static { return new static($x, $this->y); }
        public function change(): void { $this->x = 1; }
    }
    class Single {
        private static ?self $one = null; public int $n = 1;
        private function __construct(int $n) { $this->n = $n; }
        public static function get(): self { return self::$one ??= new self(7); }
        public static function wrong(object $o): static { return $o; }
        private function step(): string { return "step $this->n"; }
        protected function hook(): string { return 'hook'; }
        public function run(): string { return $this->step() . ' ' . $this->hook(); }
    }
    class HttpError extends \RuntimeException {
        const NOT_FOUND = 404; protected int $status = 500; public ?string $url = null;
        public function __construct(string $message, int $status = 500, ?\Throwable $previous = null) { parent::__construct($message, $status, $previous); $this->status = $status; }
        public function status(): int { return $this->status; }
        public function __toString(): string { return $this->status . ' ' . explode(' in ', parent::__toString())[0]; }
        public function no_parent(string $name): mixed { return parent::$name(); }
        public static function not_found(string $url): never { $e = new self('no page', 404); $e->url = $url; throw $e; }
    }
}
namespace {
    function text(mixed $v): string { ob_start(); var_dump($v); return preg_replace('/#\d+/', '#', ob_get_clean()); }
    function run(callable $f, string $space): string {
        try { $r = text($f($space)); } catch (Throwable $e) { $r = get_class($e) . ': ' . preg_replace('/, called in .*/', '', $e->getMessage()); }
        return str_replace(['Types', 'types'], ['Plain', 'plain'], $r);
    }
    function same(string $what, callable $f): void {
        [$a, $b] = [run($f, 'Types'), run($f, 'Plain')];
        if ($a !== $b) { $at = strspn($a ^ $b, "\0"); echo "FAIL $what\n--- Blood\n", substr($a, max(0, $at - 200), 500), "\n--- PHP\n", substr($b, max(0, $at - 200), 500), "\n"; exit(1); }
    }
    function equal(string $what, mixed $got, mixed $want): void { if ($got !== $want) { echo "FAIL $what\n"; var_dump($got, $want); exit(1); } }
    function message(callable $f): string { try { $f(); return 'none'; } catch (Throwable $e) { return get_class($e) . ': ' . $e->getMessage(); } }
    // The same child classes for both.
    foreach (['Types', 'Plain'] as $space) eval("namespace Child$space;
        class Square extends \\$space\\Shape { public \$extra = 'e'; protected int \$side;
            function __construct(string \$name, int \$side = 2) { \$this->side = \$side; parent::__construct(\$name); }
            function area(): float { return \$this->side ** 2 + 0.5; }
            protected function scale(float \$by, \\$space\\Shape|int ...\$rest): static { return new static('big ' . \$this->name, (int) (\$this->side * \$by)); }
            function parts() { return [static::UNIT, self::SIDES, parent::KIND, static::static_part(), self::\$last, isset(\$this->id)]; }
            function secret_constant() { return self::SECRET; } function own_secret() { return \$this->secret(1); } }
        class More extends Square { const SIDES = 4; private \$id = 'mine'; function secret(\$n) { return 'child'; } }
        class Pair extends \\$space\\Single { function __construct() {} protected function hook(): string { return 'child ' . parent::hook(); } private function step() { return 'no'; } }
        class Missing extends \\$space\\HttpError { public string \$page = 'p'; }");

    foreach (['Shape', 'Point', 'Single', 'HttpError'] as $class) {
        same("reflection of $class", function ($space) use ($class) {
            $r = new ReflectionClass("$space\\$class"); $own = fn($list) => array_values(array_filter($list, fn($m) => $m->class === $r->name));
            // Reflection of a PHP class can show the name of the class for `self`.
            $type = fn($t) => preg_replace('/\bself\b/', $r->name, (string) $t);
            $properties = $own($r->getProperties()); usort($properties, fn($a, $b) => [$a->isStatic(), $a->name] <=> [$b->isStatic(), $b->name]);
            return [$r->isFinal(), $r->isAbstract(), $r->isInstantiable(), $r->isCloneable(), $r->getParentClass() ? $r->getParentClass()->name : null,
                array_map(fn($c) => [$c->name, $c->getModifiers(), Reflection::getModifierNames($c->getModifiers()), $c->getValue()], $own($r->getReflectionConstants())),
                array_map(fn($p) => [$p->name, Reflection::getModifierNames($p->getModifiers()), $type($p->getType()), $p->hasDefaultValue(), $p->hasDefaultValue() ? $p->getDefaultValue() : null, $p->isReadOnly()], $properties),
                array_map(fn($m) => [$m->name, Reflection::getModifierNames($m->getModifiers()), $type($m->getReturnType()), $m->isConstructor(), array_map(fn($p) => str_replace('= NULL', '= null', $type($p)), $m->getParameters())], $own($r->getMethods()))];
        });
    }
    equal('readonly class', (new ReflectionClass('Types\Point'))->isReadOnly(), true);
    $square = fn($s, $class = 'Square') => "Child$s\\$class";
    foreach ([
        'constants' => fn($s) => [constant("$s\\Shape::SIDES"), constant("$s\\Shape::KIND"), constant("$s\\Shape::NOTHING"), constant("$s\\Shape::FINAL"), defined("$s\\Shape::NO"), constant("$s\\HttpError::NOT_FOUND")],
        'protected constant' => fn($s) => constant("$s\\Shape::UNIT"), 'private constant' => fn($s) => (new ($square($s))('c'))->secret_constant(),
        'new abstract' => fn($s) => new ("$s\\Shape")('x'), 'new private' => fn($s) => new ("$s\\Single")(1),
        'child' => function ($s) use ($square) { $o = new ($square($s))('a'); return [$o, $o->describe(), $o->parts(), $o->twice(), $o->twice()->describe()]; },
        'child of a child' => function ($s) use ($square) { $o = new ($square($s, 'More'))('m', 3); return [$o, $o->describe(), $o->parts(), $o->twice()]; },
        'private method in a child' => fn($s) => (new ($square($s))('a'))->own_secret(),
        'static' => fn($s) => [("$s\\Shape")::$made, ("$s\\Shape")::log(), $square($s)::$made], 'late' => fn($s) => ("$s\\Shape")::$late, 'late set' => function ($s) { $c = "$s\\Shape"; $c::$late = 'now'; return ("$s\\Shape")::$late; },
        'private static through a child' => fn($s) => [$square($s)::change_log($square($s), ['new']), ("$s\\Shape")::log()],
        'static type' => function ($s) { $c = "$s\\Shape"; $c::$made = 'x'; }, 'private static' => fn($s) => ("$s\\Shape")::$log, 'protected static' => fn($s) => ("$s\\Shape")::$last,
        'static reference' => function ($s) use ($square) { $c = "$s\\Shape"; $r = &$c::$made; $r = 40; new ($square($s))('r'); return [$r, ("$s\\Shape")::$made]; },
        'protected property' => fn($s) => (new ($square($s))('a'))->name, 'readonly again' => fn($s) => (new ($square($s))('a'))->rename('b'), 'write' => function ($s) use ($square) { $o = new ($square($s))('a'); $o->name = 1; },
        'protected method' => fn($s) => (new ($square($s))('a'))->scale(1), 'protected static method' => fn($s) => ("$s\\Shape")::static_part(),
        'point' => function ($s) { $p = new ("$s\\Point")(1, 2); return [$p, $p->with_x(5), clone $p, $p == unserialize(serialize($p)), $p->with_x(3) == $p]; },
        'point change' => fn($s) => (new ("$s\\Point")(1))->change(), 'point write' => function ($s) { $p = new ("$s\\Point")(1); $p->x = 5; }, 'point unset' => function ($s) { $p = new ("$s\\Point")(1); unset($p->x); }, 'construct again' => fn($s) => (new ("$s\\Point")(1))->__construct(2),
        'single' => fn($s) => [("$s\\Single")::get(), ("$s\\Single")::get() === ("$s\\Single")::get(), ("$s\\Single")::get()->run()], 'single child' => function ($s) use ($square) { $p = new ($square($s, 'Pair')); return [$p->run(), $p, $square($s, 'Pair')::wrong($p) === $p]; },
        'error' => function ($s) { $e = new ("$s\\HttpError")('m', 4, new Exception('p')); return [$e->getMessage(), $e->getCode(), $e->getPrevious()->getMessage(), $e->status(), $e->url, (string) $e]; },
        'error child' => function ($s) use ($square) { $e = new ($square($s, 'Missing'))('c', 9); $e->url = 'u'; return [$e->page, $e->status(), $e->url, $e->getCode(), $e instanceof RuntimeException, get_mangled_object_vars($e)['page']]; },
        'error thrown' => function ($s) { try { ("$s\\HttpError")::not_found('/x'); } catch (RuntimeException $e) { return [$e->url, $e->getCode(), $e->status(), $e->getMessage()]; } },
        'error arguments' => fn($s) => new ("$s\\HttpError")([]), 'parent with a value' => fn($s) => (new ("$s\\HttpError")('v'))->no_parent('getMessage'),
        'not complete' => function ($s) { return array_map(fn($m) => $m->name, (new ReflectionClass("$s\\Shape"))->getMethods(ReflectionMethod::IS_ABSTRACT)); },
    ] as $what => $f) same($what, $f);

    // PHP checks the visibility for the class of the running method.
    equal('static of a function', [message(fn() => Types\static_get('Types\Shape', 'log')), message(fn() => Types\static_set('Types\Shape', 'last', 'x')), message(fn() => Types\static_get('Types\Shape', 'none')), message(fn() => Types\static_get('Types\None', 'x'))],
        ['Error: Cannot access private property Types\Shape::$log', 'Error: Cannot access protected property Types\Shape::$last', 'Error: Access to undeclared static property Types\Shape::$none', 'Error: Class "Types\None" not found']);
    class Statics { static $list = [1, 2]; static int $n = 1; static string $late; static $ref; }
    $x = 'long'; Statics::$ref = &$x;
    equal('static of PHP', [Types\static_get('statics', 'list'), Types\static_len('Statics', 'list'), Types\static_get('Statics', 'ref'), Types\static_len('Statics', 'ref')], [[1, 2], 2, 'long', 4]);
    Types\static_set('Statics', 'n', 5); Types\static_set('Statics', 'late', 'l'); Types\static_set('Statics', 'ref', [3]); equal('set static', [Statics::$n, Statics::$late, $x], [5, 'l', [3]]);
    equal('wrong static type', message(fn() => Types\static_set('Statics', 'n', 'x')), 'TypeError: Cannot assign string to property Statics::$n of type int');
    equal('private method from a function', str_contains(message(fn() => Types\call_method(Types\Single::get(), 'step')), 'cannot access private method Types\Single::step()'), true);
    equal('wrong static result', message(fn() => ChildTypes\Pair::wrong(Types\Single::get())), 'Error: Types\Single::wrong(): The extension returned a value of a wrong type');
    equal('no parent method', message(fn() => (new Types\HttpError('x'))->no_parent('nothing')), 'Error: Types\HttpError cannot call parent::nothing()');
    equal('private parent method', message(fn() => (new Types\HttpError('x'))->no_parent('__clone')), 'Error: Types\HttpError cannot call parent::__clone()');
    equal('no parent class', message(fn() => new class('a') extends Types\Shape { function __construct($n) {} function area(): float { return 1; } protected function scale(float $by, Types\Shape|int ...$rest): static { return $this; } }), 'none');
    require_once __DIR__ . '/child.php';
    equal('child without a method', str_contains(shell_exec(escapeshellarg(PHP_BINARY) . ' -n -d ' . escapeshellarg('extension=' . getenv('TYPES_EXTENSION')) . script('class A extends Types\Shape {}') . ' 2>&1'), 'contains 2 abstract methods'), true);

    $work = function () {
        for ($i = 0; $i < 3000; $i++) {
            $o = new ChildTypes\Square("n$i"); $o->describe(); $o->twice(); $o->parts(); message(fn() => $o->rename("x$i"));
            (new Types\Point($i))->with_x(2); Types\Single::get()->run(); message(fn() => Types\HttpError::not_found("u$i")); (string) new Types\HttpError("m$i", 3, new Exception("p$i")); message(fn() => (new Types\HttpError('x'))->no_parent('nothing'));
            Types\static_set('Statics', 'list', ["v$i"]); Types\static_get('Statics', 'list'); Types\static_len('Statics', 'list'); message(fn() => Types\static_set('Statics', 'n', "x$i")); message(fn() => Types\static_get('Types\Shape', 'log'));
            (new ReflectionProperty('Types\Shape', 'log'))->setValue(null, []);
        }
    };
    $work(); gc_collect_cycles(); $before = memory_get_usage(); $work(); gc_collect_cycles(); if (memory_get_usage() - $before > 1000) { echo 'FAIL memory ', memory_get_usage() - $before, "\n"; exit(1); }
    echo "members OK\n";
}
