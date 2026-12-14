#!/usr/bin/env bash
# Repackages whats360_order_alerts on git.drupalcode.org so the module files sit
# at the repository root, then tags 1.0.1. Run once we have maintainer access.
#
#   DRUPAL_USER=whats360 ./drupal-push-1.0.1.sh
#
# The source tree is our GitHub tag 1.0.0 (files already at the root).
set -euo pipefail

SRC_REPO="${SRC_REPO:-https://github.com/whats360-api/whats360-drupal-plugin.git}"
SRC_TAG="${SRC_TAG:-1.0.0}"
DRUPAL_REPO="${DRUPAL_REPO:-https://git.drupalcode.org/project/whats360_order_alerts.git}"
BRANCH="${BRANCH:-1.0.x}"
NEW_TAG="${NEW_TAG:-1.0.1}"
WORK="${WORK:-/tmp/drupal-push-$$}"

echo "== 1. clean source tree from $SRC_REPO tag $SRC_TAG"
mkdir -p "$WORK/src"
git clone --quiet "$SRC_REPO" "$WORK/clone"
git -C "$WORK/clone" archive "$SRC_TAG" | tar -x -C "$WORK/src"
test -f "$WORK/src/whats360_order_alerts.info.yml" || { echo "FAIL: no info.yml at root of source"; exit 1; }
test ! -d "$WORK/src/whats360_order_alerts" || { echo "FAIL: nested module folder in source"; exit 1; }

echo "== 2. clone the drupal.org repository"
git clone --quiet "$DRUPAL_REPO" "$WORK/drupal"
cd "$WORK/drupal"
git checkout "$BRANCH"

echo "== 3. replace the tree: files at the root, nothing nested"
git rm -r --quiet --cached . >/dev/null
find . -mindepth 1 -maxdepth 1 ! -name .git -exec rm -rf {} +
cp -a "$WORK/src/." .
git add -A
git -c user.name='Mohamed Fares' -c user.email='info@whats360.live' \
    commit -m "Fix packaging: module files at the repository root, no nested directory"

echo "== 4. push the branch and the tag"
git push origin "$BRANCH"
git tag -a "$NEW_TAG" -m "1.0.1: repackaged release, module files at the repository root"
git push origin "$NEW_TAG"

echo "== 5. create the release at https://www.drupal.org/node/add/project-release/3208674 (tag $NEW_TAG), then verify:"
cat <<'VERIFY'
sleep 60
curl -sL "https://ftp.drupal.org/files/projects/whats360_order_alerts-1.0.1.tar.gz" -o /tmp/w101.tar.gz
tar tzf /tmp/w101.tar.gz | grep -c '^whats360_order_alerts-1.0.1/whats360_order_alerts.info.yml'   # must print 1
tar tzf /tmp/w101.tar.gz | grep -c '/whats360_order_alerts/whats360_order_alerts'                    # must print 0
VERIFY
