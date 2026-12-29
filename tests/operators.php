<?php
// All operators, comparisons and casts of Types\Amount. The output must be the same as with the class in C.
use Types\Amount;
class More extends Amount { public string $x = 'x'; public function __toString(): string { return "more $this->n"; } }
class Text { public function __toString(): string { return 'text'; } }
set_error_handler(function ($kind, $message) { echo "  [$kind $message]"; return true; });
function show(mixed $v): string { return is_object($v) ? get_class($v) . (isset($v->n) ? "($v->n)" : '') : var_export($v, true); }
function run(string $code, mixed $a, mixed $b): void {
    echo $code, ' ', show($a), ' ', show($b), ' =>';
    try { $r = null; eval("$code;"); echo ' ', show($r), ' a=', show($a), ' b=', show($b); }
    catch (Throwable $e) { echo ' ', get_class($e), ': ', $e->getMessage(), ' at ', $e->getLine(), ' a=', show($a); }
    echo "\n";
}
$values = [new Amount(7), new Amount(0), new Amount(-3), new More(7), 7, 0, -3, 2.5, '7', 'abc', '', null, true, false, [], [1], new stdClass, new Text];
foreach ($values as $i => $a) foreach ($values as $j => $b) {
    if (!$a instanceof Amount && !$b instanceof Amount) continue;
    foreach (['+', '-', '*', '/', '%', '<<', '>>', '.', '|', '&', '^', '**', '==', '!=', '===', '<', '<=', '>', '>=', '<=>', 'xor', '&&', '||', '??'] as $op) run("\$r = (\$a $op \$b)", $a, $b);
    foreach (['+', '-', '*', '/', '%', '<<', '>>', '.', '|', '&', '^', '**'] as $op) run("\$a $op= \$b; \$r = \$a", $a, $b);
}
foreach ($values as $a) if ($a instanceof Amount) {
    foreach (['~$a', '-$a', '+$a', '!$a', '$a++', '$a--', '++$a', '--$a', '(int) $a', '(float) $a', '(bool) $a', '(string) $a', '(array) $a', '"<$a>"', 'intval($a)', 'intdiv(20, (int) $a)', 'strlen($a)', 'abs($a)', 'round($a)', 'is_numeric($a)', 'in_array($a, [7])', 'in_array(7, [$a], true)', 'array_sum([$a, 1])', 'max($a, 3)', 'str_repeat("x", $a)', 'settype($a, "int") . $a', 'match(true) { $a == 7 => "seven", default => "other" }', '$a ? 1 : 2', 'number_format($a)', '[5, 6, 7, 8, 9, 10, 11, 12][$a]', 'clone $a'] as $code) run("\$r = $code", $a, null);
}
$list = [new Amount(5), 3, new Amount(-2), new More(4), new Amount(3), 9];
sort($list); echo implode(' ', array_map('show', $list)), "\n";
usort($list, fn($a, $b) => $b <=> $a); echo implode(' ', array_map('show', $list)), "\n";
echo implode(' ', array_map('show', array_unique([new Amount(1), new Amount(1), new Amount(2)], SORT_REGULAR))), "\n";
// In a loop, with a reference, and in a property and an array.
$sum = new Amount(0); for ($i = 0; $i < 1000; $i++) $sum += $i; echo show($sum), "\n";
$r = new Amount(1); $s = &$r; $s += 5; echo show($r), "\n";
$o = new stdClass; $o->a = new Amount(1); $o->a .= 5; $o->b = [new Amount(2)]; $o->b[0] **= 3; $o->b[0]++; echo show($o->a), show($o->b[0]), "\n";
var_dump(new Amount(5));
// PHP calculates constant expressions with other functions than normal code.
const NOT = [!new Amount(5), !new Amount(0), !!new Amount(5), !new More(7)]; var_dump(NOT);
const OTHERS = [~new Amount(5), -new Amount(5), +new Amount(5), new Amount(5) + 1, 1 . new Amount(5), new Amount(5) xor true, new Amount(5) && false, new Amount(0) || false, new Amount(5) ?: 1, new Amount(5) <=> 4, new Amount(5) == 5];
echo implode(' ', array_map('show', OTHERS)), "\n";
function not($x = !new Amount(5), $y = !new Amount(0)) { static $z = !new Amount(3); var_dump($x, $y, $z); } not(); not();
