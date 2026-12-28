<?php
// The output must be the same with the extension in C.
use function Types\{text_open, text_read, text_close, text_same, number_open};
function error(Closure $run): string { try { return 'no error: ' . var_export($run(), true); } catch (Throwable $e) { return get_class($e) . ': ' . $e->getMessage(); } }
// The numbers are relative to the first resource: the start of the request can use some numbers.
ob_start(function (string $text) use (&$first) { return preg_replace_callback('/(resource\(|Resource id #)(\d+)/', fn($m) => $m[1] . ($m[2] - $first), $text); });
$a = text_open('first'); $first = get_resource_id($a); $b = text_open(''); $n = number_open();
var_dump($a, $b, $n, get_resource_type($a), get_resource_type($n), get_resource_id($b) - get_resource_id($a), is_resource($a), gettype($a), get_debug_type($a), (bool) $a, (int) $a === get_resource_id($a));
var_dump(text_read($a), text_read($b), text_same($a) === $a, text_same(), text_same(null));
echo "$a\n"; print_r([$a]); echo json_encode(error(fn() => json_encode($a, JSON_THROW_ON_ERROR))), "\n", serialize($a), "\n";
foreach ([$n, STDIN, 5, 'x', null, [], new stdClass, 1.5, true] as $v) { echo error(fn() => text_read($v)), "\n", error(fn() => text_close($v)), "\n", $v === null || is_resource($v) ? '' : error(fn() => text_same($v)), "\n"; }
echo error(fn() => text_read()), "\n", error(fn() => text_read($a, 1)), "\n";
$c = $a; text_close($a);
var_dump($a, $c === $a, get_resource_type($c), is_resource($c), gettype($c), get_debug_type($c), text_same($c) === $a);
echo error(fn() => text_read($c)), "\n", error(fn() => text_close($a)), "\n";
foreach (['text_open', 'text_read', 'text_close', 'text_same', 'number_open'] as $f) echo new ReflectionFunction("Types\\$f");
var_dump(array_map('get_resource_type', array_values(get_resources('types text'))));
unset($b); var_dump(count(get_resources('types text')));
