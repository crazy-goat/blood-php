<?php
// A protocol with a class of the extension: files in memory. The same class in PHP must give the same results.
require_once __DIR__ . '/child.php';
require __DIR__ . '/rss.php';
function check(mixed $got, mixed $want, string $what): void { if ($got !== $want) { echo "FAIL $what\ngot:  "; var_dump($got); echo 'want: '; var_dump($want); exit(1); } }
function error(Closure $run): string { try { $run(); } catch (Throwable $e) { return get_class($e) . ': ' . $e->getMessage(); } return 'no error'; }
/** The output of a new PHP process that runs `$code`. */
function run(string $code, string $options = ''): string { return (string) shell_exec(escapeshellarg(PHP_BINARY) . " -n -d display_errors=1 -d html_errors=0 $options -d extension=" . escapeshellarg(getenv('TYPES_EXTENSION')) . script($code) . ' 2>&1'); }

class Memory {
    public mixed $context = null;
    public static array $files = [];
    private string $path = ''; private string $bytes = ''; private int $at = 0; private bool $write = false; private array $names = [];
    private static function name(string $path): string { return explode('://', $path)[1]; }
    private static function stat(bool $dir, int $size): array { return ['mode' => $dir ? 16895 : 33206, 'size' => $size]; }
    public function stream_open(string $path, string $mode, int $options, ?string &$opened_path): bool {
        if (str_contains($path, 'throw')) throw new DomainException("no $path");
        if (str_contains($path, 'context')) { $this->bytes = json_encode(stream_context_get_options($this->context)); return true; }
        $read = str_contains($mode, 'r'); $name = self::name($path); $old = self::$files[$name] ?? '';
        if (array_key_exists($name, self::$files) ? self::$files[$name] === null : $read) return false;
        if (str_contains($mode, 'w')) $old = '';
        if (!$read) self::$files[$name] = $old;
        $this->path = $name; $this->write = !$read || str_contains($mode, '+'); $this->bytes = $old;
        if (str_contains($mode, 'a')) $this->at = strlen($old);
        return true;
    }
    public function stream_read(int $count): string { $out = substr($this->bytes, $this->at, $count); $this->at += strlen($out); return $out; }
    public function stream_write(string $data): int {
        if (!$this->write) return 0;
        $this->bytes = substr($this->bytes, 0, $this->at) . $data . substr($this->bytes, $this->at + strlen($data)); $this->at += strlen($data);
        return strlen($data);
    }
    public function stream_eof(): bool { return $this->at >= strlen($this->bytes); }
    public function stream_tell(): int { return $this->at; }
    public function stream_seek(int $offset, int $whence): bool {
        $to = $offset + [0, $this->at, strlen($this->bytes)][$whence];
        if ($to < 0 || $to > strlen($this->bytes)) return false;
        $this->at = $to; return true;
    }
    public function stream_truncate(int $size): bool { $this->bytes = str_pad(substr($this->bytes, 0, $size), $size, "\0"); return true; }
    public function stream_flush(): bool { if ($this->write) self::$files[$this->path] = $this->bytes; return true; }
    public function stream_close(): void {}
    public function stream_stat(): array { return self::stat(false, strlen($this->bytes)); }
    public function stream_set_option(int $option, int $a, ?int $b): bool { return false; }
    public function stream_lock(int $operation): bool { return true; }
    public function stream_metadata(string $path, int $option, mixed $value): bool { if ($option !== 1) return false; self::$files[self::name($path)] ??= ''; return true; }
    public function url_stat(string $path, int $flags): array|false {
        $name = self::name($path);
        return array_key_exists($name, self::$files) ? self::stat(self::$files[$name] === null, strlen(self::$files[$name] ?? '')) : false;
    }
    public function unlink(string $path): bool { $name = self::name($path); $was = array_key_exists($name, self::$files); unset(self::$files[$name]); return $was; }
    public function rename(string $from, string $to): bool {
        $name = self::name($from); if (!array_key_exists($name, self::$files)) return false;
        $value = self::$files[$name]; unset(self::$files[$name]); self::$files[self::name($to)] = $value; return true;
    }
    public function mkdir(string $path, int $mode, int $options): bool { $name = self::name($path); if (array_key_exists($name, self::$files)) return false; self::$files[$name] = null; return true; }
    public function rmdir(string $path, int $options): bool { return $this->unlink($path); }
    public function dir_opendir(string $path, int $options): bool {
        $start = self::name($path) . '/';
        foreach (self::$files as $name => $_) if (str_starts_with($name, $start) && !str_contains($rest = substr($name, strlen($start)), '/')) $this->names[] = $rest;
        return true;
    }
    public function dir_readdir(): string|false { return $this->names[$this->at++] ?? false; }
    public function dir_rewinddir(): bool { $this->at = 0; return true; }
    public function dir_closedir(): bool { return true; }
}
stream_wrapper_register('types-mem2', 'Memory');

