#!/usr/bin/env node
// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// check-single-dexie.js: the Dexie singleton guard.
//
// PROVENANCE
//
//   Taken from openregister, where it landed as
//   ConductionNL/openregister#3307 ("build(guard): fail the build when two
//   Dexie versions ship in one chunk set"). Kept deliberately close to that
//   original so a future fix on either side ports across as a small diff.
//   Two changes only, both described below: the bundle set this repo emits,
//   and a second version-literal pattern so the guard also reads development
//   bundles. Ported under WOO-562.
//
// WHY THIS EXISTS
//
//   Dexie refuses to initialise twice in one page: when a second copy loads
//   at a different version it throws "Two different versions of Dexie loaded
//   in the same app" at module init, before the SPA mounts. Nextcloud loads
//   openregister's integration-global script on EVERY page of the instance,
//   next to whichever app's own bundles, so a version drift between any two
//   built chunks anywhere on the instance blanks an app SPA. That is not
//   hypothetical, and this app was on both ends of it:
//
//     2026-09-04  openregister at dexie 4.4.4 beside opencatalogi at 4.4.5
//                 -> the opencatalogi dashboard rendered as bare chrome.
//     2026-09-07  a stale portaliq bundle at 4.4.4 (nextcloud-vue 2.19.0
//                 still vendored its own copy) beside openregister at 4.4.5
//                 -> portaliq admin rendered as bare chrome.
//
//   Two things have to hold, and this script checks both:
//
//     1. every built chunk that embeds a Dexie copy embeds the SAME version;
//     2. that version is the one package-lock.json resolves, so a stale
//        chunk left over from an earlier build (or a dependency that vendors
//        its own copy, as @conduction/nextcloud-vue did before its build
//        externalised dexie) cannot ship unnoticed.
//
// HOW IT DETECTS A COPY
//
//   Dexie's own duplicate check ships in every copy of the library, so a
//   built chunk embeds Dexie exactly when it contains the error string
//   "Two different versions of Dexie". Inside such a chunk the version
//   literal takes one of two shapes, and the guard reads both:
//
//     production   `semVer:"x.y.z"`         (Dexie.semVer, minified)
//     development  `DEXIE_VERSION = 'x.y.z'` (the source constant, kept
//                                             verbatim by an unminified build)
//
//   openregister's original only matched the production shape, which is all
//   `postbuild` ever sees. Standalone `npm run check:dexie` after a
//   `npm run dev` build then hit the "sentinel but no version" branch and
//   failed on a perfectly good bundle set, which is the one failure mode a
//   guard must not have. Both patterns were verified against this repo's
//   built chunks (development) and openregister's released bundles
//   (production).
//
// WHAT IT SCANS
//
//   Every `*.js` in `js/`, so the bundle set is whatever the build emits and
//   there is no per-entry list here to fall out of date. That matters in this
//   repo more than in openregister: `npm run build` is a composite of FOUR
//   webpack configs (admin, portal, site, traffic), and their entries plus
//   split chunks are whatever those configs happen to declare — the count is
//   deliberately not written down here, because a prose list is a gate that
//   goes quiet the next time an entry is added (this paragraph named five
//   bundles and was already one short: `adminSettings` emits
//   `portaliq-settings.js` too). Any pair of them can meet openregister's
//   integration-global in one page.
//
// WHEN IT RUNS
//
//   As `postbuild` AND as `postbuild:<entry>` for each of the four configs,
//   because every `build:*` script emits into the SAME `js/` and `js/` is the
//   directory the local instance serves: rebuilding one entry while a sibling
//   bundle still carries the old Dexie is exactly the 2026-09-07 failure, and
//   npm fires no `postbuild` for a partial build. The trade-off is accepted:
//   run mid-composite, the guard can abort `npm run build` at `build:admin`
//   over a stale sibling the next step would have overwritten — a rebuild
//   from a clean `js/` is the fix either way (review of the WOO-562 PRs).
//   So it runs wherever any build runs: locally, in the
//   shared quality workflow's Frontend Build job, and in the shared release
//   workflow, which builds before it packages `js/` into the App Store
//   tarball. Standalone via `npm run check:dexie`. When js/ does not exist
//   yet it skips loudly instead of failing.
//
// Exit codes:
//   0: zero or one Dexie version across js/, matching the lockfile
//   1: two or more versions, or a version the lockfile does not resolve

const fs = require('fs')
const path = require('path')

const repoRoot = path.join(__dirname, '..')
// The bundle directory; a test points it at a fixture (`DEXIE_CHECK_JS_DIR`).
const jsDir = process.env.DEXIE_CHECK_JS_DIR || path.join(repoRoot, 'js')

