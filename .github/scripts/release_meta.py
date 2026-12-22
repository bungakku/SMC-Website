#!/usr/bin/env python3
"""Resolve release title, notes path and Latest-release flag for a version tag."""

from __future__ import annotations

import argparse
import json
import os
import re
import subprocess
import sys
from pathlib import Path

VERSION_RE = re.compile(r"^\d+\.\d+\.\d+$")


def version_key(version: str) -> tuple[int, ...]:
    return tuple(int(part) for part in version.split("."))


def main() -> None:
    parser = argparse.ArgumentParser()
    parser.add_argument("--version", required=True)
    args = parser.parse_args()
    version = args.version.strip()
    if not VERSION_RE.fullmatch(version):
        sys.exit(f"Not a version tag: {version!r}")

    root = Path.cwd().resolve()
    titles_path = root / ".github" / "release-titles.json"
    notes_path = root / ".github" / "release-notes" / f"{version}.md"
    if not titles_path.is_file():
        sys.exit(f"Missing release title metadata: {titles_path}")
    if not notes_path.is_file():
        sys.exit(f"Missing release notes: {notes_path}")

    titles = json.loads(titles_path.read_text(encoding="utf-8"))
    if version not in titles:
        sys.exit(f"No release title entry for version {version}")
    title = str(titles[version]).strip()
    if not title or "\n" in title or "\r" in title:
        sys.exit(f"Invalid release title for version {version}")

    tags = subprocess.run(
        ["git", "tag", "--list"],
        stdout=subprocess.PIPE,
        stderr=subprocess.PIPE,
        text=True,
        check=True,
    ).stdout.splitlines()
    version_tags = sorted(
        (tag.strip() for tag in tags if VERSION_RE.fullmatch(tag.strip())),
        key=version_key,
    )
    if version not in version_tags:
        sys.exit(f"Tag {version} was not found in this checkout")
    is_latest = "true" if version == version_tags[-1] else "false"

    output = [
        f"title={title}",
        f"notes_path={notes_path.as_posix()}",
        f"is_latest={is_latest}",
    ]
    github_output = os.environ.get("GITHUB_OUTPUT")
    if github_output:
        with open(github_output, "a", encoding="utf-8") as handle:
            handle.write("\n".join(output) + "\n")
    print(f"title: {title}")
    print(f"notes: {notes_path}")
    print(f"latest: {is_latest} (highest tag: {version_tags[-1]})")


if __name__ == "__main__":
    main()
