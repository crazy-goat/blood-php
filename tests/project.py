#!/usr/bin/env python3
"""Follows docs/own-project.md in an empty folder, with the package from this checkout.

project.py           the local steps
project.py --docker  the steps in Docker instead, for the PHP images in the variable IMAGES;
                     an image with "alpine" in its tag uses the Dockerfile for Alpine
"""

import os
import re
import shutil
import subprocess
import sys
import textwrap

os.chdir(os.path.dirname(os.path.dirname(os.path.abspath(__file__))))
root = os.path.abspath(os.environ.pop("OUT", "out")) + "/project"  # build.sh in the new project must not get OUT


def blocks(page, language):
    text = open(page, encoding="utf-8").read()
    return [textwrap.dedent(b) for b in re.findall(rf"^ *```{language}\n(.*?)^ *```", text, re.S | re.M)]


def write(name, text):
    path = os.path.join(root, name)
    os.makedirs(os.path.dirname(path), exist_ok=True)
    with open(path, "w", encoding="utf-8") as f:
        f.write(text)


def run(script, want):
    got = subprocess.run(["sh", "-ec", script], cwd=root, stdout=subprocess.PIPE, text=True)
    if got.returncode != 0 or not got.stdout.endswith(want):
        sys.exit(f"FAIL  project: status {got.returncode}\n{script}\n{got.stdout}")


page = "docs/own-project.md"
shell = blocks(page, "bash")
ignored = blocks(page, "text")
shutil.rmtree(root, ignore_errors=True)
# In place of the clone: the files of the package, without the one that build.sh makes.
if "cp -R blood-php/pkg/php pkg/php" not in shell[1] or not os.path.exists("pkg/php/LICENSE"):
    sys.exit("FAIL  project: the page does not copy pkg/php with its license")
shutil.copytree("pkg/php", f"{root}/pkg/php", ignore=shutil.ignore_patterns("php_version.blood", ".build-lock"))
package, code = blocks("docs/first-extension.md", "blood")
write("pkg/demo/package.blood", package)
write("pkg/demo/demo.blood", code)
write("workspace.blood", blocks(page, "blood")[0])
write(".gitignore", ignored[0])
write(".dockerignore", ignored[1])
write("tests/demo.php", blocks(page, "php")[0])
write("Dockerfile", blocks(page, "dockerfile")[0])
write("Dockerfile.alpine", blocks(page, "dockerfile")[1])

if sys.argv[1:] != ["--docker"]:
    run(shell[2], "abab\n")
    run('php -d extension="$PWD/out/demo.so" tests/demo.php', "OK\n")
    print("ok    project")
    sys.exit()
for image in os.environ.get("IMAGES", "8.4-cli").split():
    build, files = [s.replace("8.4-cli", image).replace("my-php", "blood-php-project") for s in shell[3:5]]
    if "alpine" in image:
        build, files = [s.replace("docker build ", "docker build -f Dockerfile.alpine ") for s in (build, files)]
    run(build, "abab\n")
    run(files + "ls out/8.4\n", "demo.so\n")
    print(f"ok    project in Docker, PHP {image}")
subprocess.run(["docker", "rmi", "blood-php-project"], check=True, stdout=subprocess.DEVNULL)
