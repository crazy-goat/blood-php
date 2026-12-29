<?php
// Class constants with the value of a different constant. The second part runs the built-in server, because
// a defect with a child class in PHP code shows only in the next request.
function check(string $what, mixed $got, mixed $want): void {
    if ($got !== $want) { echo "FAIL $what: ", var_export($got, true), "\n"; exit(1); }
}
function message(callable $run): string {
    try { $run(); return 'none'; } catch (Error $e) { return $e::class . ': ' . $e->getMessage(); }
}

if (PHP_SAPI !== 'cli-server') {
    $server = function (array $flags) {
        $out = tempnam(sys_get_temp_dir(), 'blood');
        $port = random_int(20000, 60000);
        $command = [PHP_BINARY, '-n', ...$flags, '-d', 'extension=' . getenv('TYPES_EXTENSION'), '-S', "127.0.0.1:$port", __FILE__];
        $process = proc_open($command, [1 => ['file', $out, 'w'], 2 => ['file', $out, 'a']], $pipes);
        $answers = [];
        for ($i = 0; $i < 100 && count($answers) < 20; $i++) {
            $answer = @file_get_contents("http://127.0.0.1:$port/");
            if ($answer === false && !$answers) { usleep(50000); continue; }
            $answers[] = $answer;
        }
        $running = proc_get_status($process)['running'];
        proc_terminate($process);
        proc_close($process);
        if (!$running || $answers !== array_fill(0, 20, "ok\n")) { echo 'FAIL server ', implode(' ', $flags), "\n"; var_dump(array_unique($answers)); readfile($out); exit(1); }
        unlink($out);
    };
}

use Types\{HasLevel, Labeled, LabeledChild, Level, Size, WrongLevel};

class Kid extends Labeled { static function hidden() { return parent::HIDDEN_LEVEL; } }
class GrandKid extends Kid {}
class Own extends Labeled { const SAME_LEVEL = Level::High; }
class Leveled implements HasLevel {}
interface More extends HasLevel {}
class Late extends LabeledChild implements More { public $level = self::LEVEL; }

for ($i = 0; $i < 3; $i++) {
    check('child first', Kid::DEFAULT_LEVEL, Level::Low);
    check('grandchild', GrandKid::DEFAULT_LEVEL, Level::Low);
    check('protected', GrandKid::hidden(), Level::High);
    check('case', Labeled::DEFAULT_LEVEL, Level::Low);
    check('constant', [Labeled::BIGGEST, Kid::BIGGEST], [PHP_INT_MAX, PHP_INT_MAX]);
    check('self', [Kid::SAME_LEVEL, Labeled::SAME_LEVEL], [Level::Low, Level::Low]);
    check('own value', [Own::DEFAULT_LEVEL, Own::SAME_LEVEL], [Level::Low, Level::High]);
    check('interface', [Leveled::LEVEL, HasLevel::LEVEL, More::LEVEL], [Level::High, Level::High, Level::High]);
    check('child in the extension', [LabeledChild::DEFAULT_LEVEL, LabeledChild::LEVEL], [Level::Low, Level::High]);
    check('child of a child', [Late::DEFAULT_LEVEL, (new Late)->level], [Level::Low, Level::High]);
    check('enum', Size::DEFAULT, Size::Small);
    check('objects', [(new Kid)->level(), (new Labeled)->level()], [1, 1]);
    check('constant()', constant('Kid::DEFAULT_LEVEL'), Level::Low);
}
$made = eval('return new class extends \Types\Labeled {};');
check('anonymous class', $made::DEFAULT_LEVEL, Level::Low);
$name = 'Eval' . random_int(0, PHP_INT_MAX);
eval("class $name extends Kid implements Types\HasLevel {}");
check('eval', [constant("$name::DEFAULT_LEVEL"), constant("$name::LEVEL")], [Level::Low, Level::High]);
check('reflection', (new ReflectionClass('Kid'))->getConstants()['DEFAULT_LEVEL'], Level::Low);
check('reflection constant', (new ReflectionClassConstant('Kid', 'DEFAULT_LEVEL'))->getValue(), Level::Low);
check('declaring class', (new ReflectionClassConstant('Kid', 'DEFAULT_LEVEL'))->getDeclaringClass()->name, 'Types\Labeled');
if (PHP_VERSION_ID >= 80300) {
    check('type', (string) (new ReflectionClassConstant(Labeled::class, 'DEFAULT_LEVEL'))->getType(), 'Types\Level');
    check('wrong type', message(fn () => WrongLevel::WRONG_TYPE), 'TypeError: Cannot assign Types\Level to class constant Types\WrongLevel::WRONG_TYPE of type int');
}
for ($i = 0; $i < 2; $i++) check('no case', message(fn () => WrongLevel::NO_CASE), 'Error: Undefined constant Types\Level::Missing');

if (PHP_SAPI !== 'cli-server') {
    $server(['-d', 'opcache.enable=0']);
    $server(['-d', 'zend_extension=opcache', '-d', 'opcache.enable=1', '-d', 'opcache.file_update_protection=0']);
    if (function_exists('posix_getuid') && posix_getuid() === 0) $user = ['-d', 'opcache.preload_user=root'];
    // Not a class with this name in the preloaded file, because the page has the same classes.
    $preload = tempnam(sys_get_temp_dir(), 'blood');
    file_put_contents($preload, '<?php class Preloaded extends Types\LabeledChild {}');
    $server(['-d', 'zend_extension=opcache', '-d', 'opcache.enable=1', '-d', "opcache.preload=$preload", ...($user ?? [])]);
    unlink($preload);
}
if (ini_get('opcache.preload')) check('preload', [Preloaded::DEFAULT_LEVEL, Preloaded::LEVEL], [Level::Low, Level::High]);
echo "ok\n";
