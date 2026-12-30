<?php
require __DIR__ . '/rss.php';
// Arrays do not leave memory after a call. A new process has no free memory that hides a small leak.
$cases = [
    'copy' => fn($i) => types_array(["k$i" => ["a$i", [$i]], 5 => "v$i"]),
    'direct' => fn($i) => Types\direct_rebuild(["k$i" => ["a$i", [$i]], 5 => "v$i"]),
    'direct change' => fn($i) => Types\direct_change(["a$i"], "b$i"),
    'items' => fn($i) => Types\pushed_items(),
];
foreach ($cases as $name => $run) {
    for ($i = 0; $i < 5000; $i++) $run($i);
    [$memory, $rss] = growth(function () use ($run) { for ($i = 0; $i < 100000; $i++) $run($i); }, 1024);
    // 1024 KB for 100,000 calls is about 10 bytes for each call.
    if ($memory > 100 || $rss > 1024) { echo "FAIL $name: $memory bytes, RSS $rss KB\n"; exit(1); }
}
echo "array memory OK\n";
