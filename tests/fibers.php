<?php
// Fibers and calls to the extension. A trap jumps to the call that started last, so no fiber can change during a call.
require __DIR__ . '/child.php';
function check(mixed $got, mixed $want, string $what): void { if ($got !== $want) { echo "FAIL $what\ngot:  "; var_dump($got); echo 'want: '; var_dump($want); exit(1); } }
function error(Closure $run): string { try { $run(); } catch (Throwable $e) { return get_class($e) . ': ' . $e->getMessage(); } return 'no error'; }
const REFUSED = 'FiberError: Cannot switch fibers in current execution context';
$trap = '/^Error: Types\\\\trap_after\(\): Blood trap: assertion_failed in types:types.trap_after at /';

// PHP code that the extension calls cannot change the fiber.
$fiber = new Fiber(fn() => error(fn() => Types\call_with(fn() => Fiber::suspend(1)))); $fiber->start(); check($fiber->getReturn(), REFUSED, 'suspend');
check(error(fn() => Types\call_with(fn() => (new Fiber(fn() => 1))->start())), REFUSED, 'start');
$waits = new Fiber(fn() => Fiber::suspend('a')); check($waits->start(), 'a', 'before the call');
check(error(fn() => Types\call_with(fn() => $waits->resume(2))), REFUSED, 'resume'); check(error(fn() => Types\call_with(fn() => $waits->throw(new Exception()))), REFUSED, 'throw');
check([$waits->isSuspended(), $waits->resume(3), $waits->getReturn()], [true, null, 3], 'the fiber can continue after the call');

// A trap goes to its own call. Before, each of these three stopped PHP or gave the error to the wrong fiber.
$log = [];
$one = new Fiber(function () use (&$log) { $log[] = error(fn() => Types\trap_after(fn() => Fiber::suspend('one'))); $log[] = 'end of one'; });
$two = new Fiber(function () use (&$log) { $log[] = error(fn() => Types\call_with(fn() => Fiber::suspend('two'))); $log[] = 'end of two'; });
$one->start(); $two->start(); if ($one->isSuspended()) $one->resume(); if ($two->isSuspended()) $two->resume();
check(preg_match($trap, $log[0]), 1, 'trap in the first fiber'); check(array_slice($log, 1), ['end of one', REFUSED, 'end of two'], 'two fibers');
$inner = new Fiber(fn() => Types\call_with(fn() => Fiber::suspend('inner')));
check(preg_match($trap, error(fn() => Types\trap_after(fn() => $inner->start()))), 1, 'trap after the start of a fiber'); check($inner->isStarted(), false, 'the fiber did not start');
$log = []; $late = new Fiber(function () use (&$log) { $log[] = error(fn() => Types\trap_after(fn() => Fiber::suspend())); $log[] = 'end of late'; }); $late->start();
$main = Types\call_with(function () use ($late) { if ($late->isSuspended()) $late->resume(); return 'main'; });
check(preg_match($trap, $log[0] ?? ''), 1, 'trap in a fiber'); check([$main, $log[1] ?? null], ['main', 'end of late'], 'a call on the main stack after the trap in a fiber');

// Fibers work again after each end of a call: a result, an exception and a trap.
$works = fn() => (new Fiber(fn() => Fiber::suspend('works')))->start();
Types\call_with(fn() => 1); check($works(), 'works', 'after a result');
check(error(fn() => Types\call_with(fn() => throw new Exception('x'))), 'Exception: x', 'exception'); check($works(), 'works', 'after an exception');
error(fn() => Types\trap_after(fn() => 1)); check($works(), 'works', 'after a trap');
error(fn() => Types\call_with(fn() => error(fn() => Types\trap_after(fn() => 1)) . Types\call_with(fn() => 2))); check($works(), 'works', 'after calls in calls');
// Many fibers that call the extension between their stops.
$fibers = []; for ($i = 0; $i < 20; $i++) { $fibers[] = $f = new Fiber(function () use ($i) { $sum = 0; for ($n = 0; $n < 5; $n++) { $sum += Types\call_with(fn() => $i); Fiber::suspend(); } return $sum; }); $f->start(); }
for ($n = 0; $n < 5; $n++) foreach ($fibers as $f) $f->resume();
check(array_map(fn($f) => $f->getReturn(), $fibers), array_map(fn($i) => $i * 5, range(0, 19)), 'fibers by turns');
// PHP ends a fiber that waits when its object goes away, also during a call.
$log = []; $gone = new Fiber(function () use (&$log) { try { Fiber::suspend(); } finally { $log[] = Types\call_with(fn() => 'finally'); } }); $gone->start();
Types\call_with(function () use (&$gone) { $gone = null; gc_collect_cycles(); }); check([$log, $works()], [['finally'], 'works'], 'the end of a fiber in a call');

// The code after a fatal error or `exit` in a call can use fibers.
foreach (['exit;', 'ini_set("memory_limit", "4M"); str_repeat("x", 50000000);'] as $end) {
    $code = 'register_shutdown_function(function () { echo "fiber ", (new Fiber(fn() => Fiber::suspend("works")))->start(), "\n"; }); Types\call_with(function () { ' . $end . ' });';
    $output = shell_exec(escapeshellarg(PHP_BINARY) . ' -n -d display_errors=1 -d extension=' . escapeshellarg(getenv('EXTENSION')) . script($code) . ' 2>&1');
    check(str_contains($output, "fiber works\n"), true, "$end: $output");
}
echo "fibers ok\n";
