#!/usr/bin/env node
// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// mijn-context.spec.mjs: the signed-in data a Mijn omgeving widget reads on
// the overview and on a contribution page (mijnContextOf).
//
// Usage:
//   node --test tests/mijn-context.spec.mjs

import assert from 'node:assert/strict'
import { test } from 'node:test'
import {
	mijnContextOf,
	pageContextOf,
} from '../src/site/components/mijn/mijnContext.js'

const t = (key) => key
const api = { fetchSteps: () => null }
const nav = [{ route: '/mijn' }]

test('a widget gets the signed-in data, the contributions as a list', () => {
	const list = [{ app: 'dossiq' }]
	const page = {
		session: { uid: 'a' },
		api,
		contributions: { contributions: list },
		nav,
		t,
		locale: 'en',
	}
	assert.deepEqual(mijnContextOf(page), {
		api,
		contributions: list,
		nav,
		t,
		locale: 'en',
	})
	assert.deepEqual(
		mijnContextOf({ ...page, contributions: list }).contributions,
		list,
		'a list is taken as it is',
	)
	assert.deepEqual(
		mijnContextOf({ ...page, contributions: null }).contributions,
		[],
		'none yet is an empty list',
	)
})

test('signed out, or without the portal api, a widget reads nothing', () => {
	assert.equal(
		mijnContextOf({
			session: null,
			api,
			contributions: [],
			nav,
			t,
			locale: 'nl',
		}),
		null,
	)
	assert.equal(
		mijnContextOf({
			session: { uid: 'a' },
			api: null,
			contributions: [],
			nav,
			t,
			locale: 'nl',
		}),
		null,
	)
})

test('a contribution page inside another page gets the api, the contributions as answered, the menu, translator and language', () => {
	const answer = { contributions: [{ app: 'dossiq' }] }
	const page = {
		session: null,
		api,
		contributions: answer,
		nav,
		t,
		locale: 'en',
		other: 1,
	}
	assert.deepEqual(pageContextOf(page), {
		api,
		contributions: answer,
		nav,
		t,
		locale: 'en',
	})
})
