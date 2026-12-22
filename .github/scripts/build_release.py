#!/usr/bin/env python3
"""Build and verify SMC Website release packages from a git tag.

For a version tag X.Y.Z this script:
  * exports the tagged source tree and removes repo-only files
  * builds stmarys-site-X.Y.Z.zip with files at the archive root
  * builds the matching upgrade package (except for 1.2.0)
  * compares the built packages against the historical reference manifest
    stored in .github/release-reference/X.Y.Z.json, when one exists
"""

from __future__ import annotations

import argparse
import hashlib
import json
import re
import shutil
import subprocess
import sys
import tempfile
import zipfile
from pathlib import Path, PurePosixPath

REPO_ONLY_ROOT_FILES = {".gitignore", "LICENSE", "README.md"}
REPO_ONLY_ROOT_DIRS = {".github"}
FORBIDDEN_ROOT_FILES = {".gitignore", "LICENSE", "README.md", "config.php"}
FORBIDDEN_PREFIXES = (".git/", ".github/")
UPGRADE_BASELINE_TAG = "1.2.0"
FIXED_ZIP_TIME = (1980, 1, 1, 0, 0, 0)
VERSION_RE = re.compile(r"^\d+\.\d+\.\d+$")


def version_key(version: str) -> tuple[int, ...]:
    return tuple(int(part) for part in version.split("."))


def upgrade_filename(version: str) -> str | None:
    if version == "1.2.0":
        return None
    if version == "1.1.0":
        return "stmarys-upgrade-1.1.0.zip"
    if version == "1.2.1":
        return "stmarys-upgrade-1.2.0-to-1.2.1.zip"
    return f"stmarys-upgrade-to-{version}.zip"


def export_tag(tag: str, dest: Path) -> None:
    """Export a tag's committed file blobs into dest.

    Reads the committed blobs directly instead of using git archive or a
    checkout, so local settings (core.autocrlf, .gitattributes export-ignore)
    can never change the bytes that go into a release package.
    """
    dest.mkdir(parents=True, exist_ok=True)
    listing = subprocess.run(
        ["git", "ls-tree", "-r", "-z", tag],
        stdout=subprocess.PIPE,
        stderr=subprocess.PIPE,
    )
    if listing.returncode != 0:
        sys.exit(f"git ls-tree failed for {tag}: {listing.stderr.decode(errors='replace')}")

    entries: list[tuple[str, str]] = []
    for record in listing.stdout.split(b"\0"):
        if not record:
            continue
        meta_bytes, tab, path_bytes = record.partition(b"\t")
        if not tab:
            sys.exit(f"Unexpected git ls-tree record for {tag}")
        parts = meta_bytes.decode("ascii").split(" ")
        if len(parts) != 3:
            sys.exit(f"Unexpected git ls-tree metadata for {tag}")
        mode, obj_type, obj_sha = parts
        if obj_type != "blob" or mode not in ("100644", "100755"):
            sys.exit(f"Unsupported tree entry {obj_type}/{mode} in {tag}")
        try:
            rel = path_bytes.decode("utf-8")
        except UnicodeDecodeError:
            sys.exit(f"Non UTF-8 path in {tag}")
        posix = PurePosixPath(rel)
        if rel.startswith("/") or "\\" in rel or not posix.parts or ".." in posix.parts:
            sys.exit(f"Unsafe path {rel!r} in {tag}")
        entries.append((obj_sha, rel))
    if not entries:
        sys.exit(f"Tag {tag} has no files")

    batch = subprocess.run(
        ["git", "cat-file", "--batch"],
        input="".join(f"{sha}\n" for sha, _ in entries).encode("ascii"),
        stdout=subprocess.PIPE,
        stderr=subprocess.PIPE,
    )
    if batch.returncode != 0:
        sys.exit(f"git cat-file failed for {tag}: {batch.stderr.decode(errors='replace')}")
    data = batch.stdout
    offset = 0
    for expected_sha, rel in entries:
        newline = data.find(b"\n", offset)
        if newline < 0:
            sys.exit(f"Truncated git cat-file output for {tag}")
        header = data[offset:newline].decode("ascii", errors="replace")
        offset = newline + 1
        header_parts = header.split(" ")
        if len(header_parts) != 3 or header_parts[1] != "blob":
            sys.exit(f"Unexpected git cat-file header for {rel} in {tag}: {header!r}")
        if header_parts[0] != expected_sha:
            sys.exit(f"Blob SHA mismatch in git cat-file output for {rel} in {tag}")
        size = int(header_parts[2])
        content = data[offset:offset + size]
        if len(content) != size:
            sys.exit(f"Truncated blob {rel} in {tag}")
        offset += size
        if data[offset:offset + 1] != b"\n":
            sys.exit(f"Malformed git cat-file record for {rel} in {tag}")
        offset += 1
        target = dest.joinpath(*PurePosixPath(rel).parts)
        target.parent.mkdir(parents=True, exist_ok=True)
        target.write_bytes(content)
    if offset != len(data):
        sys.exit(f"Unexpected trailing git cat-file output for {tag}")


