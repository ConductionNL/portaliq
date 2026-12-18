// SPDX-License-Identifier: EUPL-1.2
//
// The frame's half of the height negotiation (embedded-intake-form T05).
//
// 🔴 THE HOST PAGE CANNOT SEE INSIDE THIS FRAME. Cross-origin, its scripts
// cannot measure our content and ours cannot touch its layout, so unless the
// frame says how tall it is, nobody knows. An iframe sized by nothing renders
// at whatever the host's CSS left it, and on plenty of sites that is zero: a
// blank strip where a form should be, with nothing logged and nothing on
// screen to say why. The municipality finds out when somebody telephones.
//
// 🔴 SO THE MINIMUM IS DECLARED IN THE SNIPPET, NOT NEGOTIATED. `min-height`
// in the pasted iframe holds before the first message, holds if this script
// never runs, and holds if the site's web team pasted the iframe without the
// listener. The negotiation makes a long form taller. It is not what makes the
// form visible, and it must never be the only thing that does.
//
// 🔴 AND WE POST TO A NAMED TYPE. A host page's listener hears every frame on
// the page, so a bare `{ height: 900 }` from an advertisement would resize
// this one. The type is namespaced and the listener checks the origin.

/** The message type the snippet's listener accepts. Keep in step with PortalEmbedHeight::MESSAGE_TYPE. */
export const EMBED_HEIGHT_MESSAGE = 'portaliq:embed:height'

/** Never report below this. Keep in step with PortalEmbedGuard::MINIMUM_HEIGHT. */
export const EMBED_MINIMUM_HEIGHT = 480

/** A report above this has measured something other than itself. */
export const EMBED_MAXIMUM_HEIGHT = 20000

/**
 * The height to report for a measured value.
 *
 * Clamped at both ends. A form that measures itself at 40 pixels mid-render
 * would otherwise hide itself just as effectively as never reporting at all,
 * and one that reports sixty thousand leaves the host scrolling through empty
 * space for a minute.
 *
 * @param {number} measured The measured document height.
 * @return {number} The height to report.
 */
export function heightToReport(measured) {
	if (typeof measured !== 'number' || Number.isFinite(measured) === false) {
		return EMBED_MINIMUM_HEIGHT
	}

	return Math.max(
		EMBED_MINIMUM_HEIGHT,
		Math.min(EMBED_MAXIMUM_HEIGHT, Math.round(measured)),
	)
}

/**
 * Measure this document.
 *
 * @param {Document} doc The document.
 * @return {number} Its height in pixels.
 */
export function measureDocument(doc) {
	const body = doc?.body
	const html = doc?.documentElement
	if (!body || !html) {
		return EMBED_MINIMUM_HEIGHT
	}

	return Math.max(
		...[
			body.scrollHeight,
			body.offsetHeight,
			html.clientHeight,
			html.scrollHeight,
			html.offsetHeight,
		].map((size) => size || 0),
	)
}

/**
 * @return {Window|null} The global window, null where there is none.
 */
function currentWindow() {
	return typeof window === 'undefined' ? null : window
}

/**
 * @param {Window|null} win The window.
 * @return {boolean} Whether the page is framed by another window.
 */
function isFramed(win) {
	return win !== null && win.parent !== win
}

/**
 * A function that reports the document's height, once per new height.
 *
 * @param {Window} win The window.
 * @param {Function|null} onReport Called with each reported height.
 * @return {Function} The reporter.
 */
function reporter(win, onReport) {
	let last = null
	return () => {
		const height = heightToReport(measureDocument(win.document))
		if (height === last) {
			// A host listener that is handed the same number forty times a
			// second is a host listener somebody will remove.
			return
		}

		last = height
		announce(win, height, onReport)
	}
}

/**
 * Start reporting this frame's height to whoever framed it.
 *
 * Does nothing when the page is not framed: posting to `window.parent` when
 * the parent is ourselves is harmless but pointless, and the guard makes that
 * explicit rather than incidental.
 *
 * @param {object} [options] Options.
 * @param {Window} [options.win] The window (test seam).
 * @param {Function} [options.onReport] Called with each reported height (test seam).
 * @return {Function} Stops reporting.
 */
export function startHeightReporting({
	win = currentWindow(),
	onReport = null,
} = {}) {
	if (!isFramed(win)) {
		return () => {}
	}

	const report = reporter(win, onReport)

	report()
	win.addEventListener('load', report)
	win.addEventListener('resize', report)

	const observer = observeBody(win, report)

	return () => {
		win.removeEventListener('load', report)
		win.removeEventListener('resize', report)
		if (observer !== null) {
			observer.disconnect()
		}
	}
}

/**
 * Post the height to the framing page and tell the test seam.
 *
 * @param {Window} win The window.
 * @param {number} height The height to report.
 * @param {Function|null} onReport Called with the height, when given.
 * @return {void}
 */
function announce(win, height, onReport) {
	// '*' as the target origin: the frame does not know which of its
	// allowed origins framed it, and the payload carries nothing private.
	// The LISTENER is where the origin is checked, and that check is the
	// one that matters.
	win.parent.postMessage({ type: EMBED_HEIGHT_MESSAGE, height }, '*')
	if (onReport !== null) {
		onReport(height)
	}
}

/**
 * Report again whenever the body is resized, where the window can observe it.
 *
 * @param {Window} win The window.
 * @param {Function} report Reports the height.
 * @return {object|null} The observer, or null when there is none.
 */
function observeBody(win, report) {
	if (typeof win.ResizeObserver !== 'function' || !win.document?.body) {
		return null
	}
	const observer = new win.ResizeObserver(report)
	observer.observe(win.document.body)
	return observer
}
