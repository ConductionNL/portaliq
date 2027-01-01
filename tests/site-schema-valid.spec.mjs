#!/usr/bin/env node
// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// site-schema-valid.spec.mjs: every object a shipped site (lib/Settings/sites/*.json)
// writes is valid against its schema in the register, `required` included.
//
// example-site.spec.mjs proves a site carries no key its schema leaves out. This
// spec proves the other half: nothing a schema requires is missing. A stored
// object that lacks a required property installs, but every later full PUT of
// it is refused (20 Dec 2026: a portal's blockLayout items without
// `collection`), so a shipped site must never be the source of such a gap.
//
// The objects are built the way ExampleSiteInstaller::owned() writes them: the
// installer adds `portal` (the site's slug) to every menu, page, news item,
// glossary term and form, and `organisation` + `status` to a shared block.
//
// Usage:
//   node --test tests/site-schema-valid.spec.mjs
//
// @spec openspec/specs/first-time-setup/spec.md

import Ajv from 'ajv'
import addFormats from 'ajv-formats'
import assert from 'node:assert/strict'
import { readdirSync, readFileSync } from 'node:fs'
import { test } from 'node:test'
import { resolveRelativeDates } from './support/relative-dates.mjs'

const root = new URL('../', import.meta.url)
const read = (path) => JSON.parse(readFileSync(new URL(path, root), 'utf8'))

const schemas = read('lib/Settings/portaliq_register.json').components.schemas

// The lists of a declaration and their schemas, as ExampleSiteInstaller::SCHEMAS.
const LISTS = {
	forms: 'form',
	sharedBlocks: 'sharedBlock',
	menus: 'menu',
	pages: 'page',
	media: 'media',
	news: 'newsItem',
	glossary: 'glossaryTerm',
}

const ajv = new Ajv({ strict: false, allErrors: true })
addFormats(ajv)
const validators = {}

/**
 * The compiled validator of one register schema.
 *
 * @param {string} name The schema's key in the register.
 * @return {Function} The ajv validator.
 */
function validatorOf(name) {
	if (validators[name] === undefined) {
		const { $id, ...schema } = schemas[name]
		validators[name] = ajv.compile(withoutRelationRefs(schema))
	}
	return validators[name]
}

/**
 * The schema without OpenRegister's relation markers. In the register's
 * relation dialect (ADR-062) `$ref` names another schema by its slug, such as
 * `$ref: glossaryTerm` on a uuid string; OpenRegister resolves that relation
 * itself, and ajv cannot. The uuid string keeps its type and format check.
 *
 * @param {*} node A schema or part of one.
 * @return {*} A copy without slug-valued `$ref`s.
 */
function withoutRelationRefs(node) {
	if (Array.isArray(node)) {
		return node.map(withoutRelationRefs)
	}
	if (node === null || typeof node !== 'object') {
		return node
	}
	const copy = {}
	for (const [key, value] of Object.entries(node)) {
		if (key === '$ref' && typeof value === 'string' && /^[A-Za-z][\w-]*$/.test(value)) {
			continue
		}
		copy[key] = withoutRelationRefs(value)
	}
	return copy
}

/**
 * The object as the installer writes it.
 *
 * @param {string} schema The schema the object goes to.
 * @param {object} object The object as the site file declares it.
 * @param {object} portal The site's portal object.
 * @return {object} The object with what the installer adds.
 */
function owned(schema, object, portal) {
	if (schema === 'sharedBlock') {
		return {
			organisation: String(portal.organisation ?? ''),
			status: 'published',
			...object,
		}
	}
	if (schema === 'media') {
		// The file is attached after the item exists, it is no property of the item.
		const { file, ...stored } = object
		return { portal: portal.slug, ...stored }
	}
	return { portal: portal.slug, ...object }
}

const sites = readdirSync(new URL('lib/Settings/sites/', root)).filter((file) =>
	file.endsWith('.json'),
)

test('there are shipped sites to check', () => {
	assert.ok(sites.length > 0)
})

for (const file of sites) {
	const site = read(`lib/Settings/sites/${file}`)

	test(`${file}: the portal object is valid against the portal schema`, () => {
		const validate = validatorOf('portal')
		assert.ok(
			validate(site.portal),
			JSON.stringify(validate.errors?.slice(0, 5)),
		)
	})

	for (const [list, schema] of Object.entries(LISTS)) {
		if (!Array.isArray(site[list])) {
			continue
		}
		test(`${file}: every ${list} entry is valid against the ${schema} schema`, () => {
			assert.ok(schemas[schema], `the register has a ${schema} schema`)
			const validate = validatorOf(schema)
			site[list].forEach((object, index) => {
				// The catalogue resolves the news's relative-date placeholders before install.
				const written = owned(
					schema,
					list === 'news' ? resolveRelativeDates(object) : object,
					site.portal,
				)
				assert.ok(
					validate(written),
					`${list}[${index}]: ${JSON.stringify(validate.errors?.slice(0, 5))}`,
				)
			})
		})
	}
}

test('a blockLayout item without collection is refused (the check bites)', () => {
	const validate = validatorOf('portal')
	const portal = structuredClone(read(`lib/Settings/sites/${sites[0]}`).portal)
	portal.blockLayout = [
		{
			type: 'richText',
			app: 'pipelinq',
			page: 'organisationRequests',
			hidden: true,
		},
	]
	assert.equal(validate(portal), false)
	assert.ok(
		validate.errors.some(
			(error) =>
				error.keyword === 'required'
				&& error.params.missingProperty === 'collection',
		),
	)
})
