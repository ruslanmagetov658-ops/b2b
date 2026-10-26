#!/bin/sh
# Installs only workspace-local verification tools; does not touch site source or server configuration.
set -eu
CF_REPO_ROOT=$(CDPATH= cd -- "$(dirname -- "$0")/.." && pwd)
CF_TOOL_ROOT=/workspace/.tools
mkdir -p "$CF_TOOL_ROOT/apt/lists/partial" "$CF_TOOL_ROOT/apt/cache/archives/partial" "$CF_TOOL_ROOT/php/packages" "$CF_TOOL_ROOT/php/runtime" "$CF_TOOL_ROOT/php/sessions" "$CF_TOOL_ROOT/browserqa"
cat > "$CF_TOOL_ROOT/apt/sources.list" <<'SOURCES'
deb [signed-by=/usr/share/keyrings/debian-archive-keyring.gpg] https://deb.debian.org/debian trixie main
deb [signed-by=/usr/share/keyrings/debian-archive-keyring.gpg] https://security.debian.org/debian-security trixie-security main
SOURCES
/usr/bin/apt-get -o Dir::State::lists="$CF_TOOL_ROOT/apt/lists" -o Dir::Cache="$CF_TOOL_ROOT/apt/cache" -o Dir::Etc::sourcelist="$CF_TOOL_ROOT/apt/sources.list" -o Dir::Etc::sourceparts=- -o APT::Sandbox::User=agent -o APT::Update::Error-Mode=any -o Acquire::Retries=0 -o Acquire::https::Timeout=20 update
cd "$CF_TOOL_ROOT/php/packages"
/usr/bin/apt-get -o Dir::State::lists="$CF_TOOL_ROOT/apt/lists" -o Dir::Etc::sourcelist="$CF_TOOL_ROOT/apt/sources.list" -o Dir::Etc::sourceparts=- -o APT::Sandbox::User=agent -o Acquire::Retries=0 download php8.4-cli php8.4-common libargon2-1
python3 - <<'PY'
from pathlib import Path
import subprocess
for package in Path('/workspace/.tools/php/packages').glob('*.deb'):
    subprocess.run(['dpkg-deb','-x',str(package),'/workspace/.tools/php/runtime'],check=True)
wrapper=Path('/workspace/.tools/php/php')
wrapper.write_text('#!/bin/sh\nexec /lib64/ld-linux-x86-64.so.2 --library-path /workspace/.tools/php/runtime/usr/lib/x86_64-linux-gnu /workspace/.tools/php/runtime/usr/bin/php8.4 -n -d session.save_path=/workspace/.tools/php/sessions "$@"\n')
wrapper.chmod(0o755)
PY
cp "$CF_REPO_ROOT/tools/browserqa/package.json" "$CF_REPO_ROOT/tools/browserqa/package-lock.json" "$CF_TOOL_ROOT/browserqa/"
npm ci --prefix "$CF_TOOL_ROOT/browserqa" --cache "$CF_TOOL_ROOT/npm-cache" --ignore-scripts --no-audit --no-fund
"$CF_TOOL_ROOT/php/php" --version
