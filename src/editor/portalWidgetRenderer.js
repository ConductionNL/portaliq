/**
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * A portal widget as the shared registry mounts a renderer. The registry
 * hands a renderer one `content` object (a placement's settings, or a gallery
 * card's sample); portaliq's public widgets take their settings as props, one
 * per field (REQ-PTB-007). This renderer spreads the content into those props,
 * so a picker miniature draws the widget with its sample. A band that draws
 * only what it holds (the section) gets a sample body, `sampleBody`, as its
 * content: a heading and a line of text.
 */

import { defineComponent, h } from 'vue'

/**
 * The props a portal widget gets from a registry `content` object.
 *
 * @param {unknown} content The content.
 * @return {object} A copy of its fields, `{}` for anything that is not an object.
 */
export function contentProps(content) {
	return content && typeof content === 'object' && !Array.isArray(content)
		? { ...content }
		: {}
}

/**
 * The heading and line of text a band holds in a gallery miniature.
 *
 * @param {unknown} body The sample body, `{heading, text}`.
 * @return {Array<object>|null} The nodes, null without a body.
 * @spec openspec/specs/portal-page-designer/spec.md#requirement-a-picker-miniature-draws-sample-content-never-an-error-or-an-empty-state
 */
export function sampleBodyNodes(body) {
	if (!body || typeof body !== 'object') {
		return null
	}
	const nodes = headingAndText(body)
	return nodes.length > 0 ? nodes : null
}

/**
 * @param {object} body A sample body.
 * @return {Array<object>} The nodes of its heading and text, those it has.
 */
function headingAndText(body) {
	return [
		body.heading
			? h('h2', { class: 'utrecht-heading-2' }, String(body.heading))
			: null,
		body.text ? h('p', { class: 'utrecht-paragraph' }, String(body.text)) : null,
	].filter(Boolean)
}

/**
 * The registry renderer for one portal widget.
 *
 * @param {string} key The widget key.
 * @param {object|null} component The component the visitor mounts for it.
 * @return {object|null} The renderer, null without a component.
 */
export function portalWidgetRenderer(key, component) {
	if (!component) {
		return null
	}
	return defineComponent({
		name: `PortalWidgetRenderer-${key}`,
		props: {
			/** The placement's settings, or a gallery card's sample. */
			content: { type: Object, default: () => ({}) },
			/** The placement, as the registry hands it. */
			placement: { type: Object, default: null },
			/** Whether a gallery miniature draws it. */
			preview: { type: Boolean, default: false },
			/** Whether the host grid is in edit mode. */
			editMode: { type: Boolean, default: false },
		},
		render() {
			const { sampleBody, ...props } = contentProps(this.content)
			const body = sampleBodyNodes(sampleBody)
			return body
				? h(component, props, { default: () => body })
				: h(component, props)
		},
	})
}
