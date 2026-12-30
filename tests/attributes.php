<?php
// Attributes of the extension. The reflection must give the same as for the same code in PHP.
namespace Same {
    #[\Attribute] class Mark { public array $all = []; public function __construct(mixed ...$all) { $this->all = $all; } }
    #[\Attribute(\Attribute::TARGET_CLASS | \Attribute::TARGET_PARAMETER | \Attribute::IS_REPEATABLE)] final class Tag { public function __construct(string $name) {} }
    #[Mark(1, -2.5, 'text', name: "a\n", none: null, yes: true), \Unknown\Name] function types_marked(#[Mark] int $a, #[\SensitiveParameter] string $secret = 'x', #[Tag('p'), Tag('q')] int ...$rest): array { return debug_backtrace(); }
    #[Mark('class')] #[Tag('a')] #[Tag('b')] class Marked {
        #[Mark('constant')] final protected const LIMIT = 3;
        #[\Deprecated] const OLD = 4;
        #[Mark('property')] private int $count = 0;
        #[Mark('static')] protected static ?string $label = null;
        #[Mark('method')] public function list(#[Mark('parameter')] int $a = 0, #[\SensitiveParameter] string $b = ''): array { return debug_backtrace(); }
        #[\Deprecated(message: 'use list')] public static function old(): int { return 5; }
    }
    class MarkedChild extends Marked {}
    #[\AllowDynamicProperties] class Open { public int $a = 1; }
    #[\AllowDynamicProperties] class MarkedOpen extends Marked {}
    #[Mark('interface')] interface MarkedShape { #[Mark('abstract')] function area(#[Mark] int $scale): float; #[Mark('constant')] const SIDES = 4; }
    #[Mark('enum')] enum MarkedSuit: string { #[Mark('case')] case Hearts = 'H'; #[\Deprecated('no spades')] case Spades = 'S'; }
}
namespace {
    require __DIR__ . '/rss.php';
    function check(mixed $got, mixed $want, string $what): void { if ($got !== $want) { echo "FAIL $what\ngot:  "; var_dump($got); echo 'want: '; var_dump($want); exit(1); } }
    function error(Closure $run): string { try { $run(); } catch (Throwable $e) { return get_class($e) . ': ' . $e->getMessage(); } return 'no error'; }
    /** All that reflection knows about the attributes of $r, with the same names for both namespaces. */
    function read(object $r, bool $make = true): array {
        $out = [];
        foreach ($r->getAttributes() as $a) {
            $object = null;
            if ($make && class_exists($a->getName()) && !in_array($a->getName(), ['Deprecated', 'SensitiveParameter', 'AllowDynamicProperties'])) $object = print_r($a->newInstance(), true);
            $out[] = [$a->getName(), $a->getArguments(), $a->getTarget(), $a->isRepeated(), $object];
        }
        return json_decode(str_replace(['Same\\\\', 'Types\\\\'], '', json_encode($out)), true);
    }
    function whole(string $class): array {
        $r = new ReflectionClass($class); $out = ['class' => read($r)];
        foreach ($r->getReflectionConstants() as $c) $out['const ' . $c->name] = [read($c), $c->getModifiers()];
        foreach ($r->getProperties() as $p) $out['property ' . $p->name] = read($p);
        foreach ($r->getMethods() as $m) if (!in_array($m->name, ['cases', 'from', 'tryFrom'])) { $out['method ' . $m->name] = read($m); foreach ($m->getParameters() as $p) $out["method $m->name $p->name"] = read($p); }
        ksort($out); return $out;
    }
    foreach (['Marked', 'MarkedChild', 'MarkedOpen', 'Open', 'MarkedShape', 'MarkedSuit', 'Tag'] as $class) check(whole("Types\\$class"), whole("Same\\$class"), $class);
    // PHP 8.2 ZTS copies the attributes of a function without the names of the arguments.
    $lost = PHP_ZTS && PHP_VERSION_ID < 80300;
    $want = read(new ReflectionFunction('Same\types_marked'), !$lost);
    if ($lost) $want[0][1] = array_values($want[0][1]);
    check(read(new ReflectionFunction('types_marked'), !$lost), $want, 'function');
    foreach ([0, 1, 2] as $i) check(read((new ReflectionFunction('types_marked'))->getParameters()[$i]), read((new ReflectionFunction('Same\types_marked'))->getParameters()[$i]), "parameter $i");
    // As for the classes of PHP, the default flags are an argument here.
    check((new ReflectionClass('Types\Mark'))->getAttributes()[0]->getArguments(), [Attribute::TARGET_ALL], 'default flags');
    check((new ReflectionMethod('Types\Marked', 'list'))->getAttributes(Types\Mark::class)[0]->newInstance()->all, ['method'], 'object');

    check((new ReflectionClass('Types\LowerMark'))->getAttributes(Attribute::class)[0]->getArguments(), [Attribute::TARGET_CLASS], 'the name in lowercase');

