<?php
/** The memory of this process in KB. The PHP images have no `ps`. */
function rss(): int {
    // Other threads use the same process (tests/threads), so its memory says nothing about this test.
    if (PHP_SAPI === 'frankenphp') return 0;
    $kb = is_readable('/proc/self/status')
        ? (int) preg_replace('/.*^VmRSS:\s*(\d+).*/ms', '$1', file_get_contents('/proc/self/status'))
        : (int) shell_exec('ps -o rss= -p ' . getmypid());
    if ($kb < 1000) { echo "FAIL cannot read the memory of the process\n"; exit(1); }
    return $kb;
}

/**
 * The growth of the PHP memory in bytes and of the memory of the process in KB, while `$work` runs.
 * Under a high load, the memory of the process can grow one time for a different reason. A leak grows each time.
 * So this measures again, at most 3 times, while the growth is more than `$limit` KB.
 */
function growth(callable $work, int $limit): array {
    $most = 0;
    for ($i = 0; $i < 3; $i++) {
        // `rss` comes first, because its first call also uses PHP memory.
        $rss = rss(); $memory = memory_get_usage();
        $work();
        $most = max($most, memory_get_usage() - $memory); $rss = rss() - $rss;
        if ($rss <= $limit) break;
    }
    return [$most, $rss];
}
