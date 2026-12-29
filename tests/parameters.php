<?php
// Compares union types, references and variadic parameters with the same functions in PHP.
// The list is the same as in pkg/types/types.blood.
$types = ['int|string', 'int|float', 'float|string', 'int|bool', 'string|bool', 'float|bool', 'int|float|bool', 'int|float|string|bool',
    'int|false', 'string|false', 'true', 'false', 'null', 'mixed', 'array|string', 'array|int|null', 'int|string|null', '?float', 'array|bool'];
final class Text { function __toString(): string { return 'text'; } }
$values = [null, true, false, 0, 7, -1, PHP_INT_MAX, 0.0, 1.0, 1.5, 1e20, NAN, INF, '', '5', ' 5', '5 ', '5.5', '1e3', '1e30', 'abc', '5abc', [], [1], new Text, new stdClass];
set_error_handler(function ($level, $message) { global $warnings; $warnings[] = [$level, $message]; return true; });

function fail(string $what, mixed $got, mixed $want): never { echo "FAIL $what\n"; var_dump($got, $want); exit(1); }
function same(string $what, mixed $got, mixed $want): void { if (serialize($got) !== serialize($want)) fail($what, $got, $want); }
/** The result or the error, and the warnings. */
function attempt(callable $call): array {
    global $warnings;
    $warnings = [];
    try { $result = $call(); } catch (Throwable $e) {
        $message = preg_replace('/^[^(]*\(\): |, called in .*$/s', '', $e->getMessage());
        $result = [get_class($e), $message];
    }
    return [$result, $warnings];
}
function signature(string $function): array {
    $f = new ReflectionFunction($function);
    return [(string) $f->getReturnType(), $f->getNumberOfRequiredParameters(), $f->isVariadic(), array_map(fn($p) => [$p->getName(), (string) $p->getType(),
        $p->isOptional(), $p->isVariadic(), $p->isPassedByReference(), $p->allowsNull()], $f->getParameters())];
}
// Calls from a file with and without strict types.
foreach (['', 'declare(strict_types=1);'] as $i => $strict) eval("$strict
    function call$i(\$f, \$v) { return \$f(\$v); }
    function change$i(\$f, &\$v, \$new) { return \$f(\$v, \$new); }");

foreach ($types as $i => $type) {
    eval("function union$i($type \$v): mixed { return \$v; }
        function ref$i($type &\$v, mixed \$new): mixed { \$old = \$v; \$v = \$new; return \$old; }");
    // A function of an extension uses the strict types of its caller, also for a typed property.
    eval("declare(strict_types=1); function strict_ref$i($type &\$v, mixed \$new): mixed { \$old = \$v; \$v = \$new; return \$old; }");
    foreach (['union', 'ref'] as $kind) same("signature of $kind $type", signature("Types\\$kind$i"), signature("$kind$i"));
    foreach ($values as $value) foreach (['call0', 'call1'] as $strict => $call) {
        $what = "$type, strict $strict, " . print_r($value, true);
        // Objects have their own step in the roadmap.
        if ($type === 'mixed' && is_object($value)) continue;
        // For null, PHP has a different rule for its own functions: it is deprecated for a scalar type.
        $deprecated = $value === null && !$strict && preg_match('/\b(int|float|string|bool)\b/', $type) && !preg_match('/null|\?|mixed/', $type);
        if (!$deprecated) same($what, attempt(fn() => $call("Types\\union$i", $value)), attempt(fn() => $call("union$i", $value)));
        foreach ([null, 3, 'new', [2]] as $new) {
            if ($deprecated) continue;
            [$a, $b] = [$value, $value];
            $change = "change$strict";
            same("reference $what", attempt(function () use (&$a, $change, $i, $new) { return $change("Types\\ref$i", $a, $new); }),
                attempt(function () use (&$b, $change, $i, $new) { return $change("ref$i", $b, $new); }));
            same("variable after $what", $a, $b);
        }
    }
}
$message = 'Types\union0(): Passing null to parameter #1 ($v) of type string|int is deprecated';
same('null', attempt(fn() => Types\union0(null)), [0, [[E_DEPRECATED, $message]]]);
// The first possible type in the order int, float, string, bool.
foreach (['int|float' => 0, 'float|string' => 0.0, 'string|bool' => '', 'float|bool' => 0.0, 'int|float|string|bool' => 0, 'string|false' => '', 'array|string' => '', 'array|bool' => false] as $type => $want) {
    same("null for $type", attempt(fn() => ('Types\\union' . array_search($type, $types))(null))[0], $want);
}
foreach (['true', 'false', 'array|int|null'] as $type) {
    $i = array_search($type, $types);
    same("null for $type", attempt(fn() => "Types\\union$i"(null)), attempt(fn() => "union$i"(null)));
}
foreach ([new stdClass, STDOUT] as $v) {
    same('object for mixed', Types\union13($v), $v);
}

// An int for a float, and each callable, as in PHP.
function to_float(mixed $v): float { return $v; }
function to_maybe_float(mixed $v): ?float { return $v; }
function to_float_string(mixed $v): float|string { return $v; }
function to_callable(mixed $v): callable { return $v; }
final class Callee { static function shared(): void {} function own(): void {} }
foreach (['to_float', 'to_maybe_float', 'to_float_string'] as $f) {
    foreach ([3, PHP_INT_MAX, 1.5] as $v) same("$f $v", attempt(fn() => "Types\\$f"($v)), attempt(fn() => $f($v)));
}
same('null for ?float', Types\to_maybe_float(null), to_maybe_float(null));
foreach ([fn() => 1, strlen(...), 'strlen', 'Callee::shared', ['Callee', 'shared'], [new Callee, 'own']] as $i => $v) {
    if (Types\to_callable($v) !== to_callable($v)) fail("callable $i", Types\to_callable($v), $v);
}
foreach (['no_such_function', ['Callee', 'none'], new stdClass, 5] as $i => $v) {
    same("not callable $i", attempt(fn() => Types\to_callable($v))[0], ['Error', 'The extension returned a value of a wrong type']);
}
$floats = new Types\Floats;
$floats->set(3);
same('int for a float property', $floats->value, 3.0);

// A typed property that uses the variable.
final class Typed { public int $number = 1; public ?string $text = 'a'; public float $float = 1.5; }
foreach ([['number', 5, 1], ['number', '6', 1], ['number', 'x', 1], ['text', 'b', 14], ['text', 3, 14], ['text', [1], 13], ['float', 2, 13], ['number', 3, 14], ['number', null, 13]] as [$name, $new, $i]) {
    [$a, $b] = [new Typed, new Typed];
    foreach ([0, 1] as $strict) {
        $change = "change$strict";
        $got = attempt(function () use ($a, $change, $name, $new, $i) { return $change("Types\\ref$i", $a->$name, $new); });
        $want = attempt(function () use ($b, $change, $name, $new, $i, $strict) { return $change(($strict ? "strict_ref" : "ref") . $i, $b->$name, $new); });
        same("property $name, strict $strict", $got, $want);
        same("property $name after the change, strict $strict", $a, $b);
    }
}

// Variadic parameters.
function rest(string $first, int ...$rest): string { return values(func_get_args()); }
function rest_optional(string $first = 'x', ?int $second = 2, int|string ...$rest): string { return values([$first, $second, ...$rest]); }
function rest_refs(mixed $new, mixed &...$vars): int { foreach ($vars as &$v) $v = $new; return count($vars); }
function values(array $values): string {
    return implode('', array_map(fn($v) => match (gettype($v)) { 'NULL' => 'null;', 'integer' => "int $v;", 'string' => 'string ' . strlen($v) . " $v;" }, $values));
}
foreach (['rest', 'rest_optional', 'rest_refs'] as $f) same("signature of $f", signature("Types\\$f"), signature($f));
foreach ([['a'], ['a', 1], ['a', 1, 2, '3', 4], ['a', 1, 'x'], ['a', 1, 2, 3, []], range(1, 200)] as $arguments) {
    // PHP gives the name of the parameter only for its own functions.
    $clean = fn($r) => str_replace(' ($rest)', '', serialize($r));
    same('rest', $clean(attempt(fn() => Types\rest(...$arguments))), $clean(attempt(fn() => rest(...$arguments))));
    same('rest_optional', $clean(attempt(fn() => Types\rest_optional(...$arguments))), $clean(attempt(fn() => rest_optional(...$arguments))));
}
same('no arguments', Types\rest_optional(), rest_optional());
same('named argument', Types\rest_optional(second: 9), rest_optional(second: 9));
same('too few', attempt(fn() => Types\rest())[0], ['ArgumentCountError', 'Types\rest() expects at least 1 argument, 0 given']);
same('unknown named argument', Types\rest('a', other: 1), rest('a', other: 1));
same('no variadic parameter', attempt(fn() => Types\is_even(2, other: 1))[0], ['Error', 'Unknown named parameter $other']);
$a = 1; $list = ['k' => 2, 'other' => 3];
same('rest_refs', Types\rest_refs([1], $a, $list['k'], $list['new'], $missing), 4);
same('rest_refs', [$a, $list, $missing], [[1], ['k' => [1], 'other' => 3, 'new' => [1]], [1]]);

// Optional references.
same('output', [Types\output('a'), Types\output('a', last: 1), Types\output('a', $parts, 7), $parts], [2, 2, 2, ['a', 7]]);
$parts = ['old'];
same('error after a change', [attempt(fn() => Types\output('', $parts))[0], $parts], [['ValueError', 'Argument #1 ($text) must not be empty'], ['old']]);
$copy = $parts; Types\output('b', $parts); same('copy of the variable', $copy, ['old']);
same('call_user_func', attempt(fn() => call_user_func('Types\output', 'a', [])), [2, [[E_WARNING, 'Types\output(): Argument #2 ($parts) must be passed by reference, value given']]]);
$arguments = ['z', &$parts]; call_user_func_array('Types\output', $arguments); same('call_user_func_array', $parts, ['z', 5]);

// Methods and properties.
final class Mixer {
    public int|string|null $union = 1; public mixed $any = 'any'; public null $nothing = null; public true $yes = true; public string|false $maybe = false;
    function swap(int $number, mixed &$value): mixed {
        $name = ['union', 'any', 'nothing', 'yes', 'maybe'][$number];
        [$this->$name, $value] = [$value, $this->$name];
        return func_num_args();
    }
    function fill(mixed $new, mixed &...$vars): int { foreach ($vars as &$v) $v = $new; return count($vars); }
    function fail(mixed &$value): int { throw new Error('no change'); }
    static function replace(int|string &$v, mixed $new): mixed { $old = $v; $v = $new; return $old; }
    static function fill_all(mixed $new, mixed &...$vars): int { foreach ($vars as &$v) $v = $new; return count($vars); }
}
$class = fn($c) => [array_map(fn($p) => [$p->getName(), (string) $p->getType(), $p->getDefaultValue()], (new ReflectionClass($c))->getProperties()),
    array_map(fn($m) => [$m->getName(), $m->isStatic(), (string) $m->getReturnType(), array_map(fn($p) => [$p->getName(), (string) $p->getType(),
        $p->isVariadic(), $p->isPassedByReference()], $m->getParameters())], (new ReflectionClass($c))->getMethods())];
same('signatures of Mixer', $class(Types\Mixer::class), $class(Mixer::class));
[$got, $want] = [new Types\Mixer, new Mixer];
foreach ([0 => [5, 'text', null], 1 => [1.5, [1, 'a' => null], true], 2 => [null], 3 => [true], 4 => ['text', false]] as $number => $list) {
    foreach ($list as $value) {
        [$a, $b] = [$value, $value];
        same("swap $number", attempt(function () use ($got, $number, &$a) { return $got->swap($number, $a); }), attempt(function () use ($want, $number, &$b) { return $want->swap($number, $b); }));
        same("variable after swap $number", $a, $b);
        same("properties after swap $number", (array) $got, (array) $want);
    }
}
// PHP refuses these values, and neither the property nor the variable changes.
foreach ([[0, 1.5, 'union'], [0, true, 'union'], [2, 1, 'nothing'], [3, false, 'yes'], [4, true, 'maybe'], [4, null, 'maybe']] as [$number, $value, $name]) {
    [$a, $before] = [$value, (array) $got];
    same("wrong value for $name", attempt(function () use ($got, $number, &$a) { return $got->swap($number, $a); })[0],
        ['Error', "The extension set property \$$name to a value of a wrong type"]);
    same("no change of $name", [$a, (array) $got], [$value, $before]);
}
foreach ([['union', '7'], ['union', 1.5], ['union', []], ['any', 1.5], ['nothing', 0], ['yes', false], ['yes', 1], ['maybe', true], ['maybe', 3], ['maybe', false]] as [$name, $value]) {
    $set = fn($o) => attempt(function () use ($o, $name, $value) { $o->$name = $value; return $o->$name; });
    same("PHP code sets $name", str_replace('Types\\', '', print_r($set($got), true)), print_r($set($want), true));
}
foreach (['Types\Mixer', 'Mixer'] as $i => $c) {
    $o = new $c; [$a, $b, $s] = [1, ['x' => 2], '5'];
    $r[$i] = [$o->fill('n', $a, $b['x'], $b['y']), $a, $b, $o->fill('n'), $c::replace($s, [1]), $s, $c::fill_all(null, $a, $s), $a, $s,
        attempt(function () use ($c) { $x = []; return $c::replace($x, 1); })];
    $x = 'old'; $r[$i][] = [attempt(function () use ($o, &$x) { return $o->fail($x); }), $x, $o->union];
}
same('methods with references', $r[0], $r[1]);

// Results.
same('true', Types\is_even(2), true);
$wrong = fn($f) => ['Error', 'The extension returned a value of a wrong type'];
same('false for true|string', attempt(fn() => Types\is_even(1))[0], $wrong('is_even'));
same('never', attempt(fn() => Types\stop())[0], $wrong('stop'));
same('type never', (string) (new ReflectionFunction('Types\stop'))->getReturnType(), 'never');
$error = attempt(fn() => Types\not_a_reference(5))[0];
if ($error[0] !== 'Error' || !str_contains($error[1], 'assertion_failed in php:php.Args.set')) fail('set without a reference', $error, null);

// Memory: the values of the variables have the correct reference counts.
$run = function () { for ($i = 0; $i < 2000; $i++) { $v = str_repeat('x', 100); $p = [$v]; Types\ref13($v, $p); Types\output($v[0][0], $p); Types\rest_refs('y', $v, $p); } };
$run(); $before = memory_get_usage(); $run();
if (memory_get_usage() - $before > 1000) fail('memory', memory_get_usage() - $before, 0);

// Default values that are not literals. PHP calculates them in each call.
eval('final class PlainDefaults {
    const LIMIT = 7;
    static function limit(int $n = self::LIMIT * 2): int { return $n; }
}
function defaults(int $order = SORT_ASC, array $keys = ["id", "n" => PHP_INT_SIZE], Types\Suit $suit = Types\Suit::Spades,
    int $flags = 1 | E_ERROR << 2, float $f = PHP_INT_SIZE, string $text = "a" . "b"): array { return func_get_args() ?: [$order, $keys, $suit, $flags, $f, $text]; }');
$values = fn(string $f) => array_map(fn($p) => [$p->getName(), $p->isOptional(), $p->getDefaultValue()], (new ReflectionFunction($f))->getParameters());
foreach (['Types\\defaults', 'Types\\direct_expressions'] as $f) {
    same("reflection of $f", $values($f), $values('defaults'));
    same("call of $f", $f(), defaults());
    same("named argument of $f", $f(text: 'z'), defaults(text: 'z'));
    same("some arguments of $f", $f(3, ['x']), [3, ['x'], ...array_slice(defaults(), 2)]);
}
same('self', [Types\Defaults::limit(), (new ReflectionMethod('Types\\Defaults', 'limit'))->getParameters()[0]->getDefaultValue()], [PlainDefaults::limit(), 14]);
same('wrong type', attempt(fn() => Types\wrong_default())[0][0], TypeError::class);
// An error of the evaluation goes to the caller. Later, the same call can succeed.
same('unknown', attempt(fn() => Types\later_default())[0], [Error::class, 'Class "Types\Later" not found']);
spl_autoload_register($loader = function (string $name) { if ($name === 'Types\\Later') throw new LogicException('no'); });
same('autoload', attempt(fn() => Types\later_default())[0], [LogicException::class, 'no']);
spl_autoload_unregister($loader);
eval('namespace Types; class Later { const VALUE = ["later", false]; }');
same('later', Types\later_default(), ['later', false]);
for ($i = 0; $i < 3; $i++) { Types\defaults(); Types\direct_expressions(); Types\later_default(); }
$before = memory_get_usage();
for ($i = 0; $i < 1000; $i++) { Types\defaults(); Types\direct_expressions(); Types\later_default(); attempt(fn() => Types\wrong_default()); }
if (memory_get_usage() - $before > 2000) fail('memory', memory_get_usage() - $before, 0);
echo "parameters OK\n";
