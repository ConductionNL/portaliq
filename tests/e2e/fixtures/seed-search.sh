#!/usr/bin/env bash
# Seed the file-text fixture of the public search spec (S27,
# tests/e2e/site-search.spec.ts).
#
# The scenario must not pass on field matching, so the term this script
# makes up lives ONLY inside the extracted text of a file attached to a
# published page: no title, summary or body of any object carries it. A
# second term lives only inside a file attached to a DRAFT page, which an
# anonymous visitor may not read, so a hit on it means file text routed
# around object visibility.
#
# Each run draws fresh terms, so an earlier run's attachment never answers
# for this one. The pages are made per run and named after the stamp; delete
# them by route (`/e2e-zoeken-bijlage-<stamp>*`) when done.
#
# Prints two export lines for the spec:
#   export PORTALIQ_E2E_FILE_TERM=<term in the published page's file>
#   export PORTALIQ_E2E_HIDDEN_FILE_TERM=<term in the draft page's file>
#
# Usage: eval "$(NC_URL=http://localhost:8321 ./seed-search.sh)"
#
# @spec openspec/changes/archive/2026-11-30-portal-public-search/specs/portal-public-search/spec.md#requirement-search-must-reach-text-extracted-from-attached-files
#
# SPDX-License-Identifier: EUPL-1.2
set -euo pipefail

NC_URL="${NC_URL:-http://localhost:8321}"
AUTH="${NC_AUTH:-admin:admin}"
PORTAL="${PORTALIQ_E2E_PORTAL:-open-tilburg}"
OR_API="${NC_URL}/index.php/apps/openregister/api"
PAGES="${OR_API}/objects/portaliq/page"

STAMP="$(date +%s)"
# Letters only after a fixed prefix, so a tokenizer keeps it as one word.
FILE_TERM="bijlageterm$(printf '%s' "$STAMP" | tr '0-9' 'a-j')"
HIDDEN_TERM="verborgenterm$(printf '%s' "$STAMP" | tr '0-9' 'k-t')"

WORK="$(mktemp -d)"
trap 'rm -rf "$WORK"' EXIT

req() { curl -sS --fail-with-body -u "$AUTH" -H 'OCS-APIRequest: true' "$@"; }

# Create a page of this run; prints its id.
create_page() { # route status title
	local body
	body="$(python3 -c "
import json,sys
route,status,title,portal=sys.argv[1:5]
print(json.dumps({
    'title': title, 'route': route, 'portal': portal, 'status': status,
    'locale': 'nl',
    'summary': 'Fixture voor zoeken in bijlagen.',
    'body': {'type': 'markdown', 'markdown': 'Deze pagina heeft een bijlage.'},
}))
" "$1" "$2" "$3" "$PORTAL")"
	req -H 'Content-Type: application/json' -X POST -d "$body" "$PAGES" \
		| python3 -c "
import json,sys
d=json.load(sys.stdin)
print((d.get('@self') or {}).get('id') or d.get('id') or d.get('uuid') or '')
"
}

# Attach a text file holding one term to a page; prints the file id.
attach() { # page-id term
	local file="${WORK}/bijlage-$2.txt"
	printf 'Bijlage bij de zoekproef.\n\nDit document noemt %s, en verder niets bijzonders.\n' "$2" >"$file"
	req -X POST -F "file=@${file};type=text/plain" -F 'share=true' \
		"${PAGES}/$1/files-multipart" \
		| python3 -c "
import json,sys
d=json.load(sys.stdin)
rows=d if isinstance(d,list) else (d.get('results') or d.get('files') or [d])
for row in rows:
    if isinstance(row,dict) and row.get('id'):
        print(row['id']); break
"
}

# Ask OpenRegister to extract the file's text now rather than on its next
# background run, so the spec can search straight after seeding.
extract() { # file-id
	req -X POST "${OR_API}/files/$1/extract" >/dev/null || \
		echo "warning: extraction of file $1 did not start; the background job will pick it up" >&2
}

PUBLISHED_ID="$(create_page "/e2e-zoeken-bijlage-${STAMP}" published "Bijlage ${STAMP}")"
DRAFT_ID="$(create_page "/e2e-zoeken-bijlage-${STAMP}-concept" draft "Bijlage concept ${STAMP}")"
if [ -z "$PUBLISHED_ID" ] || [ -z "$DRAFT_ID" ]; then
	echo "error: could not create the fixture pages on portal ${PORTAL}" >&2
	exit 1
fi

PUBLISHED_FILE="$(attach "$PUBLISHED_ID" "$FILE_TERM")"
DRAFT_FILE="$(attach "$DRAFT_ID" "$HIDDEN_TERM")"
if [ -z "$PUBLISHED_FILE" ] || [ -z "$DRAFT_FILE" ]; then
	echo "error: could not attach the fixture files" >&2
	exit 1
fi

extract "$PUBLISHED_FILE"
extract "$DRAFT_FILE"

echo "seeded: page ${PUBLISHED_ID} (published, file ${PUBLISHED_FILE}), page ${DRAFT_ID} (draft, file ${DRAFT_FILE})" >&2
echo "export PORTALIQ_E2E_FILE_TERM=${FILE_TERM}"
echo "export PORTALIQ_E2E_HIDDEN_FILE_TERM=${HIDDEN_TERM}"
