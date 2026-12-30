<?php
// Runs the extensions in FrankenPHP, a web server that runs PHP in threads. tests/matrix.sh starts this file in the
// Docker image of FrankenPHP. OUT is the folder with the extensions.
//   php tests/threads/run.php [ROUNDS]
const THREADS = 8;
/** Tests that need no process of their own and do not print times. All threads run them at the same time. */
const TESTS = ['arguments', 'array_memory', 'arrays', 'class_constants_page', 'classes', 'constants', 'enums', 'handlers', 'hello', 'hello_world',
    'names', 'objects', 'operators', 'parameters', 'references', 'refs', 'resources', 'signatures', 'types', 'types_errors'];
$rounds = (int) ($argv[1] ?? 300);
$folder = sys_get_temp_dir() . '/blood-threads-' . getmypid();
mkdir($folder);
$failed = false;
function check(bool $ok, string $what): void { global $failed; $failed = $failed || !$ok; echo $ok ? 'ok    ' : 'FAIL  ', $what, "\n"; }

/** Sends the requests, THREADS at the same time. Gives the answers with the same keys. */
function send(array $queries): array {
    $all = curl_multi_init(); $answers = $open = []; $left = $queries;
    do {
        while ($left && count($open) < THREADS) {
            $key = array_key_first($left);
            $c = curl_init('http://127.0.0.1:8080/page.php?' . $left[$key]);
            curl_setopt_array($c, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 120, CURLOPT_PRIVATE => (string) $key]);
            curl_multi_add_handle($all, $c); $open[$key] = $c; unset($left[$key]);
        }
        curl_multi_exec($all, $running);
        while ($done = curl_multi_info_read($all)) {
            $c = $done['handle']; $key = curl_getinfo($c, CURLINFO_PRIVATE);
            $answers[$key] = $done['result'] === CURLE_OK ? curl_multi_getcontent($c) : 'no answer: ' . curl_strerror($done['result']);
            curl_multi_remove_handle($all, $c); unset($open[$key]);
        }
        if ($open) curl_multi_select($all, 0.1);
    } while ($left || $open);
    return $answers;
}
function wrong(array $answers, string $want = 'OK'): array { return array_filter($answers, fn($answer) => $answer !== $want); }
function show(array $wrong): string { return count($wrong) . ' wrong' . ($wrong ? ': ' . substr(json_encode(reset($wrong), JSON_INVALID_UTF8_SUBSTITUTE), 0, 1500) : ''); }

/** Runs one server. Without `$tests`, its threads are workers. */
function run(string $name, string $ini, array $tests, array $load = ['hello', 'search', 'types']): void {
    global $folder, $rounds;
    $worker = !$tests;
    echo "--- $name\n";
    $extensions = implode('', array_map(fn($e) => 'extension=' . realpath(getenv('OUT') ?: 'out') . "/$e.so\n", $load));
    if (!is_dir("$folder/ini")) mkdir("$folder/ini");
    file_put_contents("$folder/ini/test.ini", "display_errors=1\nhtml_errors=0\nlog_errors=0\nopcache.file_update_protection=0\n$ini\n$extensions");
    $threads = THREADS + (int) $worker; // FrankenPHP needs one thread that is not a worker.
    $workers = $worker ? 'worker ' . __DIR__ . '/page.php ' . THREADS : '';
    file_put_contents("$folder/Caddyfile", "{\n admin off\n auto_https off\n persist_config off\n frankenphp {\n  num_threads $threads\n  $workers\n }\n}\nhttp://:8080 {\n root * " . __DIR__ . "\n php_server\n}\n");
    $log = ['file', "$folder/log", 'w'];
    $environment = ['PHP_INI_SCAN_DIR' => "$folder/ini", 'XDG_CONFIG_HOME' => $folder, 'XDG_DATA_HOME' => $folder, 'HOME' => $folder] + getenv();
    $server = proc_open(['frankenphp', 'run', '--config', "$folder/Caddyfile"], [1 => $log, 2 => $log], $pipes, null, $environment);
    for ($i = 0; $i < 100 && !@fsockopen('127.0.0.1', 8080); $i++) usleep(100000);

    if (in_array('types', $load)) {
        $wrong = wrong(send(array_fill(0, 2000, '')));
        check(!$wrong, '2000 requests, ' . show($wrong));
    }
    if (!$worker && in_array('types', $load)) {
        mkdir("$folder/meet");
        $queries = [];
        for ($id = 1; $id <= THREADS; $id++) $queries[] = http_build_query(['threads' => THREADS, 'folder' => "$folder/meet", 'id' => $id, 'rounds' => $rounds]);
        $wrong = wrong(send($queries));
        check(!$wrong, THREADS . " threads at the same time, $rounds rounds each, " . show($wrong));
        array_map('unlink', glob("$folder/meet/*")); rmdir("$folder/meet");
    }
    if ($tests) {
        $queries = [];
        foreach ($tests as $test) for ($i = 0; $i < THREADS; $i++) $queries["$test $i"] = "test=$test";
        $all = send($queries);
        foreach ($tests as $test) {
            $answers = []; for ($i = 0; $i < THREADS; $i++) $answers[] = $all["$test $i"];
            // The output of the command line, also with an exit status that is not 0, is the correct one.
            $want = (string) shell_exec("PHP_INI_SCAN_DIR=$folder/ini php " . escapeshellarg(dirname(__DIR__) . "/$test.php") . ' 2>/dev/null');
            $wrong = $want === '' || str_contains($want, 'FAIL') ? [$want] : wrong($answers, $want);
            if ($wrong || getenv('VERBOSE')) check(!$wrong, "$test, " . show($wrong));
            if ($wrong) { file_put_contents(getenv('OUT') . "/threads-$test.got", reset($wrong)); file_put_contents(getenv('OUT') . "/threads-$test.want", $want); }
        }
        check(true, count($queries) . ' requests with the other tests');
    }
    // The threads end here, and with them the shared values.
    proc_terminate($server);
    for ($i = 0; $i < 200 && ($status = proc_get_status($server))['running']; $i++) usleep(100000);
    check(!$status['running'] && !$status['signaled'] && $status['exitcode'] === 0, 'the server ends' . ($status['signaled'] ? " with signal $status[termsig]" : " with status $status[exitcode]"));
    if ($status['running']) proc_terminate($server, 9);
    $text = file_get_contents("$folder/log");
    if (preg_match('/SIG[A-Z]+:|panic|fatal/i', $text, $found, PREG_OFFSET_CAPTURE)) check(false, 'the log: ' . substr($text, $found[0][1], 3000));
}
run('threads', 'opcache.enable=0', TESTS);
$opcache = PHP_VERSION_ID < 80500 ? "zend_extension=opcache\n" : '';
run('threads with opcache and JIT', "{$opcache}opcache.enable=1\nopcache.jit_buffer_size=64M\nopcache.jit=tracing", TESTS);
run('worker threads', "{$opcache}opcache.enable=1", []);
// The types extension conflicts with this one, for the test `dependencies`.
run('money', 'opcache.enable=0', ['money'], ['money']);
exit((int) $failed);
