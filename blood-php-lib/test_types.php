<?php
// Calls the blood_types extension with many values and prints the results.
// test_types.expected holds the output of the same extension written in C.
set_error_handler(function ($n, $m) { echo "  [$n] $m\n"; return true; });
class S { function __toString() { return '12'; } }
function call(string $f, array $a): void {
    try { $r = $f(...$a); echo $f, ' ', json_encode($a, JSON_PARTIAL_OUTPUT_ON_ERROR | JSON_PRESERVE_ZERO_FRACTION), ' => '; var_dump($r); }
    catch (Throwable $e) { echo $f, ' ', get_class($e), ': ', $e->getMessage(), "\n"; }
}
$values = [null, true, false, 0, -3, PHP_INT_MAX, 1.0, 1.5, -0.0, 1e300, NAN, INF, '', '0', '12', '1.5', ' 7', '7 ', '7x', 'abc', "a\0b", [], new S, new stdClass];
foreach (['types_int', 'types_float', 'types_bool', 'types_string'] as $f) foreach ($values as $v) call($f, [$v]);
$good = [1, 1.5, true, 's'];
foreach (['types_scalar', 'types_maybe'] as $f) for ($i = 0; $i < 4; $i++) foreach ($values as $v) { $a = $good; $a[$i] = $v; call($f, $a); }
foreach ([[], ['a'], ['a', 1], ['a', 1, 1], ['a', 1, 1, 0], ['a', 1, 1, 0, 'n'], ['a', 1, 1, 0, null, 't'], ['a', 1, 1, 0, null, 't', null], ['a', 1, 1, 0, null, 't', 1, 2],
    ['first' => 'a', 'm' => 9], ['first' => 'a', 't' => 'T'], ['first' => 'a', 'n' => 'N', 'b' => false], ['i' => 3], ['a', 'zz' => 1], ['a', null]] as $a) call('types_optional', $a);
foreach ([[], ['last' => 1], ['s' => 'x'], [1, 2, "\0", 4]] as $a) call('types_special', $a);
call('types_void', []); call('types_void', [1]);
eval('declare(strict_types=1); foreach (["types_int", "types_float", "types_bool", "types_string"] as $f) foreach ([1, 1.5, true, "1", null] as $v)
    try { echo "strict $f "; var_dump($f($v)); } catch (TypeError $e) { echo $e->getMessage(), "\n"; }');
foreach (['scalar', 'maybe', 'optional', 'special', 'int', 'float', 'bool', 'string', 'void'] as $f) echo $r = new ReflectionFunction("types_$f");
foreach ((new ReflectionFunction('types_special'))->getParameters() as $p) var_dump($p->getDefaultValue());
