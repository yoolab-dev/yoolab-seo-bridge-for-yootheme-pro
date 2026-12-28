#!/usr/bin/env python3
"""Fails when any package in composer.lock was published less than N days ago (default 7).

Composer has no built-in release-age gate, so this runs as a pre-commit hook whenever
composer.lock changes. New releases are where hijacked or broken versions show up first.

A security fix must not wait: name it in bin/deps_age_allow.txt, one exact version and the reason per line:
    vendor/package 1.2.3 CVE-2026-0000 fixed in this version
Any other version of that package still waits. Lines no longer needed are reported as stale.

Usage: check_deps_age.py [<composer.lock>] [--min-days N] [--allow FILE]
"""

from __future__ import annotations

import argparse
import json
import sys
from datetime import UTC, datetime, timedelta
from pathlib import Path


def read_allowed(path: Path) -> set[str]:
    """Exceptions as `vendor/package@version`; a line without a reason is an error."""
    allowed = set()
    lines = path.read_text(encoding="utf-8").splitlines() if path.is_file() else []
    for number, line in enumerate(lines, 1):
        if not line.strip() or line.lstrip().startswith("#"):
            continue
        parts = line.split(maxsplit=2)
        if len(parts) < 3 or "/" not in parts[0]:
            raise SystemExit(
                f"event=seo_bridge.deps_age result=error file={path} line={number} "
                "expected='vendor/package version reason'"
            )
        allowed.add(f"{parts[0]}@{parts[1]}")
    return allowed


def main() -> int:
    parser = argparse.ArgumentParser()
    parser.add_argument("lock", nargs="?", default="composer.lock")
    parser.add_argument("--min-days", type=int, default=7)
    parser.add_argument(
        "--allow",
        type=Path,
        default=Path(__file__).with_name("deps_age_allow.txt"),
    )
    args = parser.parse_args()
    allowed = read_allowed(args.allow)
    used = set()

    lock = json.loads(Path(args.lock).read_text(encoding="utf-8"))
    cutoff = datetime.now(UTC) - timedelta(days=args.min_days)
    too_new = []
    packages = lock.get("packages", []) + lock.get("packages-dev", [])

    for package in packages:
        published = datetime.fromisoformat(package["time"])
        if published.tzinfo is None:
            published = published.replace(tzinfo=UTC)
        if published > cutoff:
            name = f"{package['name']}@{package['version']}"
            if name in allowed:
                used.add(name)
            else:
                too_new.append(f"{name}({published.date()})")

    result = "pass" if not too_new else "fail"
    print(
        f"event=seo_bridge.deps_age result={result} packages={len(packages)} "
        f"min_days={args.min_days} allowed={','.join(sorted(used)) or 'none'} "
        f"stale={','.join(sorted(allowed - used)) or 'none'} " + " ".join(too_new)
    )
    return 0 if not too_new else 1


if __name__ == "__main__":
    sys.exit(main())
