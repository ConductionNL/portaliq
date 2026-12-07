// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// Renders a Vue single-file component to HTML in plain node, with no DOM and
// no Nextcloud globals. The site's blocks must mount at a public origin, so a
// test that renders one here also proves it reaches for nothing Nextcloud
// provides (portal-theme-blocks-and-contributed-pages REQ-PTB-007).
//
// Relative `.vue` imports are compiled recursively. A bare import can be
// replaced with `stubs`: `{ '@conduction/nextcloud-vue/public': 'export const
// CnSiteIcon = {...}' }`, because the library's public entry imports `.vue`
// files node cannot load.

import { compileScript, compileTemplate, parse } from '@vue/compiler-sfc'
import { mkdirSync, readFileSync, writeFileSync } from 'node:fs'
import { register } from 'node:module'
import { basename, dirname, join, resolve } from 'node:path'
import { fileURLToPath, pathToFileURL } from 'node:url'
import { isMainThread } from 'node:worker_threads'

const ROOT = join(dirname(fileURLToPath(import.meta.url)), '..', '..')
// Inside the repository so the compiled modules resolve `vue` from node_modules.
const OUT = join(ROOT, 'node_modules', '.cache', 'render-sfc')

let counter = 0

/** Compiled module path per load folder and file. */
const COMPILED = new Map()

/**
 * Compile one SFC (and the `.vue` files it imports) into an ES module.
 *
 * @param {string} file  Absolute path of the `.vue` file.
 * @param {object} stubs Bare specifier to module source.
 * @param {string} dir   The output directory for this load.
 * @return {string} The compiled module's path.
 */
function compile(file, stubs, dir) {
	// One compile per file and load: a component imported from several places,
	// statically or lazily, is compiled once, and an import cycle ends.
	const key = `${dir}\0${file}`
	if (COMPILED.has(key)) {
		return COMPILED.get(key)
	}
	const out = join(dir, `${basename(file, '.vue')}-sfc${counter}.mjs`)
	COMPILED.set(key, out)

	const source = readFileSync(file, 'utf8')
	const { descriptor } = parse(source, { filename: file })
	const id = `sfc${counter++}`
	const script = compileScript(descriptor, { id, inlineTemplate: false })
	let code = script.content.replace('export default', 'const __sfc__ =')

	const template = compileTemplate({
		source: descriptor.template.content,
		filename: file,
		id,
		ssr: true,
		compilerOptions: { mode: 'module', comments: false },
	})

	code += `\n${template.code}\n__sfc__.ssrRender = ssrRender\nexport default __sfc__\n`
	// A side-effect CSS import is dropped, as in mount-sfc.mjs: node cannot
	// load it and no test reads it (the forms layer imports Utrecht CSS).
	code = code.replace(/^import\s+['"][^'"]+\.css['"];?\s*$/gm, '')

	code = code.replace(/from\s+['"]([^'"]+)['"]/g, (match, spec) => {
		if (spec.endsWith('.vue') && spec.startsWith('.')) {
			return `from '${pathToFileURL(compile(resolve(dirname(file), spec), stubs, dir)).href}'`
		}
		if (Object.hasOwn(stubs, spec)) {
			const stubFile = join(
				dir,
				`stub-${spec.replace(/[^a-z0-9]/gi, '_')}.mjs`,
			)
			writeFileSync(stubFile, stubs[spec])
			return `from '${pathToFileURL(stubFile).href}'`
		}
		if (spec.startsWith('.')) {
			return `from '${pathToFileURL(resolve(dirname(file), spec)).href}'`
		}
		return match
	})

	// A lazy `import('<spec>')` of a stubbed specifier loads the stub too
	// (PortalAccessibility imports axe-core's text lazily). A lazy relative
	// `.vue` import is compiled like a static one: since Vue 3.5.44 the
	// server renderer resolves a defineAsyncComponent loader, so
	// `import('./chrome/HeaderTools.vue')` is really loaded, and left as it
	// was it resolves against the cache folder.
	code = code.replace(/import\(\s*(?:\/\*[^*]*\*\/\s*)?['"]([^'"]+)['"]\s*\)/g, (match, spec) => {
		if (!Object.hasOwn(stubs, spec)) {
			if (spec.endsWith('.vue') && spec.startsWith('.')) {
				return `import('${pathToFileURL(compile(resolve(dirname(file), spec), stubs, dir)).href}')`
			}
			return match
		}
		const stubFile = join(dir, `stub-${spec.replace(/[^a-z0-9]/gi, '_')}.mjs`)
		writeFileSync(stubFile, stubs[spec])
		return `import('${pathToFileURL(stubFile).href}')`
	})

	writeFileSync(out, code)
	return out
}

