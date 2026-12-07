// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// Webpack loader for the embed frame's CSS: the same rules with the layout
// whitespace and the plain comments taken out, before css-loader turns the
// sheet into a JavaScript string.
//
// The embed entry carries its CSS inside the JavaScript (style-loader), and
// css-loader does not minify: the Utrecht sheets travelled with their
// indentation, their line breaks and their multi-line var() fallbacks, about
// 6.4 KiB of the 168 KiB the embed budget allows (webpack.site.js). Terser
// cannot touch them, they are string contents to it.
//
// Only whitespace that carries no meaning goes. The loader parses with
// PostCSS, so it never cuts inside a rule by accident, and it leaves alone:
// - a comment that starts with `!` or names a licence (the Utrecht sheets'
//   EUPL notices stay with the code they cover);
// - a value or a selector with a quote in it (whitespace inside a string is
//   content);
// - every declaration's order, every selector and every value otherwise.
//
// @spec openspec/specs/site-portal-parity/spec.md#requirement-the-embed-frame-must-render-its-form-from-a-small-entry-req-srp-047

const postcss = require('postcss')

/**
 * Whether a comment must stay: a `/*!` comment or one naming a licence.
 *
 * @param {string} text The comment's text, without the delimiters.
 * @return {boolean} True when the comment is kept.
 */
function keepsComment(text) {
	return text.startsWith('!') || /@license|licen[cs]e|copyright/i.test(text)
}

/**
 * One run of whitespace becomes one space, and the space next to a bracket or
 * a comma goes, unless the text holds a quote.
 *
 * @param {string} text A value, a selector or at-rule parameters.
 * @return {string} The same text without its layout whitespace.
 */
function collapse(text) {
	if (/["']/.test(text)) {
		return text
	}
	return text
		.replace(/\s+/g, ' ')
		.replace(/\(\s+/g, '(')
		.replace(/\s+\)/g, ')')
		.replace(/\s*,\s*/g, ',')
		.trim()
}

/**
 * The sheet without its layout whitespace and its plain comments.
 *
 * @param {string} css The stylesheet.
 * @return {string} The same rules, compact.
 */
function compactCss(css) {
	const root = postcss.parse(css)
	root.walk((node) => {
		if (node.type === 'comment') {
			if (keepsComment(node.text)) {
				// Kept as written, only the indentation before it goes.
				node.raws.before = ''
			} else {
				node.remove()
			}
			return
		}
		node.raws.before = ''
		node.raws.after = ''
		if (node.type === 'decl') {
			node.raws.between = ':'
			node.raws.value = undefined
			node.value = collapse(node.value)
			if (node.important) {
				node.raws.important = '!important'
			}
		} else if (node.type === 'rule') {
			node.raws.between = ''
			node.raws.selector = undefined
			node.selector = collapse(node.selector)
		} else if (node.type === 'atrule') {
			node.raws.between = ''
			node.raws.afterName = node.params ? ' ' : ''
			node.raws.params = undefined
			node.params = collapse(node.params)
		}
		if (node.nodes) {
			node.raws.semicolon = false
		}
	})
	root.raws.after = ''
	root.raws.semicolon = false
	return root.toString()
}

/**
 * The webpack loader: the stylesheet in, the compact stylesheet out.
 *
 * @param {string} source The stylesheet.
 * @return {string} The compact stylesheet.
 */
module.exports = function cssWhitespaceLoader(source) {
	return compactCss(source)
}

module.exports.compactCss = compactCss
module.exports.keepsComment = keepsComment
module.exports.collapse = collapse
