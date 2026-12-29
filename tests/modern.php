<?php
// Constants with types and arrays, `private(set)`, `final` properties and abstract static methods. The same classes in PHP must give the same results.
require_once __DIR__ . '/child.php';
require __DIR__ . '/rss.php';
function check(mixed $got, mixed $want, string $what): void { if ($got !== $want) { echo "FAIL $what\ngot:  "; var_dump($got); echo 'want: '; var_dump($want); exit(1); } }
$nested = ["a\0ż" => ['a', 'b', ''], 12 => 0.5, -3 => true, 13 => null, '' => 'ż', 'list' => [[], 'deep' => ['a', 'b', '']], 40 => 1];
$typed = PHP_VERSION_ID >= 80300 ? fn(string $type) => $type : fn(string $type) => '';
$code = 'namespace Plain; const NESTED = ' . var_export($nested, true) . ';
    interface Naming { const ' . $typed('array') . ' NAMES = ["a", "b", ""]; static function named(): string; }
    abstract class Model {
        const ' . $typed('int|string') . ' KEY = 1; const ' . $typed('float') . ' RATE = 2.0; final protected const ' . $typed('?array') . ' MAP = NESTED; private const ' . $typed('array') . ' int = [];
        const ' . $typed('iterable') . ' ITEMS = ["a", "b", ""]; const LOOSE = ["a", "b", ""]; const ' . $typed('(\Countable&\Traversable)|self|null') . ' NONE = null;
        abstract static function table(self|int $value = 1): string; abstract protected static function hidden(): array; static function map(): array { return NESTED; }
    }
    abstract class Child extends Model implements Naming {
        const ' . $typed('int') . ' KEY = 5; const ' . $typed('array') . ' ITEMS = [];
        abstract static function table(parent|int|null $value = 1): string; static function hidden(): array { return ["a", "b", ""]; } abstract static function named(): string;
    }
    abstract class Magic {
        private const ' . $typed('(\Countable&\Traversable)|null') . ' HIDDEN = null; const ' . $typed('?\Countable') . ' COUNTED = null;
        public iterable $short = []; public ?iterable $short_null = null; public iterable|int $with_int = 1; public iterable|null $with_null = null; public \Traversable|array $long = [];
        private ' . '(\Countable&\Traversable)|null' . ' $both = null;
        abstract static function __callStatic(string $name, array $args): mixed; abstract static function __set_state(array $data): object;
        private static function own(): int { return 1; }
    }
    abstract class MagicChild extends Magic { const ' . $typed('?\ArrayIterator') . ' COUNTED = null; abstract static function own(string $text): string; }';
if (PHP_VERSION_ID >= 80400) $code .= 'class Account {
        private(set) int $balance = 0; protected private(set) int $secret = 1; public protected(set) string $owner = "me"; public(set) int $open = 1; final string $kind = "account";
        private(set) readonly int $once; public(set) readonly int $free; readonly int $normal; final static int $count = 0;
        function add(int $by): static { $this->balance += $by; $this->once = $by; return $this; }
    }';
if (PHP_VERSION_ID >= 80500) $code .= 'class Shared {
        private(set) static int $total = 3; protected(set) static int $part = 4; protected private(set) static int $inner = 5;
        static function put(string $name, int $value): mixed { return Shared::$$name = $value; }
    }
    class SharedChild extends Shared { static function put_child(string $name, int $value): mixed { return Shared::$$name = $value; } }
    class SharedOther { static function put_other(string $name, int $value): mixed { return Shared::$$name = $value; } }
    function static_set(string $class, string $name, int $value): void { $class::$$name = $value; }';
eval($code);

