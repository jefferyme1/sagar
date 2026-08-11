#!/usr/bin/env python3
"""Static route/controller audit for the AARJAY GDP Portal MVC build.

This does not execute PHP. It checks common handoff mistakes:
- duplicate routeMap keys
- route names referenced in app/routes.php missing from app/routeMap.php
- controller classes referenced in app/routes.php missing matching files
"""
from __future__ import annotations
import re
from pathlib import Path
import sys

ROOT = Path(__file__).resolve().parents[1]
route_map = ROOT / "app" / "routeMap.php"
routes = ROOT / "app" / "routes.php"
controllers_dir = ROOT / "app" / "Controllers"

ok = True
text_map = route_map.read_text()
text_routes = routes.read_text()

keys = re.findall(r"'([^']+)'\s*=>", text_map)
seen = set(); dupes = []
for k in keys:
    if k in seen: dupes.append(k)
    seen.add(k)

if dupes:
    ok = False
    print("FAIL duplicate routeMap keys:", ", ".join(sorted(set(dupes))))
else:
    print(f"OK routeMap has {len(keys)} unique keys")

route_refs = re.findall(r"\$p\('([^']+)'\)", text_routes)
missing = sorted(set(route_refs) - set(keys))
if missing:
    ok = False
    print("FAIL route names referenced by routes.php but missing in routeMap.php:")
    for m in missing: print("  -", m)
else:
    print(f"OK all {len(set(route_refs))} route references exist in routeMap")

controllers = sorted(set(re.findall(r"([A-Za-z0-9_]+Controller)::class", text_routes)))
missing_files = []
for cls in controllers:
    if not (controllers_dir / f"{cls}.php").is_file():
        missing_files.append(cls)
if missing_files:
    ok = False
    print("FAIL controller files missing:")
    for c in missing_files: print("  -", c)
else:
    print(f"OK all {len(controllers)} controller files exist")

# Basic route pattern duplicate warning: different route names with same path.
paths = re.findall(r"'([^']+)'\s*=>\s*'([^']*)'", text_map)
path_to_keys = {}
for k, path in paths:
    path_to_keys.setdefault(path, []).append(k)
collisions = {path: ks for path, ks in path_to_keys.items() if len(ks) > 1 and path != ''}
if collisions:
    print("WARN duplicate pretty paths detected:")
    for path, ks in sorted(collisions.items()): print(f"  - {path}: {', '.join(ks)}")
else:
    print("OK no duplicate non-root pretty paths detected")

sys.exit(0 if ok else 1)