def clean_tree(tag: str, dest: Path) -> Path:
    export_tag(tag, dest)
    for name in REPO_ONLY_ROOT_FILES:
        path = dest / name
        if path.is_file():
            path.unlink()
    for name in REPO_ONLY_ROOT_DIRS:
        path = dest / name
        if path.is_dir():
            shutil.rmtree(path)
    return dest


def sha256_file(path: Path) -> str:
    digest = hashlib.sha256()
    with path.open("rb") as handle:
        for chunk in iter(lambda: handle.read(1024 * 1024), b""):
            digest.update(chunk)
    return digest.hexdigest()


def tree_manifest(root: Path) -> dict[str, str]:
    files: dict[str, str] = {}
    for path in sorted(root.rglob("*")):
        if path.is_file():
            files[path.relative_to(root).as_posix()] = sha256_file(path)
    return files


def zip_manifest(zip_path: Path) -> dict[str, str]:
    files: dict[str, str] = {}
    with zipfile.ZipFile(zip_path) as archive:
        bad = archive.testzip()
        if bad is not None:
            sys.exit(f"Corrupt entry {bad!r} in {zip_path.name}")
        for info in archive.infolist():
            if info.is_dir():
                continue
            if "\\" in info.filename:
                sys.exit(f"Backslash in zip entry {info.filename!r} of {zip_path.name}")
            digest = hashlib.sha256()
            with archive.open(info) as handle:
                for chunk in iter(lambda: handle.read(1024 * 1024), b""):
                    digest.update(chunk)
            files[info.filename] = digest.hexdigest()
    return files


def write_zip(zip_path: Path, root: Path, relative_files) -> None:
    """Write a deterministic zip whose entries start at the archive root."""
    files = sorted(set(relative_files))
    directories: set[str] = set()
    for rel in files:
        parent = PurePosixPath(rel).parent
        while str(parent) not in ("", "."):
            directories.add(parent.as_posix())
            parent = parent.parent

    zip_path.parent.mkdir(parents=True, exist_ok=True)
    with zipfile.ZipFile(
        zip_path, "w", compression=zipfile.ZIP_DEFLATED, compresslevel=9
    ) as archive:
        for rel_dir in sorted(directories):
            info = zipfile.ZipInfo(rel_dir + "/", date_time=FIXED_ZIP_TIME)
            info.create_system = 3
            info.external_attr = (0o040755 << 16) | 0x10
            info.compress_type = zipfile.ZIP_STORED
            archive.writestr(info, b"")
        for rel in files:
            source = root / rel
            if not source.is_file():
                sys.exit(f"Missing file in clean tree: {rel}")
            info = zipfile.ZipInfo(rel, date_time=FIXED_ZIP_TIME)
            info.create_system = 3
            info.external_attr = 0o100644 << 16
            info.compress_type = zipfile.ZIP_DEFLATED
            archive.writestr(info, source.read_bytes())


