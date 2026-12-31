#!/usr/bin/env node
// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// site-zuiddrecht-root-domains.spec.mjs: the Zuiddrecht example site declares
// the hosts that serve it at their root (short-paths-for-pages-and-records,
// portaliq#6046), so its pages get short addresses there once each domain is
// verified.
//
// Usage:
//   node --test tests/site-zuiddrecht-root-domains.spec.mjs
//
// @spec openspec/changes/short-paths-for-pages-and-records/specs/portal-settings/spec.md

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'

const site = JSON.parse(readFileSync(new URL('../lib/Settings/sites/zuiddrecht.json', import.meta.url), 'utf8'))

test('zuiddrecht.nl, www. and mijn. serve the site at their root', () => {
	const domains = site.portal.domains
	assert.deepEqual(
		domains.map((domain) => domain.hostname),
		['zuiddrecht.nl', 'www.zuiddrecht.nl', 'mijn.zuiddrecht.nl'],
	)
	for (const domain of domains) {
		assert.equal(domain.servedAtRoot, true, domain.hostname)
	}
})

test('the site file declares no domain as already verified', () => {
	// Verification is a DNS proof on the instance, never shipped in a file.
	for (const domain of site.portal.domains) {
		assert.equal(domain.verified, undefined, domain.hostname)
		assert.equal(domain.verificationToken, undefined, domain.hostname)
	}
})
