#!/usr/bin/env bash
set -euo pipefail
repo_root="$(cd "$(dirname "$0")/.." && pwd)"
tmp="$(mktemp -d)"
trap 'rm -rf "$tmp"' EXIT
bash "$repo_root/scripts/prepare-release.sh" "$tmp"
app="$tmp/taskdate"
for file in appinfo/info.xml appinfo/routes.php lib/AppInfo/Application.php lib/Controller/EventCalendarController.php lib/Sabre/TaskDateSabrePlugin.php lib/Sabre/TaskEventMirror.php lib/Settings/Personal.php lib/DateParser.php lib/TaskWritePolicy.php lib/TaskUpdatePlanner.php img/app.svg js/personal.js templates/personal.php LICENSE CHANGELOG.md; do
  test -f "$app/$file" || { echo "Missing runtime file: $file" >&2; exit 1; }
done
# Only the reviewed runtime PHP files may be included in a signed package.
actual_php="$(find "$app/lib" -type f -name '*.php' | sed "s#^$app/lib/##" | LC_ALL=C sort)"
expected_php="$(printf '%s\n' AppInfo/Application.php Controller/EventCalendarController.php DateParser.php Sabre/TaskDateSabrePlugin.php Sabre/TaskEventMirror.php Settings/Personal.php TaskUpdatePlanner.php TaskWritePolicy.php | LC_ALL=C sort)"
if test "$actual_php" != "$expected_php"; then
  echo "Unexpected or missing PHP runtime files in staged package" >&2
  printf 'Actual:\n%s\nExpected:\n%s\n' "$actual_php" "$expected_php" >&2
  exit 1
fi
if ! grep -Fxq '## 0.2.3' "$app/CHANGELOG.md"; then
  echo "App Store changelog entry for version 0.2.3 is missing" >&2
  exit 1
fi
if find "$app" -type f \( -name '*.key' -o -name '*.csr' -o -name '*.pem' -o -name 'signature.json' \) | grep -q .; then
  echo "Unsigned staging must not contain keys, CSRs or signatures" >&2
  exit 1
fi
for item in .git .github tests docs scripts README.md; do
  if test -e "$app/$item"; then
    echo "Unexpected non-runtime artifact: $item" >&2
    exit 1
  fi
done
php -r '
$xml = simplexml_load_file($argv[1]);
if ($xml === false) { fwrite(STDERR, "Invalid appinfo XML\n"); exit(1); }
if ((string)$xml->id !== "taskdate") { fwrite(STDERR, "Wrong app ID\n"); exit(1); }
if (!preg_match("/^\d+\.\d+\.\d+$/", (string)$xml->version)) {
  fwrite(STDERR, "Invalid app version\n"); exit(1);
}
if (count($xml->types->dav) !== 1
    || (string)$xml->sabre->plugins->plugin !== "OCA\\TaskDate\\Sabre\\TaskDateSabrePlugin") {
  fwrite(STDERR, "Missing declarative DAV plugin registration\n"); exit(1);
}
if ((string)$xml->dependencies->nextcloud["min-version"] !== "35"
    || (string)$xml->dependencies->nextcloud["max-version"] !== "35") {
  fwrite(STDERR, "TaskDate release currently supports Nextcloud 35 only\\n"); exit(1);
}
if ((string)$xml->licence !== "GPL-3.0-only") {
  fwrite(STDERR, "Expected GPL-3.0-only metadata\\n"); exit(1);
}
if (trim((string)$xml->author) === "" || trim((string)$xml->name) === "") {
  fwrite(STDERR, "Missing author/name\n"); exit(1);
}
echo "App metadata: valid structure and expected ID\n";
' "$app/appinfo/info.xml"
echo "Release staging smoke test: success (unsigned only)"
