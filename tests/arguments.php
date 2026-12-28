<?php
// Prints the result of unusual calls. tests/run.sh compares it with tests/oracle.
class S { function __toString() { return 'żó'; } }
class T { function __toString(): string { throw new Exception('from __toString'); } }
set_error_handler(function ($n, $m) { echo "  [$n] $m\n"; return true; });
$x = 'ref'; $r = &$x;
$calls = [
    ['blood_reverse', []], ['blood_reverse', ['a', 'b']], ['blood_reverse', [12.5]], ['blood_reverse', [null]], ['blood_reverse', [[]]],
    ['blood_reverse', [new S]], ['blood_reverse', [new T]], ['blood_reverse', [new stdClass]], ['blood_reverse', [&$r]], ['blood_reverse', ['data' => 'named']],
    ['blood_count_byte', ['aba', '97']], ['blood_count_byte', ['aba', 'x']], ['blood_count_byte', ['aba', 97.5]], ['blood_count_byte', ['aba', null]], ['blood_count_byte', ['aba', -1]], ['blood_count_byte', ['a', INF]],
    ['blood_levenshtein', ['a']], ['blood_levenshtein', [123, '1x3']], ['blood_levenshtein', [new S, 'z']], ['blood_levenshtein', ['b' => 'x', 'a' => 'xy']], ['blood_levenshtein', ["\xff", "\xff"]],
];
foreach ($calls as $i => [$f, $a]) {
    try { echo "$i $f: ", var_export($f(...$a), true), "\n"; } catch (Throwable $e) { echo "$i $f: ", get_class($e), ': ', $e->getMessage(), "\n"; }
}
eval('declare(strict_types=1); try { blood_reverse(5); } catch (TypeError $e) { echo $e->getMessage(), "\n"; }');
foreach (['blood_reverse', 'blood_count_byte', 'blood_levenshtein'] as $f) echo str_replace('blood_types', 'blood_hello', new ReflectionFunction($f));
$m = memory_get_usage(); for ($i = 0; $i < 100000; $i++) { $z = blood_reverse("abc$i"); try { blood_reverse([]); } catch (TypeError) {} } unset($z, $e);
echo 'memory growth below 1 KB: ', var_export(memory_get_usage() - $m < 1024, true), "\n";