/** Uses the protocol `$p` and gives all results and warnings. */
function work(string $p): string {
    $out = [];
    set_error_handler(function (int $n, string $text) use (&$out) { $out[] = "$n $text"; return true; });
    $do = function (string $what, Closure $run) use (&$out) { try { $value = $run(); } catch (Throwable $e) { $value = get_class($e) . ': ' . $e->getMessage() . ' / ' . $e->getPrevious()?->getMessage(); } $out[] = "$what: " . var_export($value, true); };
    $big = str_repeat("line \0 of bytes\n", 3000);
    $do('put', fn() => file_put_contents("$p://a.txt", "one\ntwo\nthree"));
    $do('get', fn() => file_get_contents("$p://a.txt"));
    $do('part', fn() => file_get_contents("$p://a.txt", false, null, 2, 5));
    $do('lines', fn() => file("$p://a.txt", FILE_IGNORE_NEW_LINES));
    $do('append', fn() => file_put_contents("$p://a.txt", '!', FILE_APPEND | LOCK_EX));
    $do('missing', fn() => file_get_contents("$p://missing"));
    $do('big', fn() => [file_put_contents("$p://big", $big), md5(file_get_contents("$p://big")) === md5($big), md5_file("$p://big") === md5($big)]);
    $do('handle', function () use ($p) {
        $f = fopen("$p://a.txt", 'r+'); $r = [get_resource_type($f), fgets($f), ftell($f), fgetc($f), fseek($f, -2, SEEK_END), fread($f, 100), feof($f), fread($f, 1), feof($f), rewind($f), fwrite($f, 'ONE'), fseek($f, 1000), ftell($f)];
        $r[] = ftruncate($f, 6); $r[] = fstat($f)['size']; $r[] = flock($f, LOCK_SH); $r[] = stream_set_blocking($f, true); rewind($f); $r[] = stream_get_contents($f);
        $meta = stream_get_meta_data($f); unset($meta['wrapper_data']); $r[] = str_replace($p, 'P', json_encode($meta)); $r[] = fclose($f); $r[] = get_resource_type($f); return $r;
    });
    $do('after', fn() => file_get_contents("$p://a.txt"));
    $do('read only', function () use ($p) { $f = fopen("$p://a.txt", 'r'); return [fwrite($f, 'x'), fclose($f)]; });
    $do('csv', function () use ($p) { $f = fopen("$p://c.csv", 'w+'); fputcsv($f, ['a b', 'c"d', '1'], ',', '"', ''); rewind($f); return fgetcsv($f, null, ',', '"', ''); });
    $do('stat', fn() => [file_exists("$p://a.txt"), file_exists("$p://no"), is_file("$p://a.txt"), is_dir("$p://a.txt"), filesize("$p://a.txt"), filesize("$p://no")]);
    $do('touch', fn() => [touch("$p://new"), filesize("$p://new"), chmod("$p://new", 0600)]);
    $do('dir', fn() => [mkdir("$p://d"), mkdir("$p://d"), is_dir("$p://d"), file_put_contents("$p://d/x", 'x'), file_put_contents("$p://d/y", 'yy'), scandir("$p://d"), fopen("$p://d", 'r')]);
    $do('opendir', function () use ($p) { $d = opendir("$p://d"); $r = [readdir($d), readdir($d), readdir($d)]; rewinddir($d); $r[] = readdir($d); closedir($d); return $r; });
    $do('iterator', function () use ($p) { $r = []; foreach (new DirectoryIterator("$p://d") as $f) $r[] = [$f->getFilename(), $f->getSize(), $f->isFile()]; return $r; });
    $do('rename', fn() => [rename("$p://d/x", "$p://d/z"), rename("$p://no", "$p://n"), file_get_contents("$p://d/z")]);
    $do('copy', fn() => [copy("$p://d/z", "$p://copy"), file_get_contents("$p://copy")]);
    $do('unlink', fn() => [unlink("$p://copy"), unlink("$p://copy"), rmdir("$p://d")]);
    $do('include', fn() => [file_put_contents("$p://i.php", '<?php return __LINE__ . basename(__FILE__) . $p[0];'), include "$p://i.php"]);
    $do('context', fn() => file_get_contents("$p://context", false, stream_context_create(['types' => ['a' => 1]])));
    $do('filter', fn() => [file_put_contents("php://filter/write=string.toupper/resource=$p://f", 'text'), file_get_contents("php://filter/read=string.rot13/resource=$p://f")]);
    $do('gzip', fn() => stream_copy_to_stream(fopen("$p://big", 'r'), fopen("$p://big2", 'w')));
    $do('object', fn() => (new SplFileObject("$p://a.txt"))->fgets());
    $do('throw', fn() => file_get_contents("$p://throw"));
    $do('throw in fopen', fn() => fopen("$p://throw", 'r'));
    restore_error_handler();
    return str_replace(["$p://", 'Types\\Memory', 'DOMAINEXCEPTION'], ['P://', 'Memory', 'DomainException'], implode("\n", $out));
}
$blood = work('types-mem'); $php = work('types-mem2');
if ($blood !== $php) { foreach (array_map(null, explode("\n", $blood), explode("\n", $php)) as [$a, $b]) if ($a !== $b) { echo "FAIL blood: $a\n     php:   $b\n"; exit(1); } }
check(substr_count($blood, "\n") > 100, true, 'the number of results');
if (getenv('SHOW')) echo $blood, "\n";

