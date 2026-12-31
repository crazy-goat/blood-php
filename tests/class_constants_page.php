<?php
// The checks for tests/class_constants.php. The built-in server also runs this file.
function check(string $what, mixed $got, mixed $want): void {
    if ($got !== $want) { echo "FAIL $what: ", var_export($got, true), "\n"; exit(1); }
}
function message(callable $run): string {
    try { $run(); return 'none'; } catch (Error $e) { return $e::class . ': ' . $e->getMessage(); }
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
// Many classes, because PHP releases the attributes of the constant with each class.
for ($i = 0; $i < 5; $i++) $many[] = eval('return new class extends \Types\Labeled { const X = self::DEFAULT_LEVEL; };');
check('many anonymous classes', $many[4]::X, Level::Low);
check('attribute', (new ReflectionClassConstant($many[4], 'DEFAULT_LEVEL'))->getAttributes()[0]->getArguments(), [1]);
// PHP finds X before the inherited constant.
$made = eval('return new class extends \Types\Labeled implements \Types\HasLevel { const X = self::DEFAULT_LEVEL; const Y = self::LEVEL; };');
check('constants of an anonymous class', [$made::X, $made::Y], [Level::Low, Level::High]);
$made = new class extends Kid { const X = self::DEFAULT_LEVEL; };
check('anonymous child of a child', [$made::X, $made::DEFAULT_LEVEL], [Level::Low, Level::Low]);
// PHP closes this stream after the end of the request in the extension.
class LateStream {
    public $context;
    function stream_open() { return true; }
    function stream_close() { for ($i = 0; $i < 3; $i++) eval('new class extends Types\Labeled { const X = self::DEFAULT_LEVEL; };'); }
}
stream_wrapper_register('late', 'LateStream');
$GLOBALS['late'] = fopen('late://x', 'r');
check('the parent after it', [Labeled::DEFAULT_LEVEL, HasLevel::LEVEL], [Level::Low, Level::High]);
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

if (ini_get('opcache.preload')) check('preload', [Preloaded::DEFAULT_LEVEL, Preloaded::LEVEL], [Level::Low, Level::High]);
echo "ok\n";
