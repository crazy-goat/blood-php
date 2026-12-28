#!/usr/bin/env python3
"""Builds the Blood examples from the documentation as one extension and calls them.

It makes the package pkg/demo, as docs/first-extension.md says, and removes it at the end.
"""

import os
import re
import shutil
import subprocess
import sys
import textwrap

os.chdir(os.path.dirname(os.path.dirname(os.path.abspath(__file__))))


def blocks(page, language):
    text = open(page, encoding="utf-8").read()
    found = re.findall(rf"^ *```{language}\n(.*?)^ *```", text, re.S | re.M)
    return [textwrap.dedent(block) for block in found]


if os.path.exists("pkg/demo"):
    sys.exit("pkg/demo exists; move it away first")

package, extension = blocks("docs/first-extension.md", "blood")
readme = blocks("README.md", "blood")[0]
functions = blocks("docs/functions.md", "blood")
extension = extension.replace(
    "    m\n}",
    '    m.function("demo_double(int n): int", double)\n'
    '    m.function("demo_squares(array a): array", squares)\n'
    '    m.function("demo_kind(int|string|null v): string", kind)\n'
    + textwrap.indent(functions[2] + functions[4], "    ")
    + "    m.class(counter())\n"
    + textwrap.indent(blocks("docs/constants.md", "blood")[0], "    ")
    + "    m\n}",
)
parts = [
    extension,
    readme[readme.index("fn double") :],
    functions[0],
    functions[1],
    functions[3],
    *blocks("docs/arrays.md", "blood"),
    *blocks("docs/classes.md", "blood"),
]
# A mistake in the description must stop PHP with a message. The first two messages are in the documentation.
broken_starts = {
    'm.function("demo_repeat(strin text): string", repeat)': (
        '"demo_repeat(strin text): string": the package does not know the type strin here'
    ),
    'm.constant("DEMO_LIST", .Array(php.Array.new()))': '"DEMO_LIST": a constant cannot be an array',
    "m.class(broken())": 'class Broken: "n()": the result type is missing',
    "assert false": "Blood trap: assertion_failed in demo:demo.describe at ",
}
test = r"""
echo demo_repeat("ab", 3), demo_repeat("x"), " ", demo_double(21), " ", json_encode(demo_squares([1, 2, 3])), " ";
$c = new Demo\Counter(5); $c->step = 2; echo $c->add(), " ";
try { demo_repeat("a", -1); } catch (ValueError $e) { echo $e->getMessage(), " "; }
"""
test += "echo DEMO_LIMIT, ' ', \\Demo\\VERSION;"
test += "echo ' ', demo_kind(null), demo_kind('1'), demo_split('AB', $p), json_encode($p), demo_sum(1, 2, 3);"
want = "abababxx 42 [1,4,9] 7 demo_repeat(): Argument #2 ($times) must be greater than or equal to 0 100 1.2 nullstring2[65,66]6"
os.makedirs("pkg/demo")
try:
    with open("pkg/demo/package.blood", "w", encoding="utf-8") as f:
        f.write(package)
    with open("pkg/demo/demo.blood", "w", encoding="utf-8") as f:
        f.write("\n".join(parts))
    subprocess.run(["sh", "pkg/php/build.sh", "demo"], check=True)
    php = [os.environ.get("PHP", "php"), "-n", "-d", f"extension={os.getcwd()}/out/demo.so", "-r", test]
    got = subprocess.run(php, check=True, capture_output=True, text=True).stdout
    broken_class = 'fn broken() -> php.Class {\n    let c = php.class("Broken")\n    c.method("n()", add)\n    c\n}\n'
    for line, cause in broken_starts.items():
        with open("pkg/demo/demo.blood", "w", encoding="utf-8") as f:
            f.write("\n".join(parts).replace("    m\n}", f"    {line}\n    m\n}}", 1) + broken_class)
        subprocess.run(["sh", "pkg/php/build.sh", "demo"], check=True, stdout=subprocess.DEVNULL)
        start = subprocess.run(php, capture_output=True, text=True)
        output = start.stdout + start.stderr
        if start.returncode <= 0 or f"Fatal error: The extension did not start: {cause}" not in output:
            sys.exit(f"FAIL  start with {line}: status {start.returncode}\n{output}")
    print("ok    errors at the start")
finally:
    shutil.rmtree("pkg/demo")
if got != want:
    sys.exit(f"FAIL  docs\ngot:  {got}\nwant: {want}")

broken = []
for folder in (".", "docs"):
    for page in sorted(os.listdir(folder)):
        if page.endswith(".md"):
            for link in re.findall(r"\]\(([^)#]+)", open(os.path.join(folder, page), encoding="utf-8").read()):
                if "://" not in link and not os.path.exists(os.path.join(folder, link)):
                    broken.append(f"{folder}/{page}: {link}")
if broken:
    sys.exit("FAIL  links\n" + "\n".join(broken))
print("ok    docs")
