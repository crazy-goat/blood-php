<?php
// The example pkg/search.
use Example\SearchIndex;
require __DIR__ . '/rss.php';
function check(mixed $got, mixed $want, string $what): void { if ($got !== $want) { echo "FAIL $what\ngot:  "; var_dump($got); echo 'want: '; var_dump($want); exit(1); } }
function error(Closure $run): string { try { $run(); } catch (Throwable $e) { return get_class($e) . ': ' . $e->getMessage(); } return 'no error'; }
function ids(SearchIndex $index, string $query, int $limit = 10): string { return implode(' ', array_column($index->search($query, $limit), 'id')); }
$index = new SearchIndex;
$index->add('fast', 'A fast goat runs.'); $index->add('farm', 'The goat, the cow and the horse live on a farm.'); $index->add('7', 'Żółty KOT i kot');
check([count($index), ids($index, 'goat'), ids($index, 'GOAT farm'), ids($index, 'kot'), ids($index, 'dog'), ids($index, '')], [3, 'fast farm', 'farm fast', '7', '', ''], 'search');
check(ids($index, 'goat', 1), 'fast', 'limit');
// BM25 for one of three texts, with n = 2, 4 words and an average of 19 / 3 words.
$rows = $index->search('kot'); $want = log(1 + 2.5 / 1.5) * 2 * 2.2 / (2 + 1.2 * (0.25 + 0.75 * 4 / (19 / 3)));
check([array_keys($rows[0]), $rows[0]['id'], abs($rows[0]['score'] - $want) < 1e-9], [['id', 'score'], '7', true], 'score');
$index->add('fast', 'Now a cat.'); check([count($index), ids($index, 'goat'), ids($index, 'cat')], [3, 'farm', 'fast'], 'replace');
$copy = clone $index; check([$index->remove('farm'), $index->remove('farm'), ids($index, 'goat'), count($index), ids($copy, 'goat'), count($copy)], [true, false, '', 2, 'farm', 3], 'remove and clone');
check(error(fn() => $index->add('x', "\xff")), 'ValueError: Example\SearchIndex::add(): Argument #2 ($text) must be valid UTF-8', 'text');
$other = new SearchIndex; $other->add("\u{FFFD}", 'goat');
check(error(fn() => $other->remove("\xff")), 'ValueError: Example\SearchIndex::remove(): Argument #1 ($id) must be valid UTF-8', 'remove a wrong id');
check(error(fn() => $other->search("\xff")), 'ValueError: Example\SearchIndex::search(): Argument #1 ($query) must be valid UTF-8', 'query');
check(count($other), 1, 'the other text stays');
check(error(fn() => $index->search('a', 0)), 'ValueError: Example\SearchIndex::search(): Argument #2 ($limit) must be greater than 0', 'limit 0');
check(str_starts_with(error(fn() => serialize($index)), "Exception: Serialization of 'Example\\SearchIndex' is not allowed"), true, 'serialize');

// The same results as a simple loop, for 500 texts from a fixed list of words.
mt_srand(1); $texts = []; $index = new SearchIndex;
for ($i = 0; $i < 500; $i++) { $texts["t$i"] = implode(' ', array_map(fn() => 'w' . mt_rand(1, 60), range(1, mt_rand(1, 30)))); $index->add("t$i", $texts["t$i"]); }
for ($i = 0; $i < 500; $i += 3) { $index->remove("t$i"); unset($texts["t$i"]); }
foreach (['w1', 'w7 w9', 'w60 w1 w2'] as $query) {
    $want = array_keys(array_filter($texts, fn($t) => array_intersect(explode(' ', $query), explode(' ', $t)) !== [])); $got = array_column($index->search($query, 1000), 'id');
    $scores = array_column($index->search($query, 1000), 'score'); $sorted = $scores; rsort($sorted); sort($want); sort($got);
    check([$got, $scores], [$want, $sorted], "500 texts: $query");
}
$round = function () { $i = new SearchIndex; for ($n = 0; $n < 100; $n++) $i->add("$n", str_repeat("word$n text ", 50)); $j = clone $i; $j->search('text'); };
for ($i = 0; $i < 20; $i++) $round();
// One index has about 80 KB, so 100 lost copies are about 8000 KB.
$before = rss(); for ($i = 0; $i < 100; $i++) $round();
check(rss() - $before < 2000, true, 'memory: ' . (rss() - $before) . ' KB');
echo "search OK\n";
