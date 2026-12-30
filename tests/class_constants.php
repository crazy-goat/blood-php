<?php
// Class constants with the value of a different constant. The checks also run in the built-in server, because
// a defect with a child class in PHP code shows only in the next request.

// opcache of these versions destroys memory when a child class inherits such a constant (docs/limits.md).
$defect = PHP_VERSION_ID < 80220 || PHP_VERSION_ID >= 80300 && PHP_VERSION_ID < 80308;
if ($defect && ini_get('opcache.enable_cli')) { echo "skip\n"; exit; }
require __DIR__ . '/class_constants_page.php';

$server = function (array $flags) {
    $out = tempnam(sys_get_temp_dir(), 'blood');
    $try = 0;
    do {
        // A free port. A different process can take it before the server, so this can need a second try.
        $socket = stream_socket_server('tcp://127.0.0.1:0');
        $address = stream_socket_get_name($socket, false);
        fclose($socket);
        $command = [PHP_BINARY, '-n', ...$flags, '-d', 'extension=' . getenv('TYPES_EXTENSION'), '-S', $address, __DIR__ . '/class_constants_page.php'];
        $process = proc_open($command, [1 => ['file', $out, 'w'], 2 => ['file', $out, 'a']], $pipes);
        $answers = [];
        // At most 30 seconds for the start.
        for ($i = 0; $i < 600 && count($answers) < 20 && proc_get_status($process)['running']; $i++) {
            $answer = @file_get_contents("http://$address/");
            if ($answer === false && !$answers) { usleep(50000); continue; }
            $answers[] = $answer;
        }
    } while (++$try < 5 && !$answers && str_contains(file_get_contents($out), 'Failed to listen') && proc_close($process) !== null);
    $running = proc_get_status($process)['running'];
    proc_terminate($process);
    proc_close($process);
    if (!$running || $answers !== array_fill(0, 20, "ok\n")) { echo 'FAIL server ', implode(' ', $flags), "\n"; var_dump(array_unique($answers)); readfile($out); exit(1); }
    unlink($out);
};

$server(['-d', 'opcache.enable=0']);
if ($defect) exit;
$server(['-d', 'zend_extension=opcache', '-d', 'opcache.enable=1', '-d', 'opcache.file_update_protection=0']);
if (function_exists('posix_getuid') && posix_getuid() === 0) $user = ['-d', 'opcache.preload_user=root'];
// Not a class with this name in the preloaded file, because the page has the same classes.
$preload = tempnam(sys_get_temp_dir(), 'blood');
file_put_contents($preload, '<?php class Preloaded extends Types\LabeledChild {}');
$server(['-d', 'zend_extension=opcache', '-d', 'opcache.enable=1', '-d', "opcache.preload=$preload", ...($user ?? [])]);
unlink($preload);
