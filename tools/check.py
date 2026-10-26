#!/usr/bin/env python3
"""Run local checks without proprietary Bitrix core or access to the user's site."""
import argparse
import os
from pathlib import Path
import shutil
import socket
import subprocess
import sys
import tempfile
import time
import urllib.error
import urllib.request

ROOT = Path(__file__).resolve().parents[1]
parser = argparse.ArgumentParser()
parser.add_argument("--browser", action="store_true")
args = parser.parse_args()
php = os.environ.get("CF_PHP") or shutil.which("php") or "/workspace/.tools/php/php"
if not Path(php).is_file():
    raise SystemExit("PHP CLI is required; run tools/setup-local.sh or set CF_PHP")

files = sorted((ROOT / "site").rglob("*.php")) + sorted((ROOT / "tests").rglob("*.php"))
for file in files:
    result = subprocess.run([php, "-d", "short_open_tag=1", "-l", str(file)], capture_output=True, text=True)
    if result.returncode:
        raise SystemExit(result.stdout + result.stderr)
print(f"PASS PHP syntax: {len(files)} files", flush=True)
subprocess.run([php, str(ROOT / "tests/portal.php")], cwd=ROOT, check=True)

with tempfile.TemporaryDirectory(prefix="comfysan-http-") as directory:
    environment = dict(os.environ, CF_TEST_ROOT=directory)
    subprocess.run([php, str(ROOT / "tests/fixtures/seed.php")], env=environment, cwd=ROOT, check=True)
    with socket.socket() as sock:
        sock.bind(("127.0.0.1", 0))
        port = sock.getsockname()[1]
    base = f"http://127.0.0.1:{port}"
    environment["CF_TEST_URL"] = base
    with open(Path(directory) / "server.log", "w+") as log:
        process = subprocess.Popen([php, "-d", "upload_max_filesize=25M", "-d", "post_max_size=27M", "-d", "display_errors=0", "-S", f"127.0.0.1:{port}", str(ROOT / "tests/fixtures/router.php")], env=environment, cwd=ROOT, stdout=log, stderr=log)
        try:
            for attempt in range(50):
                if process.poll() is not None:
                    raise RuntimeError("PHP fixture server exited")
                try:
                    with urllib.request.urlopen(base + "/personal/", timeout=1) as response:
                        if response.status == 200:
                            break
                except (OSError, urllib.error.URLError):
                    time.sleep(0.1)
            else:
                raise RuntimeError("PHP fixture server did not become ready")
            subprocess.run([sys.executable, str(ROOT / "tests/http_smoke.py")], env=environment, cwd=ROOT, check=True)
            if args.browser:
                subprocess.run(["node", str(ROOT / "tests/browser.cjs")], env=environment, cwd=ROOT, check=True)
            log.flush()
            log.seek(0)
            errors = [line for line in log.read().splitlines() if any(marker in line for marker in ["PHP Warning", "PHP Fatal", "PHP Deprecated"])]
            if errors:
                raise RuntimeError("\n".join(errors))
        except Exception:
            log.flush()
            log.seek(0)
            print(log.read()[-3500:], file=sys.stderr)
            raise
        finally:
            process.terminate()
            try:
                process.wait(timeout=5)
            except subprocess.TimeoutExpired:
                process.kill()
                process.wait()
