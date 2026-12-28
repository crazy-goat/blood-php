<?php
/** The memory of this process in KB. The PHP images have no `ps`. */
function rss(): int {
    $kb = is_readable('/proc/self/status')
        ? (int) preg_replace('/.*^VmRSS:\s*(\d+).*/ms', '$1', file_get_contents('/proc/self/status'))
        : (int) shell_exec('ps -o rss= -p ' . getmypid());
    if ($kb < 1000) { echo "FAIL cannot read the memory of the process\n"; exit(1); }
    return $kb;
}
