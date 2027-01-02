#!/usr/bin/env bash
# Fails if the committed production vendor/ does not match composer.lock.
# Releases ship vendor/ as committed, while CI installs from composer.lock.
set -euo pipefail

cd "$(dirname "$0")/../.."
tmp="$(mktemp -d)"
trap 'rm -rf "$tmp"' EXIT
mkdir "$tmp/expected" "$tmp/committed"

cp composer.json composer.lock "$tmp/expected/"
mkdir "$tmp/expected/classes"
composer install --working-dir="$tmp/expected" --no-dev --prefer-dist --no-progress --no-interaction --quiet
git archive HEAD vendor | tar -x -C "$tmp/committed"

packages() {
    php -r '
        $data = json_decode(file_get_contents($argv[1]), true, 512, JSON_THROW_ON_ERROR);
        foreach ($data["packages"] as $p) {
            echo $p["name"], " ", $p["version"], " ", $p["dist"]["reference"] ?? "", "\n";
        }
    ' "$1" | sort
}

ok=1
echo "Packages (committed vs. composer.lock):"
diff <(packages "$tmp/committed/vendor/composer/installed.json") \
    <(packages "$tmp/expected/vendor/composer/installed.json") && echo "  identical" || ok=0
diff "$tmp/committed/vendor/composer/autoload_psr4.php" \
    "$tmp/expected/vendor/composer/autoload_psr4.php" || ok=0

# Composer's own files depend on the Composer version, so compare only the packages.
for side in committed expected; do
    rm -rf "$tmp/$side/vendor/composer" "$tmp/$side/vendor/bin" "$tmp/$side/vendor/autoload.php"
done
echo "Package files:"
diff -rq "$tmp/committed/vendor" "$tmp/expected/vendor" && echo "  identical" || ok=0

if [ "$ok" -ne 1 ]; then
    echo "::error::vendor/ does not match composer.lock. Run: composer install --no-dev --optimize-autoloader, then commit vendor/."
    exit 1
fi