def app_version(root: Path) -> str:
    path = root / "app" / "bootstrap.php"
    if not path.is_file():
        sys.exit("app/bootstrap.php is missing from the tagged source")
    text = path.read_text(encoding="utf-8")
    match = re.search(r"const\s+APP_VERSION\s*=\s*'([^']+)'", text)
    if not match:
        sys.exit("APP_VERSION constant not found in app/bootstrap.php")
    return match.group(1)


def assert_clean_manifest(manifest: dict[str, str]) -> None:
    for rel in manifest:
        parts = PurePosixPath(rel).parts
        if not parts:
            sys.exit("Empty path in clean tree")
        if parts[0] in REPO_ONLY_ROOT_DIRS:
            sys.exit(f"Repo-only path leaked into clean tree: {rel}")
        if len(parts) == 1 and parts[0] in FORBIDDEN_ROOT_FILES:
            sys.exit(f"Forbidden root file in clean tree: {rel}")
        if any(rel.startswith(prefix) for prefix in FORBIDDEN_PREFIXES):
            sys.exit(f"Forbidden path in clean tree: {rel}")


def php_lint(root: Path) -> None:
    php = shutil.which("php")
    if not php:
        sys.exit("--lint requested but php is not available on PATH")
    php_files = sorted(root.rglob("*.php"))
    failures = []
    for path in php_files:
        result = subprocess.run(
            [php, "-l", str(path)],
            stdout=subprocess.PIPE,
            stderr=subprocess.STDOUT,
            text=True,
        )
        if result.returncode != 0:
            failures.append(f"{path.relative_to(root).as_posix()}:\n{result.stdout.strip()}")
    if failures:
        sys.exit("PHP lint failed:\n" + "\n".join(failures))
    print(f"PHP lint passed ({len(php_files)} files)")


def compare_manifest(label: str, actual: dict[str, str], expected: dict[str, str]) -> bool:
    missing = sorted(set(expected) - set(actual))
    extra = sorted(set(actual) - set(expected))
    changed = sorted(k for k in expected.keys() & actual.keys() if expected[k] != actual[k])
    if not missing and not extra and not changed:
        return True
    print(f"Reference mismatch in {label}:", file=sys.stderr)
    if missing:
        print(f"  missing ({len(missing)}): {', '.join(missing[:20])}", file=sys.stderr)
    if extra:
        print(f"  extra ({len(extra)}): {', '.join(extra[:20])}", file=sys.stderr)
    if changed:
        print(f"  changed ({len(changed)}): {', '.join(changed[:20])}", file=sys.stderr)
    return False


def verify_reference(
    version: str,
    site_name: str,
    site_manifest: dict[str, str],
    upgrade_name: str | None,
    upgrade_manifest: dict[str, str] | None,
) -> None:
    ref_path = Path(".github") / "release-reference" / f"{version}.json"
    if not ref_path.is_file():
        print("No historical reference manifest for this version; structural checks only")
        return
    ref = json.loads(ref_path.read_text(encoding="utf-8"))
    ok = True
    if ref.get("site", {}).get("filename") != site_name:
        print(f"Reference site filename mismatch: {ref.get('site', {}).get('filename')} != {site_name}", file=sys.stderr)
        ok = False
    ok = compare_manifest("site package", site_manifest, ref["site"]["files"]) and ok

    if upgrade_name is None:
        if ref.get("upgrade") is not None:
            print("Reference expects an upgrade package but none was built", file=sys.stderr)
            ok = False
    else:
        ref_upgrade = ref.get("upgrade")
        if not ref_upgrade:
            print("Reference has no upgrade package but one was built", file=sys.stderr)
            ok = False
        else:
            if ref_upgrade.get("filename") != upgrade_name:
                print(
                    f"Reference upgrade filename mismatch: {ref_upgrade.get('filename')} != {upgrade_name}",
                    file=sys.stderr,
                )
                ok = False
            ok = compare_manifest("upgrade package", upgrade_manifest or {}, ref_upgrade["files"]) and ok

    if not ok:
        sys.exit("Release verification failed against the historical reference manifest")
    print("Verified against historical reference manifest")