// Reflection: the constants, the methods and the properties.
// A message of PHP can have the internal name of a protected property, "\0*\0inner". PHP 8.5 shows only the part before the first "\0".
$clean = fn(string $text) => str_replace(['Types\\', 'Plain\\', 'self', 'parent', "\0*\0"], ['', '', 'Model', 'Model', ''], str_replace('Shared::$ from', 'Shared::$inner from', $text));
$classes = ['Naming', 'Model', 'Child', 'Magic', 'MagicChild', ...PHP_VERSION_ID >= 80400 ? ['Account'] : [], ...PHP_VERSION_ID >= 80500 ? ['Shared', 'SharedChild'] : []];
$show = function (string $name) use ($clean) {
    $class = new ReflectionClass($name); $out = [$class->isAbstract(), $class->isInstantiable()];
    foreach ($class->getReflectionConstants() as $c) $out['constants'][$c->name] = [$c->getModifiers(), $c->getValue(), PHP_VERSION_ID >= 80300 ? $clean((string) $c->getType()) : '', $clean($c->class)];
    foreach ($class->getMethods() as $m) $out['methods'][$m->name] = [$m->getModifiers(), $clean($m->class), $clean((string) ($m->getParameters()[0] ?? '')), (string) $m->getReturnType()];
    foreach ($class->getProperties() as $p) $out['properties'][$p->name] = [$p->getModifiers(), Reflection::getModifierNames($p->getModifiers()), (string) $p->getType()];
    foreach ($out as &$part) if (is_array($part)) ksort($part);
    return $out;
};
foreach ($classes as $class) {
    $got = $show("Types\\$class"); $want = $show("Plain\\$class");
    // PHP writes the class for self in the type of its own classes from PHP 8.6.
    check($got, $want, "reflection of $class");
}
check([Types\LIST_OF, TYPES_NO_ITEMS, Types\Model::map(), constant('types\LIST_OF')], [$nested, [], $nested, $nested], 'global constants');
abstract class Reads extends Types\Child { static function map_of(): array { return static::MAP; } }
check(Reads::map_of(), $nested, 'inherited constant');

// A change makes a copy.
$copy = Types\LIST_OF; $copy[] = 'new'; $copy['list']['deep'][0] = 'changed'; $copy["a\0ż"][] = 1;
$loose = Types\Model::LOOSE; foreach ($loose as &$item) $item .= '!'; unset($item); sort($loose); $empty = Types\Child::ITEMS; $empty[] = 1;
check([array_key_last($copy), $loose, $empty], [41, ['!', 'a!', 'b!'], [1]], 'copies');
check([Types\LIST_OF, Types\Model::LOOSE, Types\Child::ITEMS, TYPES_NO_ITEMS], [$nested, ['a', 'b', ''], [], []], 'constants after the copies');
check([serialize(Types\LIST_OF), json_encode(Types\Model::LOOSE)], [serialize($nested), '["a","b",""]'], 'other uses');
class Uses { const COPY = Types\LIST_OF; const ONE = Types\Model::LOOSE[1]; public array $all = Types\Model::LOOSE; static function get(array $a = Types\LIST_OF): array { static $kept = Types\LIST_OF; $kept[] = 1; return [$a, count($kept)]; } }
check([Uses::COPY, Uses::ONE, (new Uses)->all, Uses::get(), Uses::get()], [$nested, 'b', ['a', 'b', ''], [$nested, 8], [$nested, 9]], 'constant expressions');