// THE SENTINEL IS THE ERROR AS DEXIE THROWS IT, colon included.
//
// The bare phrase "Two different versions of Dexie" also stands in PROSE:
// @conduction/nextcloud-vue explains in a comment why it loads Dexie lazily
// and quotes the error ("... loaded in the same app" at module init). A
// development build keeps comments, so every chunk that bundles that module
// read as a Dexie copy with no version literal, and `check:dexie` failed a
// good bundle set (school portal proof, 06 Oct, item 17). Dexie's own throw
// is followed by the two versions: `... in the same app: ${a} and ${b}`, and
// the colon survives minification inside the string.
const SENTINEL = 'Two different versions of Dexie loaded in the same app: '
const VERSION_PATTERNS = [
	// Production: Dexie.semVer survives minification as a property literal.
	// The left boundary matters: without it `mySemVer:"1.2.3"` in the same
	// chunk reads as a second Dexie version and the guard fails a bundle set
	// that is fine — the one failure mode a guard must not have.
	/(?<![\w$])semVer\s*[:=]\s*["']([0-9][0-9A-Za-z.+-]*)["']/g,
	// Development: the unminified source constant Dexie.semVer is assigned
	// from. Same boundary, same reason: `EXPECTED_DEXIE_VERSION = '4.4.4'` or
	// `MIN_DEXIE_VERSION = '4.0.8'` must not count as a Dexie version.
	/(?<![\w$])DEXIE_VERSION\s*=\s*["']([0-9][0-9A-Za-z.+-]*)["']/g,
]

// Production since dexie 4.4.7: the minifier hoists the version into a
// variable, `var bn="4.4.7"`, and the property reads `semVer:bn`. Follow the
// identifier to its string assignment. Same left boundary as above, so
// `xbn="1.2.3"` does not count as `bn`.
const SEMVER_IDENTIFIER = /(?<![\w$])semVer\s*[:=]\s*([A-Za-z_$][\w$]*)(?![\w$(.])/g

/**
 * The versions a chunk names through `semVer:<identifier>`, each read from
 * that identifier's string assignment in the same chunk.
 *
 * @param {string} text The chunk.
 * @return {string[]} The versions found.
 */
function versionsViaIdentifier(text) {
	const found = []
	for (const m of text.matchAll(SEMVER_IDENTIFIER)) {
		const name = m[1].replace(/\$/g, '\\$')
		const assignment = new RegExp(
			`(?<![\\w$])${name}\\s*=\\s*["']([0-9][0-9A-Za-z.+-]*)["']`,
			'g',
		)
		for (const a of text.matchAll(assignment)) {
			found.push(a[1])
		}
	}
	return found
}

if (!fs.existsSync(jsDir)) {
	console.log(
		'i dexie singleton: js/ not built yet, skipping (run npm run build first)',
	)
	process.exit(0)
}

let expected = null
try {
	const lock = JSON.parse(
		fs.readFileSync(path.join(repoRoot, 'package-lock.json'), 'utf8'),
	)
	expected =
		(lock.packages
			&& lock.packages['node_modules/dexie']
			&& lock.packages['node_modules/dexie'].version)
		|| null
} catch (e) {
	console.log(
		`i dexie singleton: could not read package-lock.json (${e.message}); checking chunk agreement only`,
	)
}

// A lock that parses fine but carries no dexie entry is the case that MATTERS:
// the entry exists today only because dexie is a direct dependency, and
// @conduction/nextcloud-vue declares it as a peer that it used to vendor
// itself — the 2026-09-07 shape. Half the guard then disappears, so it says so
// rather than passing quietly (review of the WOO-562 PRs).
if (expected === null) {
	console.log(
		'i dexie singleton: package-lock.json has no node_modules/dexie entry; checking chunk agreement only',
	)
}

const findings = []
for (const name of fs.readdirSync(jsDir).sort()) {
	if (!name.endsWith('.js')) {
		continue
	}
	const text = fs.readFileSync(path.join(jsDir, name), 'utf8')
	if (!text.includes(SENTINEL)) {
		continue
	}
	const versions = new Set()
	for (const re of VERSION_PATTERNS) {
		for (const m of text.matchAll(re)) {
			versions.add(m[1])
		}
	}
	for (const v of versionsViaIdentifier(text)) {
		versions.add(v)
	}
	if (versions.size === 0) {
		// A chunk carries Dexie's error string but no recognisable version
		// literal. The marker contract changed, so the guard can no longer
		// see, and a guard that cannot see must say so rather than pass.
		console.error(
			`x dexie singleton: js/${name} embeds Dexie (sentinel found) but no version literal matched; update VERSION_PATTERNS in ${path.basename(__filename)}`,
		)
		process.exit(1)
	}
	for (const v of versions) {
		findings.push({ file: name, version: v })
	}
}

if (findings.length === 0) {
	console.log('+ dexie singleton: no built chunk embeds Dexie')
	process.exit(0)
}

const distinct = [...new Set(findings.map((f) => f.version))].sort()

for (const f of findings) {
	console.log(`  js/${f.file}: dexie ${f.version}`)
}

if (distinct.length > 1) {
	console.error(
		`x dexie singleton: ${distinct.length} different Dexie versions in one chunk set (${distinct.join(', ')}). Loading any two of these chunks in one page throws at module init and the SPA never mounts. Rebuild from a clean js/ with a single resolved dexie.`,
	)
	process.exit(1)
}

if (expected && distinct[0] !== expected) {
	console.error(
		`x dexie singleton: built chunks carry dexie ${distinct[0]} but package-lock.json resolves ${expected}. A chunk is stale, or a dependency vendors its own copy. Rebuild from a clean js/.`,
	)
	process.exit(1)
}

console.log(
	`+ dexie singleton: one Dexie version (${distinct[0]}) across ${findings.length} chunk(s)${expected ? ', matching the lockfile' : ''}`,
)
