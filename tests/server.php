<?php
/**
 * Starts the web server of PHP. The server itself takes a free port and prints it. A test that looks for a free port
 * can get the same port as a different test, and then the answers of its server.
 * Gives the process, the address and the file with the output.
 */
function server(array $options, string $page): array {
    $out = tempnam(sys_get_temp_dir(), 'blood');
    $process = proc_open([PHP_BINARY, '-n', ...$options, '-S', '127.0.0.1:0', $page], [1 => ['file', $out, 'a'], 2 => ['file', $out, 'a']], $pipes);
    // At most 30 seconds for the start.
    for ($i = 0; $i < 1500 && !preg_match('~\(http://(127\.0\.0\.1:\d+)\) started~', file_get_contents($out), $found) && proc_get_status($process)['running']; $i++) usleep(20000);
    if (!$found) { echo "FAIL the server does not start\n"; readfile($out); proc_terminate($process); exit(1); }
    return [$process, $found[1], $out];
}
