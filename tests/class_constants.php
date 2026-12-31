<?php
// Class constants with the value of a different constant. The checks also run in the built-in server, because
// a defect with a child class in PHP code shows only in the next request.

// opcache of these versions destroys memory when a child class inherits such a constant (docs/limits.md).
$defect = PHP_VERSION_ID < 80220 || PHP_VERSION_ID >= 80300 && PHP_VERSION_ID < 80308;
if ($defect && ini_get('opcache.enable_cli')) { echo "skip\n"; exit; }
require __DIR__ . '/class_constants_page.php';
require __DIR__ . '/server.php';

$server = function (array $flags, string $page = __DIR__ . '/class_constants_page.php', int $count = 20) {
    [$process, $address, $out] = server([...$flags, '-d', 'extension=' . getenv('TYPES_EXTENSION')], $page);
    $answers = [];
    for ($i = 0; $i < $count; $i++) $answers[] = @file_get_contents("http://$address/");
    $running = proc_get_status($process)['running'];
    proc_terminate($process);
    proc_close($process);
    if (!$running || $answers !== array_fill(0, $count, "ok\n")) { echo 'FAIL server ', implode(' ', $flags), "\n"; var_dump(array_unique($answers)); readfile($out); exit(1); }
    unlink($out);
};

$server(['-d', 'opcache.enable=0']);
// With the memory manager of the system, PHP releases each class at the end of a request.
putenv('USE_ZEND_ALLOC=0');
$server(['-d', 'opcache.enable=0']);
putenv('USE_ZEND_ALLOC');
if ($defect) exit;
$server(['-d', 'zend_extension=opcache', '-d', 'opcache.enable=1', '-d', 'opcache.file_update_protection=0']);
if (function_exists('posix_getuid') && posix_getuid() === 0) $user = ['-d', 'opcache.preload_user=root'];
// Not a class with this name in the preloaded file, because the page has the same classes.
$preload = tempnam(sys_get_temp_dir(), 'blood');
file_put_contents($preload, '<?php class Preloaded extends Types\LabeledChild {}');
$server(['-d', 'zend_extension=opcache', '-d', 'opcache.enable=1', '-d', "opcache.preload=$preload", ...($user ?? [])]);
unlink($preload);

// Classes in different files: opcache connects a class to a parent that is already in its cache. The classes of `eval`
// use a different part of the memory in each request, so an address from an old request does not have the old value.
$folder = $preload . '-files';
mkdir($folder);
$files = ['Kid' => 'class Kid extends Types\Labeled {}', 'GrandKid' => 'class GrandKid extends Kid {}', 'Last' => 'class Last extends GrandKid implements More {}',
    'More' => 'interface More extends Types\HasLevel {}', 'Leveled' => 'class Leveled implements More { const DEFAULT_LEVEL = Types\Level::High; }'];
foreach ($files as $name => $code) file_put_contents("$folder/$name.php", "<?php $code");
file_put_contents("$folder/page.php", <<<'PHP'
    <?php
    use Types\Level;
    for ($i = random_int(0, 40); $i > 0; $i--) eval("class Z$i { const A = 1 + $i; const B = 'x' . self::A; public \$p = [self::A, self::B]; } new Z$i;");
    spl_autoload_register(function ($name) { require __DIR__ . "/$name.php"; });
    $got = [Last::DEFAULT_LEVEL, Last::LEVEL, GrandKid::DEFAULT_LEVEL, GrandKid::BIGGEST, Leveled::LEVEL, Leveled::DEFAULT_LEVEL, (new Last)->level()];
    echo $got === [Level::Low, Level::High, Level::Low, PHP_INT_MAX, Level::High, Level::High, 1] ? "ok\n" : 'wrong: ' . var_export($got, true);
    PHP);
$server(['-d', 'zend_extension=opcache', '-d', 'opcache.enable=1', '-d', 'opcache.file_update_protection=0'], "$folder/page.php", 100);
// The same classes, in the cache from the start.
file_put_contents("$folder/preload.php", '<?php foreach (["Kid", "GrandKid", "More", "Last", "Leveled"] as $name) require_once __DIR__ . "/$name.php";');
$server(['-d', 'zend_extension=opcache', '-d', 'opcache.enable=1', '-d', "opcache.preload=$folder/preload.php", ...($user ?? [])], "$folder/page.php", 100);
array_map('unlink', glob("$folder/*"));
rmdir($folder);
