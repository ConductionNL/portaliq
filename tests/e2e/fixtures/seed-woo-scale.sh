#!/usr/bin/env bash
# Seed a publication register at a realistic size for the WOO search spec
# (tests/e2e/woo-search-at-scale.spec.ts, retire-the-vendored-woo-bundle
# task 1).
#
# WHY A SIZE. "The search works" said against eighteen rows says nothing about
# paging, and a facet count that is right for a handful of fixtures can still
# be wrong once the register pages its answer. So this makes PUBLISHED
# publications in a known spread over three topics, plus UNPUBLISHED ones
# that must never be counted, all carrying one marker word no other row has.
# The spec searches for that word and checks the total, the page count, the
# last page and every facet bucket against the numbers printed here.
#
# HOW A ROW IS PUBLISHED. OpenRegister starts every publication in draft, so
# each published row is walked submit -> approve -> publish through the
# lifecycle's own transition route, the way an editor publishes. The facet is
# `topic`, not `wooCategory`: opencatalogi refuses a Woo category on a
# publication whose publisher has no activated TOOI identifier, and that
# vocabulary is not what this spec measures.
#
# Idempotent: rows that already carry the marker are counted per kind, and
# only the missing ones are made, so a second run costs two searches. The
# marker word must be one no other row of the register carries.
#
# Prints export lines for the spec:
#   export PORTALIQ_WOO_SCALE_TERM=<marker word>
#   export PORTALIQ_WOO_SCALE_TOTAL=<published rows>
#   export PORTALIQ_WOO_SCALE_BUCKETS=<topic>=<count>,...
#   export PORTALIQ_WOO_SCALE_HIDDEN_ID=<id of one unpublished row>
#
# Usage: eval "$(NC_URL=http://localhost:8080 ./seed-woo-scale.sh)"
#
# @spec openspec/changes/retire-the-vendored-woo-bundle/specs/portaliq-cms/spec.md#requirement-the-publication-blocks-must-serve-a-real-publication-register
#
# SPDX-FileCopyrightText: 2026 Conduction B.V.
# SPDX-License-Identifier: EUPL-1.2
set -euo pipefail

export NC_URL="${NC_URL:-http://localhost:8080}"
export NC_AUTH="${NC_AUTH:-admin:admin}"
export PORTALIQ_WOO_SCALE_SIZE="${PORTALIQ_WOO_SCALE_SIZE:-1000}"
export PORTALIQ_WOO_SCALE_HIDDEN="${PORTALIQ_WOO_SCALE_HIDDEN:-25}"
export PORTALIQ_WOO_SCALE_TERM="${PORTALIQ_WOO_SCALE_TERM:-schaalproefwoo}"
export PORTALIQ_WOO_SCALE_PARALLEL="${PORTALIQ_WOO_SCALE_PARALLEL:-8}"

python3 -I - <<'PY'
import base64, json, os, sys, urllib.parse, urllib.request
from concurrent.futures import ThreadPoolExecutor
from datetime import datetime, timedelta, timezone

base = os.environ["NC_URL"].rstrip("/") + "/index.php/apps/openregister/api/objects"
rows = base + "/publication/publication"
auth = "Basic " + base64.b64encode(os.environ["NC_AUTH"].encode()).decode()
size = int(os.environ["PORTALIQ_WOO_SCALE_SIZE"])
hidden = int(os.environ["PORTALIQ_WOO_SCALE_HIDDEN"])
term = os.environ["PORTALIQ_WOO_SCALE_TERM"]
workers = int(os.environ["PORTALIQ_WOO_SCALE_PARALLEL"])
published_on = (datetime.now(timezone.utc) - timedelta(days=30)).strftime("%Y-%m-%dT%H:%M:%SZ")


def call(method, url, body=None):
    data = None if body is None else json.dumps(body).encode()
    req = urllib.request.Request(url, data=data, method=method, headers={
        "Authorization": auth, "OCS-APIRequest": "true",
        "Content-Type": "application/json", "Accept": "application/json",
    })
    with urllib.request.urlopen(req, timeout=120) as answer:
        return json.loads(answer.read() or b"{}")


def topic_of(index):
    """Half, three tenths and one fifth: a facet that swaps two counts fails."""
    slot = index % 10
    return "afval" if slot < 5 else ("verkeer" if slot < 8 else "wonen")


STATUS = {"publicatie": "published", "concept": "draft"}


def existing(kind):
    # By status, not by summary: a translatable field is stored as a language
    # map, so an exact `summary=` filter never finds it.
    query = urllib.parse.urlencode({"_search": term, "status": STATUS[kind], "_limit": 1})
    answer = call("GET", f"{rows}?{query}")
    return int(answer.get("total", len(answer.get("results", []))))


def active_organisation():
    # The review asks the owning organisation; the admin's active one is the
    # organisation the seeded rows are stamped with anyway (ci-seed.sh 5b).
    url = os.environ["NC_URL"].rstrip("/") + "/index.php/apps/openregister/api/organisations/active"
    return ((call("GET", url).get("activeOrganisation") or {}).get("uuid")) or ""


ORGANISATION = active_organisation()


def make(kind, index):
    created = call("POST", rows, {
        "title": f"{term} {kind} {index}",
        "summary": f"{kind}-{term}",
        "description": f"Proefpublicatie {index} voor zoeken op schaal.",
        "organization": ORGANISATION,
        "audience": "public",
        "topic": topic_of(index),
    })
    oid = created.get("id") or (created.get("@self") or {}).get("id")
    if not oid:
        raise SystemExit(f"could not create {kind} {index}: {created}")
    if kind == "publicatie":
        for action, data in (("submit", {}), ("approve", {}), ("publish", {"publicationDate": published_on})):
            call("POST", f"{base}/{oid}/transition", {"action": action, "data": data})
    return oid


for kind, wanted in (("publicatie", size), ("concept", hidden)):
    have = existing(kind)
    with ThreadPoolExecutor(max_workers=workers) as pool:
        list(pool.map(lambda i: make(kind, i), range(have, wanted)))
    print(f"[seed-woo-scale] {kind}: {have} there, {max(0, wanted - have)} made", file=sys.stderr)

query = urllib.parse.urlencode({"_search": term, "status": "draft", "_limit": 1})
first = (call("GET", f"{rows}?{query}").get("results") or [{}])[0]
hidden_id = first.get("id") or (first.get("@self") or {}).get("id") or ""

spread = {}
for i in range(size):
    spread[topic_of(i)] = spread.get(topic_of(i), 0) + 1

print(f"export PORTALIQ_WOO_SCALE_TERM={term}")
print(f"export PORTALIQ_WOO_SCALE_TOTAL={size}")
print("export PORTALIQ_WOO_SCALE_BUCKETS=" + ",".join(f"{k}={v}" for k, v in sorted(spread.items())))
print(f"export PORTALIQ_WOO_SCALE_HIDDEN_ID={hidden_id}")
PY
