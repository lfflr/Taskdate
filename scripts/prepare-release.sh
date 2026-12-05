#!/usr/bin/env bash
set -euo pipefail
# Creates a clean, unsigned staging directory for Nextcloud's signing step.
# Do not submit the unsigned archive to the App Store.
repo_root="$(cd "$(dirname "$0")/.." && pwd)"
out="${1:-$repo_root/dist}"
mkdir -p "$out"
stage="$(mktemp -d)"
trap 'rm -rf "$stage"' EXIT
mkdir -p "$stage/taskdate"/{appinfo,lib/{AppInfo,Controller,Sabre,Settings},img,js,templates}
cp "$repo_root/appinfo/"{info.xml,routes.php} "$stage/taskdate/appinfo/"
cp "$repo_root/js/personal.js" "$stage/taskdate/js/"
cp "$repo_root/templates/personal.php" "$stage/taskdate/templates/"
# Explicit runtime allowlist: never copy unknown files from lib/ into a signed package.
for file in AppInfo/Application.php Controller/EventCalendarController.php Sabre/TaskDateSabrePlugin.php Sabre/TaskEventMirror.php Settings/Personal.php DateParser.php TaskWritePolicy.php TaskUpdatePlanner.php; do
  test -f "$repo_root/lib/$file" || { echo "Missing required runtime file: $file" >&2; exit 1; }
  cp "$repo_root/lib/$file" "$stage/taskdate/lib/$file"
done
cp "$repo_root/img/app.svg" "$stage/taskdate/img/app.svg"
cp "$repo_root/LICENSE" "$stage/taskdate/LICENSE"
cp "$repo_root/CHANGELOG.md" "$stage/taskdate/CHANGELOG.md"
test -f "$stage/taskdate/appinfo/info.xml"
test -f "$stage/taskdate/lib/AppInfo/Application.php"
test -f "$stage/taskdate/lib/Sabre/TaskDateSabrePlugin.php"
# Make the staging directory available for manual integrity:sign-app signing.
rm -rf "$out/taskdate"
cp -R "$stage/taskdate" "$out/taskdate"
printf 'Unsigned staging directory: %s/taskdate\n' "$out"
printf 'Sign that directory with occ integrity:sign-app before creating a release archive.\n'
