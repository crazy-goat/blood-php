<?php
// Intersection types, `object|iterable` and `parent`. The same types in PHP must give the same results.
namespace Plain;
use Countable, Traversable, Stringable, ArrayAccess, ArrayObject, ArrayIterator, Closure, Throwable, TypeError;
require __DIR__ . '/rss.php';
function check(mixed $got, mixed $want, string $what): void { if ($got !== $want) { echo "FAIL $what\ngot:  "; var_dump($got); echo 'want: '; var_dump($want); exit(1); } }
/** The error without the namespaces of the two sides, and without the line that PHP adds for its own functions. */
function error(Closure $run): string { try { $run(); } catch (Throwable $e) { return get_class($e) . ': ' . preg_replace('/, called in .*/', '', str_replace(['Types\\', 'Plain\\', 'direct_'], '', $e->getMessage())); } return 'no error'; }

const TYPES = ['Countable&Traversable', '(Countable&Traversable)|null', '(Countable&Traversable)|Stringable|int', 'object|iterable', 'iterable|object|null',
    '(Countable&Traversable)|(Countable&Stringable)|false', '(Countable&Traversable)|string', 'Countable&Traversable&ArrayAccess'];
foreach (TYPES as $i => $type) eval("namespace Plain; use Countable, Traversable, Stringable, ArrayAccess; function typed$i($type \$value): int { return 1; } function typed_result$i(mixed \$value): $type { return \$value; }");
function typed_rest(Countable&Traversable ...$rest): int { return count($rest); }
function typed_reference((Countable&Traversable)|null &$value, Countable &$other): void { $value = null; }
interface Pairs { public function both(Countable&Traversable $value): Countable; }
class TypedBase {
    public (Countable&Traversable)|null $both = null;
    public self|int|null $me = 1;
    public function take(Countable&Traversable $value): Countable { return $value; }
    public function near(TypedBase&Countable $value): bool { return true; }
}
class TypedChild extends TypedBase implements Pairs {
    public (Traversable&Countable)|null $both = null;
    public ?parent $up = null;
    public static (TypedChild&Countable)|false $last = false;
    public function both(Traversable&Countable $value): Countable&Traversable { return $value; }
    public function take(Countable $value): Countable&Traversable { return $value; }
    public function up(parent $value): parent { return $value; }
}

class Counted implements Countable, Stringable { public function count(): int { return 0; } public function __toString(): string { return 'counted'; } }
$values = ['array object' => new ArrayObject, 'iterator' => new ArrayIterator, 'counted' => new Counted, 'object' => new \stdClass, 'generator' => (fn() => yield 1)(),
    'null' => null, 'int' => 5, 'text' => 'a', 'number' => '7', 'false' => false, 'true' => true, 'array' => [], 'float' => 2.0];
// PHP 8.6 shows the class in place of self and parent, but only for classes in PHP code.
$text = fn($type, $class) => preg_replace(['/Types\\\\|Plain\\\\/', '/\bself\b/', '/\bparent\b/'], ['', $class, 'TypedBase'], (string) $type);
foreach (TYPES as $i => $type) {
    foreach (["typed$i", "direct_typed$i", "typed_result$i"] as $name) {
        [$own, $plain] = [new \ReflectionFunction("Types\\$name"), new \ReflectionFunction('Plain\\' . str_replace('direct_', '', $name))];
        check([(string) $own->getParameters()[0]->getType(), (string) $own->getReturnType()], [(string) $plain->getParameters()[0]->getType(), (string) $plain->getReturnType()], "reflection of $name: $type");
        check(get_class($own->getParameters()[0]->getType()), get_class($plain->getParameters()[0]->getType()), "kind of $name: $type");
    }
    foreach ($values as $what => $value) {
        // For a scalar type, PHP accepts null in each extension, with a deprecation message.
        if ($value === null && in_array($i, [2, 6])) continue;
        foreach (["Types\\typed$i", "Types\\direct_typed$i"] as $f) check(error(fn() => $f($value)), error(fn() => "Plain\\typed$i"($value)), "$f($what): $type");
        // PHP converts the results of its own functions, for example 7 to "7". An extension must give the correct type.
        [$own, $plain] = [error(fn() => "Types\\typed_result$i"($value)), error(fn() => "Plain\\typed_result$i"($value))];
        if (!is_scalar($value) && !($value instanceof Counted && $i === 6)) check($own === 'no error', $plain === 'no error', "result $what: $type, $own");
    }
}
$a = new ArrayObject;
check([\Types\typed_rest(), \Types\typed_rest($a, $a)], [0, 2], 'variadic');
check(error(fn() => \Types\typed_rest($a, new Counted)), error(fn() => typed_rest($a, new Counted)), 'variadic error');
check((new \ReflectionFunction('Types\typed_rest'))->getParameters()[0]->isVariadic(), true, 'variadic reflection');
$b = new Counted; \Types\typed_reference($a, $b); check([$a, get_class($b)], [null, Counted::class], 'reference');
$p = (new \ReflectionFunction('Types\typed_reference'))->getParameters();
check([(string) $p[0]->getType(), $p[0]->isPassedByReference(), (string) $p[1]->getType(), $p[1]->isPassedByReference()], ['(Countable&Traversable)|null', true, 'Countable', true], 'reference reflection');