    // PHP code uses the classes of the extension.
    #[Types\Mark(1, two: 2), Types\Tag('x'), Types\Tag('y')] class Page { #[Types\Mark] function run() {} }
    check(array_map(fn($a) => $a->newInstance()::class, (new ReflectionClass('Page'))->getAttributes()), ['Types\Mark', 'Types\Tag', 'Types\Tag'], 'attributes in PHP');
    check((new ReflectionClass('Page'))->getAttributes()[0]->newInstance()->all, [1, 'two' => 2], 'arguments in PHP');
    // PHP checks the target when it compiles the code.
    require_once __DIR__ . '/child.php';
    $code = fn(string $code) => shell_exec(escapeshellarg(PHP_BINARY) . ' -n -d display_errors=1 -d html_errors=0 -d log_errors=0 -d extension=' . escapeshellarg(getenv('EXTENSION')) . script($code) . ' 2>&1');
    check((bool) preg_match('/Fatal error: Attribute "Types\\\\Tag" cannot target method \(allowed targets: class, parameter\)/', $got = $code("class A { #[Types\\Tag('x')] function f() {} } echo 'compiled';")), true, "wrong target: $got");
    check((bool) preg_match('/Fatal error: Attribute "Types\\\\Mark" must not be repeated/', $got = $code("#[Types\\Mark, Types\\Mark] class A {} echo 'compiled';")), true, "repeated: $got");

    // The attributes with an effect.
    $hidden = fn(array $args) => array_map(fn($a) => $a instanceof SensitiveParameterValue ? 'hidden ' . $a->getValue() : $a, $args);
    check($hidden(types_marked(1, 'pass', 3)[0]['args']), [1, 'hidden pass', 3], 'secret in a function');
    check($hidden((new Types\Marked)->list(1, 'pass')[0]['args']), [1, 'hidden pass'], 'secret in a method');
    check($hidden((new Types\MarkedChild)->list(1, 'pass')[0]['args']), [1, 'hidden pass'], 'secret in a child');
    $messages = []; set_error_handler(function ($kind, $text) use (&$messages) { $messages[] = "$kind $text"; return true; });
    $said = function (Closure $run) use (&$messages) { $messages = []; $run(); return implode(', ', $messages); };
    $new = PHP_VERSION_ID >= 80400; $newest = PHP_VERSION_ID >= 80500;
    // Before PHP 8.4, PHP has no class Deprecated and uses only the flag. The code of an extension gives
    // E_DEPRECATED and E_WARNING, but PHP code gives E_USER_DEPRECATED and E_USER_WARNING.
    $kind = E_DEPRECATED;
    $same = fn(Closure $run) => str_replace(['Same', E_USER_DEPRECATED . ' '], ['Types', E_DEPRECATED . ' '], $said($run));
    check($said(fn() => types_old()), $new ? "$kind Function types_old() is deprecated since 1.2, use types_marked" : "$kind Function types_old() is deprecated", 'deprecated function');
    check($said(fn() => Types\Marked::old()), $new ? "$kind Method Types\\Marked::old() is deprecated, use list" : "$kind Method Types\\Marked::old() is deprecated", 'deprecated method');
    check((new ReflectionFunction('types_old'))->isDeprecated(), true, 'isDeprecated');
    if (PHP_VERSION_ID >= 80300) check($said(fn() => Types\Marked::OLD), $new ? $same(fn() => Same\Marked::OLD) : "$kind Constant Types\\Marked::OLD is deprecated", 'deprecated class constant');
    if ($new) check($said(fn() => Types\MarkedSuit::Spades), $same(fn() => Same\MarkedSuit::Spades), 'deprecated case');
    check($said(fn() => constant('Types\Sub\OLD_ONE')), $newest ? "$kind Constant Types\\Sub\\OLD_ONE is deprecated, gone" : E_DEPRECATED . ' Constant Types\Sub\OLD_ONE is deprecated', 'deprecated constant');
    check($said(function () { types_result(); }), $newest ? E_WARNING . ' The return value of function types_result() should either be used or intentionally ignored by casting it as (void), it matters' : '', 'NoDiscard');
    check($said(function () { $x = types_result(); }), '', 'used result');
    $o = new Types\Open; $o->b = 2; check([$said(fn() => $o->c = 3), $o->b, (array) $o], ['', 2, ['a' => 1, 'b' => 2, 'c' => 3]], 'dynamic properties');
    class OpenChild extends Types\Open {} $o = new OpenChild; $o->b = 2; check([$o->b, $messages], [2, []], 'dynamic properties of a child');
    $o = new Types\MarkedOpen; $o->b = 2; check($o->b, 2, 'dynamic properties below a closed class');
    check(error(function () { $o = new Types\Marked; $o->b = 2; }), 'Error: Cannot create dynamic property Types\Marked::$b', 'no dynamic properties');
    restore_error_handler();
    if ($newest) check(read(new ReflectionConstant('TYPES_MARKED')), [['Mark', ['constant'], Attribute::TARGET_CONSTANT, false, "Mark Object\n(\n    [all] => Array\n        (\n            [0] => constant\n        )\n\n)\n"]], 'global constant');

    // Memory.
    $run = function () { foreach ([new ReflectionFunction('types_marked'), new ReflectionClass('Types\Marked')] as $r) foreach ($r->getAttributes() as $a) if (class_exists($a->getName())) $a->newInstance(); types_marked(1, 'pass'); };
    for ($i = 0; $i < 2000; $i++) $run();
    [$memory, $rss] = growth(function () use ($run) { for ($i = 0; $i < 10000; $i++) $run(); }, 1499);
    check($memory < 100 && $rss < 1500, true, "memory: $memory bytes, RSS $rss KB");
    echo "attributes OK\n";
}
