# Ready-to-run fix for the drupal.org repo (needs whats360-api credentials)

State on 14 Dec 2026:
- drupal.org project: https://www.drupal.org/project/whats360_order_alerts (maintainer: whats360-api)
- Published release 1.0.0 is broken: the tag contains everything under `whats360_order_alerts/`, so the tarball is double-nested and has no `.info.yml` at the root.
- Default branch on git.drupalcode.org is `1.0.x` (single commit ae55cc17).

A clean tree is already extracted from our GitHub tag 1.0.0 at `/tmp/drufix` (in the workspace box):
files at the root (`whats360_order_alerts.info.yml`, `.module`, `composer.json`, `src/`, `config/`, `tests/`, `docs/`), no nested folder.
A test zip was built from it: `/tmp/whats360_order_alerts-1.0.1-candidate.zip` — 112 entries, and `whats360_order_alerts.info.yml` sits at the archive root.

Commands to run once we can authenticate as whats360-api (or as a co-maintainer):

```bash
cd /tmp/drufix
git init -b 1.0.x
git add -A
git -c user.name='Mohamed Fares' -c user.email='info@whats360.live' \
    commit -m 'Fix packaging: move module files to the repository root'
git remote add drupal https://whats360-api@git.drupalcode.org/project/whats360_order_alerts.git
git fetch drupal
git rebase drupal/1.0.x            # keep history, then move files to root
git push drupal HEAD:1.0.x
git tag 1.0.1
git push drupal 1.0.1
```

Then create the release at https://www.drupal.org/node/add/project-release/3208674 (short name whats360_order_alerts, tag 1.0.1) and verify the tarball:

```bash
curl -sL https://ftp.drupal.org/files/projects/whats360_order_alerts-1.0.1.tar.gz -o /tmp/w101.tar.gz
tar tzf /tmp/w101.tar.gz | grep -c '^whats360_order_alerts-1.0.1/whats360_order_alerts.info.yml'   # must print 1
tar tzf /tmp/w101.tar.gz | grep -c '/whats360_order_alerts/whats360_order_alerts'                    # must print 0
```

If the push is done by whats360 instead, add that account as a maintainer first from the whats360-api account:
project page -> Edit -> Maintainers -> add `whats360`.
