<?php
// The example pkg/money.
use Example\{Money, CurrencyMismatch};
function check(mixed $got, mixed $want, string $what): void { if ($got !== $want) { echo "FAIL $what\ngot:  "; var_dump($got); echo 'want: '; var_dump($want); exit(1); } }
function error(Closure $run): string { try { $run(); } catch (Throwable $e) { return get_class($e) . ': ' . $e->getMessage(); } return 'no error'; }
$a = new Money(1250, 'EUR'); $b = Money::parse('0.50 EUR'); $usd = new Money(1250, 'USD');
check([(string) $a, "$b", $a->amount, $a->currency], ['12.50 EUR', '0.50 EUR', 1250, 'EUR'], 'values');
check([(string) ($a + $b), (string) ($a - $b * 100), (string) (3 * $b)], ['13.00 EUR', '-37.50 EUR', '1.50 EUR'], 'operators');
$sum = $a; $sum += $b; check(["$sum", "$a"], ['13.00 EUR', '12.50 EUR'], 'a new object');
check([$a > $b, $a == new Money(1250, 'EUR'), $a == $usd, $a < $usd, $a > $usd, max($a, $b) === $a], [true, true, false, false, false, true], 'comparison');
$list = [$a, $b, new Money(700, 'EUR')]; sort($list); check(implode(', ', $list), '0.50 EUR, 7.00 EUR, 12.50 EUR', 'sort');
check(implode(', ', Money::parse('10.00 EUR')->split(3)), '3.34 EUR, 3.33 EUR, 3.33 EUR', 'split');
check(array_sum(array_map(fn($m) => $m->amount, (new Money(-1001, 'EUR'))->split(7))), -1001, 'the sum of the parts');
check(error(fn() => $a + $usd), 'Example\CurrencyMismatch: EUR and USD are different currencies', 'different currencies');
check([is_subclass_of(CurrencyMismatch::class, DomainException::class), $a instanceof Stringable], [true, true], 'classes');
check(error(fn() => $a + 1), 'TypeError: Unsupported operand types: Example\Money + int', 'other operand');
check(error(fn() => $a / 2), 'TypeError: Unsupported operand types: Example\Money / int', 'other operator');
check(error(fn() => new Money(PHP_INT_MAX, 'EUR') + $b), 'OverflowException: The amount is too large', 'overflow');
check(error(fn() => new Money(1, 'eur')), 'ValueError: Example\Money::__construct(): Argument #2 ($currency) must be three capital letters, such as EUR', 'currency');
check(error(fn() => Money::parse('12,50 EUR')), 'ValueError: Example\Money::parse(): Argument #1 ($text) must be an amount such as "12.50 EUR"', 'wrong text');
check(error(fn() => $a->split(0)), 'ValueError: Example\Money::split(): Argument #1 ($parts) must be between 1 and 10000', 'parts');
check(error(fn() => $a->amount = 1), 'Error: Cannot modify readonly property Example\Money::$amount', 'readonly');
check([unserialize(serialize($a)) == $a, (string) clone $a, json_encode($a)], [true, '12.50 EUR', '{"amount":1250,"currency":"EUR"}'], 'serialize, clone and JSON');
echo "money OK\n";
