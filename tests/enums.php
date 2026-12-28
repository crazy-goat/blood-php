<?php
// Compares the enums of an extension with the same enums in PHP.
namespace Plain {
    interface HasColor { const SHADES = 2; public function color(): string; }
    enum Direction { case Up; case Down; public function opposite(): self { return $this === self::Up ? self::Down : self::Up; } }
    enum Suit: string implements HasColor {
        case Hearts = 'H'; case Spades = 'S'; case Empty = '';
        const Wild = 'H'; private const SECRET = 7;
        public function color(): string { return $this === self::Hearts ? 'red' : 'black'; }
        public static function make(string $letter): ?static { return self::tryFrom($letter); }
        private function hidden(): int { return 1; }
    }
    enum Level: int { case Low = -1; case None = 0; case High = PHP_INT_MAX; }
    enum Nothing { const X = 1; public static function from(): int { return 1; } public static function tryFrom(): int { return 2; } public function __call(string $name, array $values): string { return $name; } }
    function enum_facts(\UnitEnum $e): array { return $e instanceof \BackedEnum ? [$e::class, $e->name, $e->value] : [$e::class, $e->name]; }
    function enum_get(string $class, string $name): \UnitEnum { return constant("$class::$name"); }
    function enum_same(Suit $a, ?Suit $b = null): bool { return $a === $b; }
}
namespace Mine {
    enum Mood: string { case Good = 'g'; const Best = self::Good; const TEXT = 'no case'; }
}
namespace {
    // Lengths change with the name of the namespace, so the results do not show them.
    function run(callable $f, string $space): string {
        try { ob_start(); var_dump($f($space)); $r = ob_get_clean(); } catch (Throwable $e) { ob_end_clean(); $r = get_class($e) . ': ' . preg_replace('/, called in .*/', '', $e->getMessage()); }
        return preg_replace(['/#\d+/', '/string\(\d+\)/', '/\b[EO]:\d+:/', '/s:\d+:/'], ['#', 'string', 'E:', 's:'], str_replace(['Types', 'types'], ['Plain', 'plain'], $r));
    }
    function same(string $what, callable $f): void {
        [$a, $b] = [run($f, 'Types'), run($f, 'Plain')];
        if ($a !== $b) { $at = strspn($a ^ $b, "\0"); echo "FAIL $what\n--- Blood\n", substr($a, max(0, $at - 200), 500), "\n--- PHP\n", substr($b, max(0, $at - 200), 500), "\n"; exit(1); }
    }
    foreach (['Direction', 'Suit', 'Level', 'Nothing'] as $enum) {
        same("reflection of $enum", function ($s) use ($enum) {
            $r = new ReflectionEnum("$s\\$enum"); $names = $r->getInterfaceNames(); sort($names);
            $methods = array_map(fn($m) => [$m->name, Reflection::getModifierNames($m->getModifiers()), $m->getNumberOfParameters(), preg_replace('/\bself\b/', $m->class, (string) $m->getReturnType())], $r->getMethods()); sort($methods);
            return [$r->isEnum(), $r->isFinal(), $r->isInstantiable(), $r->isCloneable(), $r->isBacked(), (string) $r->getBackingType(), $names, $methods,
                array_map(fn($c) => [$c->name, $c->isEnumCase(), Reflection::getModifierNames($c->getModifiers()), $c->getValue()], $r->getReflectionConstants()),
                array_map(fn($p) => [$p->name, (string) $p->getType(), Reflection::getModifierNames($p->getModifiers())], $r->getProperties())];
        });
        same("cases of $enum", fn($s) => [("$s\\$enum")::cases(), enum_exists("$s\\$enum"), count(("$s\\$enum")::cases())]);
        same("use $enum", fn($s) => array_map(fn($c) => [$c, unserialize(serialize($c)) === $c, serialize($c), var_export($c, true), (array) $c, $c === constant($c::class . "::$c->name"), $c == new stdClass, $c < $c, (bool) $c], ("$s\\$enum")::cases()));
        same("new $enum", fn($s) => new ("$s\\$enum"));
        same("child of $enum", fn($s) => (new ReflectionClass("$s\\$enum"))->newInstanceWithoutConstructor());
    }
    foreach ([
        'from' => fn($s) => [("$s\\Suit")::from('H'), ("$s\\Suit")::from(''), ("$s\\Level")::from(PHP_INT_MAX), ("$s\\Level")::from('-1'), ("$s\\Suit")::from('H') === ("$s\\Suit")::Hearts],
        'tryFrom' => fn($s) => [("$s\\Suit")::tryFrom('x'), ("$s\\Level")::tryFrom(5), ("$s\\Level")::tryFrom(0)],
        'from, wrong string' => fn($s) => ("$s\\Suit")::from('x'), 'from, wrong int' => fn($s) => ("$s\\Level")::from(3), 'from, wrong type' => fn($s) => ("$s\\Level")::from('abc'), 'no from' => fn($s) => ("$s\\Direction")::from('Up'),
        'json' => fn($s) => json_encode([("$s\\Suit")::Hearts, 'l' => ("$s\\Level")::High]), 'json without a value' => fn($s) => json_encode(("$s\\Direction")::Up, JSON_THROW_ON_ERROR),
        'match' => fn($s) => array_map(fn($c) => match ($c) { ("$s\\Suit")::Hearts => 1, ("$s\\Suit")::Spades => 2, default => 3 }, ("$s\\Suit")::cases()),
        'methods' => fn($s) => [("$s\\Direction")::Up->opposite(), ("$s\\Direction")::Down->opposite()->opposite(), ("$s\\Suit")::Hearts->color(), ("$s\\Suit")::Empty->color(), ("$s\\Suit")::make('S'), ("$s\\Suit")::make('?')],
        'constants' => fn($s) => [("$s\\Suit")::Wild, ("$s\\Suit")::SHADES, ("$s\\Nothing")::X, ("$s\\Suit")::Hearts instanceof ("$s\\HasColor"), ("$s\\Suit")::Hearts instanceof BackedEnum, ("$s\\Direction")::Up instanceof BackedEnum],
        'own from' => fn($s) => [("$s\\Nothing")::from(), ("$s\\Nothing")::tryFrom()],
        'private constant' => fn($s) => ("$s\\Suit")::SECRET, 'private method' => fn($s) => ("$s\\Suit")::Hearts->hidden(), 'unknown case' => fn($s) => ("$s\\Suit")::Clubs,
        'change the name' => function ($s) { $c = ("$s\\Suit")::Hearts; $c->name = 'x'; }, 'new property' => function ($s) { $c = ("$s\\Suit")::Hearts; $c->other = 1; },
        'unserialize a wrong case' => fn($s) => @unserialize('E:' . strlen("$s\\Suit:Clubs") . ":\"$s\\Suit:Clubs\";"),
        'facts' => fn($s) => array_map("$s\\enum_facts", [...("$s\\Suit")::cases(), ("$s\\Level")::Low, ("$s\\Direction")::Down, Mine\Mood::Good]), 'facts of no enum' => fn($s) => ("$s\\enum_facts")(new stdClass),
        'get' => fn($s) => [("$s\\enum_get")("$s\\Suit", 'Spades') === ("$s\\Suit")::Spades, ("$s\\enum_get")('Mine\Mood', 'Good'), ("$s\\enum_get")('Mine\Mood', 'Best')],
        'get an unknown case' => fn($s) => ("$s\\enum_get")("$s\\Suit", 'Clubs'), 'get from an unknown enum' => fn($s) => ("$s\\enum_get")('No\Enum', 'A'),
        'same' => fn($s) => [("$s\\enum_same")(("$s\\Suit")::Hearts, ("$s\\Suit")::Hearts), ("$s\\enum_same")(("$s\\Suit")::Hearts, ("$s\\Suit")::Spades), ("$s\\enum_same")(("$s\\Suit")::Hearts)], 'wrong enum' => fn($s) => ("$s\\enum_same")(("$s\\Direction")::Up),
        'keys' => function ($s) { $m = new WeakMap; $m[("$s\\Suit")::Hearts] = 1; $o = new SplObjectStorage; $o[("$s\\Suit")::Hearts] = 2; return [$m[("$s\\Suit")::from('H')], $o[("$s\\Suit")::from('H')]]; },
        'many calls' => function ($s) { for ($i = 0; $i < 2000; $i++) { $c = ("$s\\Direction")::Up->opposite(); ("$s\\enum_get")("$s\\Suit", 'Hearts'); } return $c; },
    ] as $what => $f) same($what, $f);
    // PHP 8.3 can clone the enums of all extensions, also its own ones.
    $clone = function (UnitEnum $c) { try { return (clone $c) === $c ? 'same' : 'other'; } catch (Error $e) { return str_replace($c::class, '', $e->getMessage()); } };
    $own = PHP_VERSION_ID >= 80300 ? Random\IntervalBoundary::ClosedOpen : Plain\Suit::Hearts;
    if ($clone(Types\Suit::Hearts) !== $clone($own)) { echo 'FAIL clone: ', $clone(Types\Suit::Hearts), "\n"; exit(1); }

    // A constant that is not a case.
    try { Types\enum_get('Mine\Mood', 'TEXT'); echo "FAIL not a case\n"; exit(1); } catch (Error $e) { if ($e->getMessage() !== 'Mine\Mood::TEXT is not a case of an enum') { echo 'FAIL not a case: ', $e->getMessage(), "\n"; exit(1); } }
    echo "enums OK\n";
}
