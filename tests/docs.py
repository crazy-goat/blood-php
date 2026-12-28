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
extension = extension.replace(
    "    provide {",
    '    m.function("demo_double", [php.int("n")], .Int, double)\n'
    '    m.function("demo_squares", [php.array("a")], .Array, squares)\n'
    "    m.class(counter())\n" + textwrap.indent(blocks("docs/constants.md", "blood")[0], "    ") + "    provide {",
)
parts = [extension, readme[readme.index("fn double") :], *blocks("docs/arrays.md", "blood"), *blocks("docs/classes.md", "blood")]
test = r"""
echo demo_repeat("ab", 3), demo_repeat("x"), " ", demo_double(21), " ", json_encode(demo_squares([1, 2, 3])), " ";
$c = new Demo\Counter(5); $c->step = 2; echo $c->add(), " ";
try { demo_repeat("a", -1); } catch (ValueError $e) { echo $e->getMessage(), " "; }
"""
test += "echo DEMO_LIMIT, ' ', \\Demo\\VERSION;"
want = "abababxx 42 [1,4,9] 7 demo_repeat(): Argument #2 ($times) must be greater than or equal to 0 100 1.2"
os.makedirs("pkg/demo")
try:
    with open("pkg/demo/package.blood", "w", encoding="utf-8") as f:
        f.write(package)
    with open("pkg/demo/demo.blood", "w", encoding="utf-8") as f:
        f.write("\n".join(parts))
    subprocess.run(["sh", "pkg/php/build.sh", "demo"], check=True)
    php = [os.environ.get("PHP", "php"), "-n", "-d", f"extension={os.getcwd()}/out/demo.so", "-r", test]
    got = subprocess.run(php, check=True, capture_output=True, text=True).stdout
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
