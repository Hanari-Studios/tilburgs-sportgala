#!/usr/bin/env bash
# Puts the theme on the web server over SSH.
#
# The new version is uploaded next to the live theme and checked first. Then the
# two folders change places, so visitors never get a half-uploaded theme. The
# old version stays on the server as .<theme>-previous and is put back when the
# website does not answer properly. WordPress ignores folders that start with a dot.
set -euo pipefail

fail() { echo "::error::$*"; exit 1; }
quote() { printf "'%s'" "${1//\'/\'\\\'\'}"; }

for name in THEME_DIR SITE_URL SITE_PAGES DEPLOY_HOST DEPLOY_USER DEPLOY_PATH DEPLOY_SSH_KEY DEPLOY_HOST_KEY; do
    [ -n "${!name:-}" ] || fail "$name is empty. See .github/deploy/README.md"
done
[ "$MODE" = test ] || [ "$MODE" = live ] || fail "MODE must be test or live"

DEPLOY_PATH="${DEPLOY_PATH%/}"
case "$DEPLOY_PATH" in
    *..*) fail "DEPLOY_PATH may not contain .." ;;
    /*/wp-content/themes/"$(basename "$THEME_DIR")") ;;
    *) fail "DEPLOY_PATH must be the full path and end with /wp-content/themes/$(basename "$THEME_DIR")" ;;
esac
themes="$(dirname "$DEPLOY_PATH")"
live="$(quote "$DEPLOY_PATH")"
new="$(quote "$themes/.$(basename "$DEPLOY_PATH")-new")"
previous="$(quote "$themes/.$(basename "$DEPLOY_PATH")-previous")"

work="$(mktemp -d)"
trap 'rm -rf "$work"' EXIT
(umask 077; printf '%s\n' "$DEPLOY_SSH_KEY" | tr -d '\r' > "$work/key")
printf '%s\n' "$DEPLOY_HOST_KEY" | tr -d '\r' > "$work/known_hosts"

# Hostnet's help page asks for ssh-rsa, which newer SSH versions switch off.
remote() {
    ssh -i "$work/key" -o IdentitiesOnly=yes -o BatchMode=yes -o ConnectTimeout=20 \
        -o StrictHostKeyChecking=yes -o UserKnownHostsFile="$work/known_hosts" \
        -o HostKeyAlgorithms=+ssh-rsa -o PubkeyAcceptedAlgorithms=+ssh-rsa \
        "$DEPLOY_USER@$DEPLOY_HOST" "$1"
}
theme_name() { sed -n 's/^.*Theme Name:[[:space:]]*//p' | tr -d '\r' | head -n 1; }
checksums() { echo "cd $1 && find . -type f -exec md5sum {} +"; }

site_works() {
    local page code ok=0
    for page in $SITE_PAGES; do
        code="$(curl -sS -L -o /dev/null -w '%{http_code}' --max-time 30 --retry 3 --retry-all-errors \
            "$SITE_URL$page?deploy=$(date +%s)")" || true
        echo "  $page: $code"
        [ "$code" = 200 ] || ok=1
    done
    return $ok
}

echo "Connecting to the server"
remote true || fail "Could not log in. Check the host, user, key and host key."

expected="$(theme_name < "$THEME_DIR/style.css")"
found="$(remote "cat $live/style.css" | theme_name)" || true
[ -n "$expected" ] && [ "$found" = "$expected" ] \
    || fail "The theme '$expected' was not found at DEPLOY_PATH. Nothing was changed."

(cd "$THEME_DIR" && git ls-files -z | grep -zv '\(^\|/\)\.gitignore$' > "$work/files" \
    && sed -z 's|^|./|' "$work/files" | xargs -0 md5sum) | LC_ALL=C sort -k2 > "$work/local"
remote "$(checksums "$live")" | LC_ALL=C sort -k2 > "$work/live"

echo "Differences with the website (- is removed or replaced, + is new or changed):"
if diff "$work/live" "$work/local" > "$work/diff"; then
    echo "  none"
    [ "$MODE" = live ] && exit 0
else
    sed -n 's/^< [0-9a-f]* [ *]/  - /p; s/^> [0-9a-f]* [ *]/  + /p' "$work/diff"
fi

echo "Website before the change:"
site_works || fail "The website does not answer properly, so nothing was changed."

if [ "$MODE" = test ]; then
    echo "Test finished. Nothing was changed on the website."
    exit 0
fi

echo "Uploading"
tar -C "$THEME_DIR" --null -T "$work/files" -czf - \
    | remote "rm -rf $new && mkdir $new && tar -xzf - -C $new"
remote "$(checksums "$new")" | LC_ALL=C sort -k2 > "$work/uploaded"
cmp -s "$work/uploaded" "$work/local" || fail "The upload is not complete. The website was not changed."

echo "Switching to the new version"
remote "rm -rf $previous && mv $live $previous && { mv $new $live || { mv $previous $live; exit 1; }; }" \
    || fail "Switching failed. Check the website."

echo "Website after the change:"
if ! site_works; then
    remote "rm -rf $new && mv $live $new && mv $previous $live" \
        || fail "The website does not answer properly and the old version could not be put back."
    fail "The website did not answer properly, so the old version was put back."
fi
echo "The new version is live."
