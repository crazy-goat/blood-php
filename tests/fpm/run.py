#!/usr/bin/env python3
"""Runs blood_hello and blood_types in PHP-FPM.

usage: run.py PHP_FPM WORK_DIR PART [REQUESTS]
PART is load, load-opcache, interrupted or memory. The parts can run at the same time with different WORK_DIRs.
WORK_DIR gets the socket, the configuration and the log. Its path must be short.
"""

import ctypes
import os
import re
import signal
import socket
import struct
import subprocess
import sys
import threading
import time

fpm, work, part = sys.argv[1], os.path.abspath(sys.argv[2]), sys.argv[3]
requests = int(sys.argv[4]) if len(sys.argv) > 4 else 20000
os.makedirs(work, exist_ok=True)
here = os.path.dirname(os.path.abspath(__file__))
sock, log = f"{work}/fpm.sock", f"{work}/fpm.log"
failed = False


def record(kind, data):
    return struct.pack("!BBHHBB", 1, kind, 1, len(data), 0, 0) + data


def length(n):
    return bytes([n]) if n < 128 else struct.pack("!I", n | 0x80000000)


def request(query):
    """Sends one FastCGI request. Returns the body, or None if the worker closed the connection."""
    params = {"SCRIPT_FILENAME": f"{here}/page.php", "SCRIPT_NAME": "/page.php", "REQUEST_METHOD": "GET", "QUERY_STRING": query}
    data = b"".join(length(len(k)) + length(len(v)) + k + v for k, v in ((k.encode(), v.encode()) for k, v in params.items()))
    out, buf = b"", b""
    try:
        with socket.socket(socket.AF_UNIX) as s:
            s.settimeout(60)
            s.connect(sock)
            s.sendall(record(1, struct.pack("!HB5x", 1, 0)) + record(4, data) + record(4, b"") + record(5, b""))
            while chunk := s.recv(65536):
                buf += chunk
    except OSError:
        return None
    ended = False
    while len(buf) >= 8:
        _, kind, _, size, pad, _ = struct.unpack("!BBHHBB", buf[:8])
        if kind == 6:
            out += buf[8 : 8 + size]
        ended |= kind == 3
        buf = buf[8 + size + pad :]
    return out.partition(b"\r\n\r\n")[2].decode(errors="replace") if ended else None


def memory(pid, rss):
    """Memory of a process in KB. macOS compresses pages, and then the RSS is smaller, so a leak can hide."""
    if sys.platform != "darwin":
        return rss
    info = (ctypes.c_uint64 * 64)()
    if ctypes.CDLL("/usr/lib/libproc.dylib").proc_pid_rusage(pid, 0, info) != 0:
        return rss
    return info[9] // 1024  # rusage_info_v0.ri_phys_footprint


def check(ok, what):
    global failed
    failed |= not ok
    print(("ok    " if ok else "FAIL  ") + what, flush=True)


class Fpm:
    def __init__(self, children, opcache):
        open(log, "w").close()
        with open(f"{work}/fpm.conf", "w") as f:
            f.write(
                f"[global]\nerror_log={log}\ndaemonize=no\n[www]\nlisten={sock}\npm=static\npm.max_children={children}\ncatch_workers_output=yes\n"
                "php_admin_value[blood_types.int]=4K\nphp_value[blood_types.system]=pool\nphp_value[blood_types.positive]=9\n"
            )
        args = [fpm, "-n", "-F", "-y", f"{work}/fpm.conf"]
        if os.geteuid() == 0:
            args.append("-R")
        for e in ("hello", "types"):
            args += ["-d", f"extension={os.path.abspath(os.environ.get('OUT', 'out'))}/{e}.so"]
        # Before PHP 8.5, opcache is a separate file, and `-n` does not load it.
        if opcache and "Zend OPcache" not in subprocess.run([fpm, "-n", "-m"], capture_output=True, text=True).stdout:
            args += ["-d", "zend_extension=opcache"]
        args += ["-d", f"opcache.enable={int(opcache)}", "-d", "display_errors=1", "-d", "html_errors=0"]
        self.p = subprocess.Popen(args, stdout=subprocess.DEVNULL, stderr=subprocess.DEVNULL)
        self.wait()
        state = request("action=opcache")
        if state != str(int(opcache)):
            self.stop()
            sys.exit(f"FAIL  opcache must be {'on' if opcache else 'off'}, but the page says {state!r}")

    def wait(self):
        for _ in range(100):
            if request("action=work"):
                return
            time.sleep(0.1)
        self.stop()
        sys.exit("PHP-FPM does not answer:\n" + open(log).read())

    def memory(self):
        """Memory in KB for each worker."""
        rows = subprocess.run(["ps", "-A", "-o", "pid=,ppid=,rss="], capture_output=True, text=True).stdout.split("\n")
        rows = [list(map(int, r.split())) for r in rows if r]
        return {pid: memory(pid, rss) for pid, parent, rss in rows if parent == self.p.pid}

    def crashes(self):
        return re.findall(r"exited on signal.*", open(log).read())

    def stop(self):
        self.p.send_signal(signal.SIGTERM)
        self.p.wait(20)


