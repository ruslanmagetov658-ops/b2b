#!/usr/bin/env python3
"""Build a minimal update and a UI rollback, excluding live data and fixtures."""
import hashlib
import json
import shutil
from pathlib import Path
from zipfile import ZipFile, ZIP_DEFLATED

root = Path(__file__).resolve().parents[1]
site = root / "site"
baseline = json.loads((root / "tools/source-baseline.json").read_text())
template = site / "local/components/comfysan/partner.cabinet/templates"
css = (template / ".default/style.css").read_bytes() + b"\n" + (template / "b2b/portal.css").read_bytes()
for filename in ["style.css", "style.min.css"]:
    (template / "b2b" / filename).write_bytes(css)
changed = {}
for file in sorted(site.rglob("*")):
    if not file.is_file():
        continue
    relative = file.relative_to(site).as_posix()
    if relative.startswith("local/var/") or ".back" in file.name:
        raise RuntimeError("Live data or backup in source tree: " + relative)
    digest = hashlib.sha256(file.read_bytes()).hexdigest()
    if baseline.get(relative) != digest:
        changed[relative] = {"sha256": digest, "original_sha256": baseline.get(relative)}
if not changed:
    raise RuntimeError("No update files")
dist = root / "dist"
dist.mkdir(exist_ok=True)
with ZipFile(dist / "comfysan-b2b-update.zip", "w", ZIP_DEFLATED) as archive:
    for relative in changed:
        archive.write(site / relative, relative)
rollback_root = root / "tools/original-files"
rollback = sorted(file for file in rollback_root.rglob("*") if file.is_file())
if len(rollback) != 3:
    raise RuntimeError("Expected exactly three original UI files")
with ZipFile(dist / "comfysan-b2b-rollback-ui.zip", "w", ZIP_DEFLATED) as archive:
    for file in rollback:
        relative = file.relative_to(rollback_root).as_posix()
        if hashlib.sha256(file.read_bytes()).hexdigest() != baseline[relative]:
            raise RuntimeError("Original file checksum differs: " + relative)
        archive.write(file, relative)
(dist / "manifest.json").write_text(json.dumps({"target": "new.comfysan.ru", "site_id": "s2", "catalog_iblock": 60, "files": changed}, ensure_ascii=False, indent=2) + "\n")
with ZipFile(dist / "comfysan-b2b-update.zip") as archive:
    if archive.testzip() is not None or set(archive.namelist()) != set(changed):
        raise RuntimeError("Archive verification failed")
downloads = root / "downloads"
downloads.mkdir(exist_ok=True)
for filename in ["comfysan-b2b-update.zip", "comfysan-b2b-rollback-ui.zip", "manifest.json"]:
    shutil.copyfile(dist / filename, downloads / filename)
print(f"Built update: {len(changed)} files; {sum(v['original_sha256'] is not None for v in changed.values())} replacements; UI rollback: {len(rollback)} files")
