<?php
// Compares blood_levenshtein() with a separate PHP implementation, then measures time and memory.
function lev(string $a, string $b): int {
    $a = $a === '' ? [] : preg_split('//u', $a, -1, PREG_SPLIT_NO_EMPTY);
    $b = $b === '' ? [] : preg_split('//u', $b, -1, PREG_SPLIT_NO_EMPTY);
    $p = range(0, count($b));
    foreach ($a as $i => $c) {
        $r = [$i + 1];
        foreach ($b as $j => $d) $r[] = min($p[$j] + ($c === $d ? 0 : 1), $p[$j + 1] + 1, $r[$j] + 1);
        $p = $r;
    }
    return $p[count($b)];
}
function check(int $got, int $want, string $what): void {
    if ($got !== $want) { echo "FAIL $what: got $got, want $want\n"; exit(1); }
}
foreach ([['', '', 0], ['', 'żółw', 4], ['kitten', 'sitting', 3], ['zażółć', 'zazolc', 4], ['😀a', '😁a', 1], ["a\0b", 'ab', 1]] as [$a, $b, $w])
    check(blood_levenshtein($a, $b), $w, json_encode([$a, $b]));
mt_srand(1);
$al = ['a', 'b', 'ż', 'ó', '漢', '😀', "\0"];
$rnd = function (int $max) use ($al) { $s = ''; for ($n = mt_rand(0, $max); $n > 0; $n--) $s .= $al[mt_rand(0, 6)]; return $s; };
for ($i = 0; $i < 5000; $i++) { $a = $rnd(30); $b = $rnd(30); check(blood_levenshtein($a, $b), lev($a, $b), json_encode([$a, $b])); }
echo "5006 comparisons OK\n";
foreach ([["\xff", 'a'], ['a', "\xc3"]] as [$a, $b])
    try { blood_levenshtein($a, $b); echo "FAIL no exception\n"; exit(1); } catch (ValueError $e) { echo $e->getMessage(), "\n"; }

$a = str_repeat('zażółć gęślą ', 80); $b = str_repeat('zazolc gesla ', 80);
$time = function (callable $f, int $n) use ($a, $b) { $t = hrtime(true); for ($i = 0; $i < $n; $i++) $f($a, $b); return (hrtime(true) - $t) / $n / 1e6; };
check(blood_levenshtein($a, $b), lev($a, $b), 'long');
$time('blood_levenshtein', 5);
printf("1040 x 1040 characters: Blood %.3f ms, PHP %.3f ms\n", $time('blood_levenshtein', 100), $time('lev', 5));
printf("built-in levenshtein() on ASCII (bytes): %.3f ms\n", $time(fn($a, $b) => levenshtein($b, strrev($b)), 100));
printf("Blood, same ASCII input: %.3f ms\n", $time(fn($a, $b) => blood_levenshtein($b, strrev($b)), 100));
$rss = fn() => (int)shell_exec('ps -o rss= -p ' . getmypid());
$r = $rss(); for ($i = 0; $i < 300000; $i++) blood_levenshtein('zażółć', 'zazolc'); for ($i = 0; $i < 300; $i++) blood_levenshtein($a, $b);
$growth = $rss() - $r; printf("RSS growth after 300300 calls: %d KB\n", $growth); if ($growth > 1024) { echo "FAIL memory\n"; exit(1); }