def load(count, clients=8):
    """Sends `count` work requests. Returns the wrong answers."""
    wrong, lock, left = [], threading.Lock(), iter(range(count))

    def client():
        while True:
            with lock:
                if next(left, None) is None:
                    return
            body = request("action=work")
            if not body or not body.startswith("OK "):
                wrong.append(body)

    threads = [threading.Thread(target=client) for _ in range(clients)]
    for t in threads:
        t.start()
    for t in threads:
        t.join()
    return wrong


def test_load(opcache):
    print(f"--- load, 4 workers, opcache {'on' if opcache else 'off'}")
    f = Fpm(4, opcache)
    wrong = load(requests // 4)
    before = f.memory()
    start = time.time()
    wrong += load(requests)
    seconds = time.time() - start
    after = f.memory()
    check(not wrong, f"{requests + requests // 4} requests, {len(wrong)} wrong {wrong[:2]}, {requests / seconds:.0f} per second")
    check(before.keys() == after.keys() and not f.crashes(), "no worker stopped")
    growth = max((after.get(p, 0) - before[p] for p in before), default=0)
    check(growth < 1024, f"largest memory growth {growth} KB")
    f.p.send_signal(signal.SIGUSR2)
    time.sleep(2)
    f.wait()
    check(not load(400), "400 requests after a reload")
    f.stop()


INTERRUPTED = (
    ("settings", "OK "),
    ("reenter", "OK "),
    ("trap", "OK "),
    ("exit", "exited"),
    ("callback_exit", "exited"),
    ("callback_fatal", "Cannot"),
    ("direct_fatal", "Cannot"),
    ("timeout", "Maximum execution time"),
)
MEMORY = (
    ("memory_string", "Allowed memory size"),
    ("memory_array", "Allowed memory size"),
    ("memory_object", "Allowed memory size"),
    ("memory_result", "Allowed memory size"),
    ("fatal", "Allowed memory size"),
)


def flat_blocks(lows):
    """Counts the blocks of rounds in which the memory did not grow. `lows` has the lowest memory of each block, in KB."""
    return sum(b - a <= 4096 for a, b in zip(lows, lows[1:], strict=False))


# The C library takes and gives back up to about 75 MB between two blocks, so some blocks can grow without a leak.
# A steady leak grows in all blocks.
FLAT = 2
BLOCKS = 8
assert flat_blocks([n * 100 * 200 for n in range(BLOCKS)]) == 0, "200 KB in each round"
assert flat_blocks([n * 5 * 2048 for n in range(BLOCKS)]) == 0, "2 MB in each 20 rounds"
assert flat_blocks([40000, 75000, 75100, 40100]) == FLAT, "a new level, and back"


def test_interrupted(actions):
    print("--- interrupted calls, 1 worker")
    f = Fpm(1, True)
    for action, want in actions:
        pid = request("action=work")
        # A call to `timeout` takes more than a second.
        size = 1 if action == "timeout" else 100
        bodies = []
        lows = []
        while len(lows) < BLOCKS and flat_blocks(lows) < FLAT:
            used = []
            for _ in range(size):
                bodies.append(request(f"action={action}"))
                again = request("action=work")
                if again != pid:
                    bodies.append(f"then: {again}, before: {pid}")
                used.append(sum(f.memory().values()))
            lows.append(min(used))
        bad = [b for b in bodies if not b or want not in b]
        check(not bad, f"{action}: {len(lows) * size} times, the same worker continues {[str(b)[:200] for b in bad[:2]]}")
        check(flat_blocks(lows) >= FLAT, f"{action}: lowest memory in each block of {size}: {lows} KB")
    before = f.memory()
    answer = request("action=trap&n=10000")
    after = f.memory()
    check(str(answer).startswith("OK ") and before.keys() == after.keys(), f"10000 traps in one request: {str(answer)[:200]}")
    growth = sum(after.values()) - sum(before.values())
    check(growth <= 10240, f"10000 traps: {growth} KB")
    check(not f.crashes(), f"no worker crashed {f.crashes()[:3]}")
    f.stop()


{
    "load": lambda: test_load(False),
    "load-opcache": lambda: test_load(True),
    "interrupted": lambda: test_interrupted(INTERRUPTED),
    "memory": lambda: test_interrupted(MEMORY),
}[part]()
sys.exit(failed)