def main() -> None:
    parser = argparse.ArgumentParser()
    parser.add_argument("--tag", required=True, help="Version tag, e.g. 1.1.0")
    parser.add_argument("--out", required=True, type=Path, help="Output directory for built zips")
    parser.add_argument("--lint", action="store_true", help="Run php -l on all PHP files")
    args = parser.parse_args()

    version = args.tag.strip()
    if not VERSION_RE.fullmatch(version):
        sys.exit(f"Not a version tag: {version!r}")
    if version_key(version) < (1, 1, 0):
        sys.exit(f"Version {version} predates the release automation")

    out = args.out.resolve()
    repo_root = Path.cwd().resolve()
    if out == repo_root or out == repo_root / ".github" or out in repo_root.parents:
        sys.exit("Refusing to use the repository root or one of its parents as the output directory")
    if out.exists():
        shutil.rmtree(out)
    out.mkdir(parents=True)

    with tempfile.TemporaryDirectory(prefix="smc-release-") as tmp:
        tmp_path = Path(tmp)
        target = clean_tree(version, tmp_path / "target")
        actual_version = app_version(target)
        if actual_version != version:
            sys.exit(
                f"Tag {version} source reports APP_VERSION {actual_version!r}; refusing to build"
            )
        target_manifest = tree_manifest(target)
        assert_clean_manifest(target_manifest)

        if args.lint:
            php_lint(target)

        site_name = f"stmarys-site-{version}.zip"
        write_zip(out / site_name, target, target_manifest.keys())
        site_manifest = zip_manifest(out / site_name)
        if site_manifest != target_manifest:
            sys.exit("Built site zip does not match the clean source tree")
        print(f"Built {site_name}: {len(site_manifest)} files")

        upgrade_name = upgrade_filename(version)
        upgrade_manifest = None
        if upgrade_name:
            if version == "1.1.0":
                excluded_exact = {
                    ".htaccess",
                    "cron-backup.php",
                    "storage/.htaccess",
                    "uploads/.htaccess",
                }
                selected = [
                    rel
                    for rel in sorted(target_manifest)
                    if rel not in excluded_exact
                    and not rel.startswith("install/")
                    and PurePosixPath(rel).name != ".gitkeep"
                ]
            else:
                check = subprocess.run(
                    ["git", "rev-parse", "--verify", "--quiet", f"refs/tags/{UPGRADE_BASELINE_TAG}"],
                    stdout=subprocess.DEVNULL,
                    stderr=subprocess.DEVNULL,
                )
                if check.returncode != 0:
                    sys.exit(
                        f"Required baseline tag {UPGRADE_BASELINE_TAG} is missing; "
                        f"cannot build the upgrade package for {version}"
                    )
                baseline = clean_tree(UPGRADE_BASELINE_TAG, tmp_path / f"baseline-{UPGRADE_BASELINE_TAG}")
                base_manifest = tree_manifest(baseline)
                selected = [
                    rel
                    for rel in sorted(target_manifest)
                    if not rel.startswith("install/")
                    and (
                        rel not in base_manifest
                        or base_manifest[rel] != target_manifest[rel]
                    )
                ]

            write_zip(out / upgrade_name, target, selected)
            upgrade_manifest = zip_manifest(out / upgrade_name)
            expected_upgrade = {rel: target_manifest[rel] for rel in selected}
            if upgrade_manifest != expected_upgrade:
                sys.exit("Built upgrade zip does not match the selected source files")
            if any(rel.startswith("install/") for rel in upgrade_manifest):
                sys.exit("Upgrade zip must never contain install/")
            print(f"Built {upgrade_name}: {len(upgrade_manifest)} files")

        verify_reference(version, site_name, site_manifest, upgrade_name, upgrade_manifest)
        print("Release build finished:", ", ".join(sorted(p.name for p in out.glob("*.zip"))))


if __name__ == "__main__":
    main()