/**
 * Render a component to an HTML string.
 *
 * @param {string} file  Path of the `.vue` file, relative to the repository.
 * @param {object} props The props to render with.
 * @param {object} stubs Bare specifier to module source.
 * @return {Promise<string>} The rendered HTML.
 */
export async function renderSfc(file, props = {}, stubs = {}) {
	const dir = join(OUT, `${process.pid}-${counter++}`)
	mkdirSync(dir, { recursive: true })
	const compiled = compile(join(ROOT, file), stubs, dir)
	const component = (await import(pathToFileURL(compiled).href)).default
	const { createSSRApp, h } = await import('vue')
	const { renderToString } = await import('vue/server-renderer')
	return renderToString(createSSRApp({ render: () => h(component, props) }))
}

/**
 * Load a component's options without rendering it, so a test can call its
 * methods and computed getters with a stand-in `this`.
 *
 * @param {string} file  Path of the `.vue` file, relative to the repository.
 * @param {object} stubs Bare specifier to module source.
 * @return {Promise<object>} The component options.
 */
export async function loadSfc(file, stubs = {}) {
	const dir = join(OUT, `${process.pid}-${counter++}`)
	mkdirSync(dir, { recursive: true })
	const compiled = compile(join(ROOT, file), stubs, dir)
	return (await import(pathToFileURL(compiled).href)).default
}

/**
 * Render compiled component options to an HTML string.
 *
 * @param {object} component The component options.
 * @param {object} props     The props to render with.
 * @return {Promise<string>} The rendered HTML.
 */
export async function renderComponent(component, props = {}) {
	const { createSSRApp, h } = await import('vue')
	const { renderToString } = await import('vue/server-renderer')
	return renderToString(createSSRApp({ render: () => h(component, props) }))
}

/**
 * Compile one `.vue` file for the load hook below, with no stubs.
 *
 * @param {string} url The file URL of the `.vue` file.
 * @return {string} The compiled module's file URL.
 */
export function compileForHook(url) {
	const dir = join(OUT, `hook-${process.pid}`)
	mkdirSync(dir, { recursive: true })
	return pathToFileURL(compile(fileURLToPath(url), {}, dir)).href
}

let loaderRegistered = false

/**
 * Let a plain JavaScript module import a `.vue` file: a lazy block map such
 * as src/site/components/mijn/index.js. Since Vue 3.5.44 the server renderer
 * resolves a defineAsyncComponent loader, so such an import is really
 * loaded, and node cannot load `.vue` on its own; this load hook compiles it
 * the way renderSfc does, unstubbed. Opt in per spec file: a registered hook
 * moves every later import through the hooks thread, which slows the async
 * children of mountSfc tests past their single flush.
 *
 * @return {void}
 */
export function useVueLoader() {
	if (loaderRegistered || !isMainThread) {
		return
	}
	loaderRegistered = true
	register(
		'data:text/javascript,' + encodeURIComponent(
			'export async function load(url, context, next) {'
			+ " if (url.startsWith('file:') && url.endsWith('.vue')) {"
			+ ` const { compileForHook } = await import(${JSON.stringify(import.meta.url)});`
			+ " return { format: 'module', shortCircuit: true, source: 'export { default } from ' + JSON.stringify(compileForHook(url)) + '\\n' } }"
			+ ' return next(url, context) }',
		),
	)
}