foreach (['Pairs', 'TypedBase', 'TypedChild'] as $class) {
    $all = function (string $class) use ($text) {
        $text0 = $text;
        $c = new \ReflectionClass($class); $out = [];
        $text = fn($type, $class) => $text0($type, substr(strrchr("\\$class", '\\'), 1));
        foreach ($c->getMethods() as $m) $out[$m->name] = [array_map(fn($p) => $text($p->getType(), $m->class), $m->getParameters()), $text($m->getReturnType(), $m->class)];
        foreach ($c->getProperties() as $p) $out['$' . $p->name] = $text($p->getType(), $p->class);
        ksort($out); return $out;
    };
    check($all("Types\\$class"), $all("Plain\\$class"), "reflection of the class $class");
}
$both = new ArrayObject([1]);
foreach (['Types', 'Plain'] as $n) {
    [$base, $child] = ["$n\\TypedBase", "$n\\TypedChild"]; $b = new $base; $c = new $child; $out = [];
    foreach ([$both, new Counted, $b, $c, null, 1] as $i => $v) {
        foreach (['both', 'take', 'up', 'near'] as $method) $out["$method $i"] = error(function () use ($c, $method, $v, &$out) { if ($c->$method($v) !== $v && $method !== 'near') echo "FAIL $method\n"; });
        foreach (['both', 'me', 'up'] as $name) $out["\$$name $i"] = error(function () use ($c, $name, $v) { $c->$name = $v; });
        $out["last $i"] = error(function () use ($child, $v) { $child::$last = $v; });
    }
    eval("namespace {$n}; class Near extends TypedChild implements \\Countable { function count(): int { return 1; } function take(\\Countable|null \$value): \\ArrayObject { return new \\ArrayObject; } }");
    $near = "$n\\Near"; $o = new $near; $child::$last = $o; $out['near'] = [$c->near($o), $child::$last === $o, get_class($o->take(null))]; $out['near error'] = error(fn() => $c->near($b)); $child::$last = false;
    // The two sides name self and parent, and a wrong result, in different ways.
    $same = fn($e) => is_string($e) ? preg_replace(['/^\w+: (\w+::\w+\(\)): (The extension returned|Return value must be) .*/', '/(?<= )(Typed\w+)(::.*)\bself\b/', '/\bparent\b/'], ['wrong result of $1', '$1$2$1', 'TypedBase'], $e) : $e;
    $results[$n] = array_map($same, $out);
}
check($results['Types'], $results['Plain'], 'classes');

// PHP compares the methods of a child class with these types.
require_once __DIR__ . '/child.php';
$run = fn(string $code) => trim((string) shell_exec(escapeshellarg(PHP_BINARY) . ' -n -d display_errors=1 -d html_errors=0 -d extension=' . escapeshellarg(getenv('EXTENSION')) . script($code) . ' 2>&1'));
foreach (['take(Countable&Stringable $value): Countable', 'take(Countable&Traversable $value): Stringable', 'both(ArrayAccess&Countable $value): Countable&Traversable'] as $method) {
    $out = $run("class Bad extends Types\\TypedBase implements Types\\Pairs { public function both(\$value): Countable&Traversable {} public function $method {} }");
    if (str_starts_with($method, 'both')) $out = $run("class Bad implements Types\\Pairs { public function $method {} }");
    check(str_contains($out, "Declaration of Bad::") && str_contains($out, 'must be compatible with Types\\') && str_contains($out, 'Countable&Traversable $value'), true, "$method: $out");
}
$round = function () use ($both, $values) { foreach (TYPES as $i => $_) foreach ($values as $v) error(fn() => "Types\\typed$i"($v)); };
for ($i = 0; $i < 50; $i++) $round();
$before = rss(); for ($i = 0; $i < 500; $i++) $round();
check(rss() - $before < 3000, true, 'memory: ' . (rss() - $before) . ' KB');
echo "intersections OK\n";