$error = function (Closure $run) use ($clean) { try { $run(); } catch (Throwable $e) { return get_class($e) . ': ' . $clean($e->getMessage()); } return 'no error'; };
foreach (['Types', 'Plain'] as $n) {
    $out = [];
    foreach (["$n\\Model::table", "$n\\Child::named", "$n\\Model::hidden", "$n\\Naming::named"] as $method) $out[$method = $clean($method)] = $error(fn() => ("$n\\$method")());
    eval("class {$n}Row extends $n\\Child { static function table($n\\Model|int|null \$value = 1): string { return 'rows ' . \$value; } static function named(): string { return implode(',', static::NAMES); } static function all(): array { return static::hidden(); } }");
    $row = "{$n}Row"; $out[] = [$row::table(4), $row::named(), $row::all(), $row::KEY];
    if (PHP_VERSION_ID >= 80400) {
        eval("class {$n}Saving extends $n\\Account { function change(string \$name) { \$this->\$name = \$name === 'owner' ? 'you' : 9; return \$this->\$name; } }");
        foreach (["$n\\Account", "{$n}Saving"] as $k => $class) {
            $o = new $class; check($o->add(5) === $o, true, 'the object');
            foreach (['balance', 'secret', 'owner', 'open', 'kind', 'once', 'free', 'normal'] as $name) {
                $out["$k $name write"] = $error(function () use ($o, $name) { $o->$name = in_array($name, ['owner', 'kind']) ? 'x' : 7; });
                $out["$k $name reference"] = $error(function () use ($o, $name) { $r = &$o->$name; });
                $out["$k $name unset"] = $error(function () use ($o, $name) { unset($o->$name); });
                if ($k) $out["child $name"] = str_replace('TypesSaving', 'PlainSaving', $error(fn() => (new $class)->change($name)));
            }
            $o = new $class; $out["$k add"] = [$o->add(3)->balance, $error(fn() => $o->add(1)), $o->balance];
        }
    }
    eval("class {$n}Magic extends $n\\MagicChild { static function __callStatic(string \$name, array \$args): mixed { return [\$name, \$args]; } static function __set_state(array \$data): object { return (object) \$data; } static function own(string \$text): string { return \$text; } }");
    $magic = "{$n}Magic"; $out['magic'] = [$magic::own('mine'), $error(fn() => "$n\\MagicChild"::own('a')), $magic::any(1, 'b'), (array) $magic::__set_state(['a' => 1]), $error(fn() => "$n\\Magic"::__set_state([]))];
    if (PHP_VERSION_ID >= 80500) {
        foreach (['Shared::put', 'SharedChild::put', 'SharedChild::put_child', 'SharedOther::put_other'] as $method) {
            foreach (['total', 'part', 'inner'] as $k => $name) {
                $out["$method $name"] = [$error(function () use ($n, $method, $name, $k, &$got) { $got = "$n\\$method"($name, 20 + $k); }), $got, "$n\\Shared"::$total, "$n\\Shared"::$part];
            }
        }
        foreach (['total', 'part', 'inner'] as $name) $out["function $name"] = $error(fn() => "$n\\static_set"("$n\\Shared", $name, 1));
    }
    if (PHP_VERSION_ID >= 80500) { $shared = "$n\\Shared"; $out['static'] = [$error(function () use ($shared) { $shared::$total = 1; }), $shared::$total]; }
    $results[$n] = json_decode(str_replace('TypesSaving', 'PlainSaving', json_encode($out)), true);
}
check($results['Types'], $results['Plain'], 'classes');
// PHP 8.2 and old releases of PHP 8.3 and 8.4 run the abstract method, so PHP code gets a different error there. A newer PHP writes the name "any".
check(str_starts_with($got = $error(fn() => Types\Magic::any()), 'Error: Cannot call abstract method Magic::'), true, "abstract __callStatic: $got");

// PHP refuses the same child classes.
$run = fn(string $code) => trim((string) shell_exec(escapeshellarg(PHP_BINARY) . ' -n -d display_errors=1 -d html_errors=0 -d extension=' . escapeshellarg(getenv('EXTENSION')) . script($code) . ' 2>&1'));
$wrong = ['class Bad extends Types\Model { static function hidden(): array {} }' => 'abstract method', 'abstract class Bad extends Types\Model { function table($value = 1): string {} }' => 'Cannot make static method',
    'abstract class Bad extends Types\Model { const MAP = 1; }' => 'final constant'];
if (PHP_VERSION_ID >= 80300) $wrong['abstract class Bad extends Types\Model { const string RATE = "a"; }'] = 'must be compatible with';
if (PHP_VERSION_ID >= 80400) $wrong += ['class Bad extends Types\Account { public string $kind = "a"; }' => 'final property', 'class Bad extends Types\Account { public private(set) string $owner = "a"; }' => 'Set access level'];
foreach ($wrong as $source => $message) check(str_contains($out = $run($source), $message), true, "$source: $out");
check($run('echo 1;'), '1', 'no message at the start');

$round = function () { $a = Types\LIST_OF; $a[] = 1; $b = Types\Model::LOOSE; $b['x'] = $a; if (PHP_VERSION_ID >= 80400) (new Types\Account)->add(1); return $b; };
for ($i = 0; $i < 1000; $i++) $round();
$before = rss(); for ($i = 0; $i < 20000; $i++) $round();
check(rss() - $before < 3000, true, 'memory: ' . (rss() - $before) . ' KB');
echo "modern OK\n";
