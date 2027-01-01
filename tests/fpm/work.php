<?php
// The checks of one request, for PHP-FPM and for tests/threads.
function need(bool $ok, string $what): void { if (!$ok) { echo "FAIL $what"; exit; } }
function work(): void {
    $i = mt_rand();
    need(blood_levenshtein("zażółć$i", "zazolc$i") === 4, 'levenshtein');
    need(blood_reverse("a$i") === strrev("a$i"), 'reverse');
    need(blood_count_byte(str_repeat('ab', 500), 97) === 500, 'count');
    $a = ["k$i" => [$i, 1.5, null, ["x$i" => true]], 7 => "v$i", 'long' => str_repeat("$i", 100)];
    need(types_array($a) === $a, 'array');
    need(types_optional("s$i", m: $i) === 'string ' . strlen("s$i") . " s$i;int -5;float 4611686018427387904;bool true;null;string 9 it's \\ ok;int $i;", 'optional');
    $o = new Blood\Counter($i, "l$i"); $o->add(2); $p = clone $o; $p->add();
    need((string) $o === "l$i: " . ($i + 2) && $p->history() === [$i, $i + 2] && unserialize(serialize($p)) == $p, 'class');
    need((new BloodBag)->items === [] && (new Blood\Counter)->label === 'none', 'class defaults');
    try { types_int("x$i"); need(false, 'no TypeError'); } catch (TypeError) {}
    // The file of the last request is gone. One request can call this function more than one time.
    static $first = true; need(!$first || !file_exists('types-mem://page'), 'stream of a different request'); $first = false;
    need(file_put_contents('types-mem://page', "$i") === strlen("$i") && file_get_contents('types-mem://page') === "$i", 'stream');
    need(Types\shared_number() > 7, 'shared value');
    $o = new Types\Rows([$i]); $o['k'] = "v$i"; $r = ''; foreach ($o as $k => $v) $r .= "$k=$v,";
    need($r === "0=$i,k=v$i," && $o[0] === $i && !isset($o['none']), 'elements');
    $o = new stdClass; need(types_array([$o]) === [$o] && Types\create('ArrayObject', [$i])[0] === $i, 'objects');
    try { Types\object2($o); need(false, 'no TypeError'); } catch (TypeError) {}
}