// A function of the extension opens a stream, and uses one from PHP.
$f = Types\open_memory('types-mem://a.txt', 'r'); check([get_resource_type($f), fgets($f)], ['stream', "ONE\n"], 'a stream as a result'); check(Types\read_all($f), 'tw', 'a stream as an argument');
check(Types\read_all(fopen(__FILE__, 'r')), file_get_contents(__FILE__), 'a file as an argument');
check(error(fn() => Types\read_all(1)), 'TypeError: Types\read_all(): Argument #1 ($stream) must be of type resource, int given', 'no stream');

// Traps.
check(str_starts_with($got = error(fn() => fopen('types-mem://trap', 'r')), 'Error: Types\Memory::stream_open(): Blood trap: assert'), true, $got);
$f = fopen('types-mem://t', 'w'); check(str_starts_with($got = error(function () use ($f) { fwrite($f, 'trap'); fflush($f); }), 'Error: Types\Memory::stream_write(): Blood trap: assert'), true, $got);
check([fwrite($f, 'next'), fclose($f), file_get_contents('types-mem://t')], [4, true, 'next'], 'after a trap');

// The protocols exist in each request, also for a different machine.
check(array_values(array_filter(stream_get_wrappers(), fn($w) => str_starts_with($w, 'types'))), ['types-mem', 'types.remote', 'types-late', 'types-mem2'], 'protocols');
check([stream_is_local('types-mem://a'), stream_is_local('types.remote://a')], [true, false], 'local');
$code = 'file_put_contents("types.remote://a", "<?php echo \"included\";"); include "types.remote://a";';
check(str_contains($out = run($code), 'allow_url_include=0'), true, "include from a different machine: $out");
check(str_ends_with($out = run($code, '-d allow_url_include=1'), 'included'), true, "allowed include: $out");
check(str_contains($out = run('echo 1;', '-d disable_functions=stream_wrapper_register'), '"stream_wrapper_register" not found'), true, "disabled function: $out");
// A failure stops neither the function at the start of the request nor a later protocol.
check(str_contains($out = run('echo "page";', '-d blood_types.hooks=printf -d disable_functions=stream_wrapper_register'), 'request start 1'), true, "hook after a disabled function: $out");
check(substr_count($out, 'Uncaught'), 3, "one warning for each protocol: $out");
$out = run('file_put_contents("types-late://a", "late"); echo file_get_contents("types-late://a");', '-d blood_types.hooks=no_function');
check([str_contains($out, 'no_function'), str_contains($out, 'late')], [true, true], "protocol after a hook with an error: $out");
check(run('$f = fopen("types-mem://e", "w"); fwrite($f, "a"); register_shutdown_function(function () { echo "end"; }); exit;'), 'end', 'open at exit');
check(str_contains($out = run('$f = fopen("types-mem://e", "w"); fwrite($f, "a"); nothing();'), 'undefined function nothing'), true, 'open after an error'); check(substr_count($out, 'rror'), 2, $out);

$text = str_repeat('x', 100000);
$round = function () use ($text) { file_put_contents('types-mem://m', $text); $f = fopen('types-mem://m', 'r'); fread($f, 10); error(fn() => file_get_contents('types-mem://throw')); };
for ($i = 0; $i < 100; $i++) $round();
$before = rss(); for ($i = 0; $i < 400; $i++) $round();
check(rss() - $before < 12000, true, 'memory: ' . (rss() - $before) . ' KB');
echo "streams OK\n";
