/**
 * `Load the shipped design again` on a portal's detail page (example-site-reload).
 *
 * Posts to SiteReloadController. Objects nobody changed take the shipped
 * definition and objects staff edited are kept. A portal installed before
 * the install kept fingerprints answers with `unrecorded` objects: those are
 * replaced only after the administrator confirms.
 *
 * @spec openspec/changes/example-site-reload/specs/example-site/spec.md#requirement-an-administrator-reloads-a-shipped-site-without-losing-edits
 */

/**
 * The reload address of a portal.
 *
 * @param {string} slug The portal's slug.
 * @return {string} The path.
 */
export function reloadPath(slug) {
	return `/apps/portaliq/api/sites/${encodeURIComponent(slug)}/reload`
}

/**
 * How many keys a per-schema list holds.
 *
 * @param {object|Array|undefined} perSchema Schema to keys, as the route answers.
 * @return {number} The count.
 */
export function countOf(perSchema) {
	if (
		perSchema === null
		|| typeof perSchema !== 'object'
		|| Array.isArray(perSchema)
	) {
		return 0
	}
	return Object.values(perSchema).reduce(
		(total, keys) => total + (Array.isArray(keys) ? keys.length : 0),
		0,
	)
}

/**
 * The error text for a failed reload.
 *
 * @param {object} error The axios error.
 * @return {string} The English text, translated by the caller.
 */
export function reloadFailure(error) {
	const status = error?.response?.status ?? 0
	if (status === 401 || status === 403) {
		return 'Only an administrator may load the shipped design again.'
	}
	if (status === 404) {
		return 'This portal has no shipped design.'
	}
	if (status === 503) {
		return 'OpenRegister is not available. Try again later.'
	}
	return 'The design could not be loaded again. Try again.'
}

/**
 * The handlers.
 *
 * @param {object} deps Collaborators.
 * @param {(url: string, body: object) => Promise<object>} deps.post HTTP POST.
 * @param {(path: string) => string} deps.generateUrl Nextcloud URL generator.
 * @param {(count: number) => Promise<boolean>} deps.confirmUnrecorded Asks whether objects with no record may be replaced.
 * @param {(text: string) => void} deps.notify Success toast.
 * @param {(text: string) => void} deps.notifyError Error toast.
 * @param {(text: string, vars?: object) => string} deps.translate Translator.
 * @param {() => void} deps.reload Shows the page again.
 * @return {{reloadPortalDesign: (payload: {item: object}) => Promise<boolean>}}
 * @spec openspec/changes/example-site-reload/specs/example-site/spec.md#requirement-an-administrator-reloads-a-shipped-site-without-losing-edits
 */
export function createSiteReloadHandlers({
	post,
	generateUrl,
	confirmUnrecorded,
	notify,
	notifyError,
	translate,
	reload,
}) {
	const send = async (slug, unrecorded) =>
		(await post(generateUrl(reloadPath(slug)) + '?unrecorded=' + unrecorded, {}))
			?.data ?? {}

	const done = (answer) => {
		notify(
			translate(
				'Design loaded again: {replaced} replaced, {edited} kept because they were changed.',
				{
					replaced: countOf(answer.replaced),
					edited: countOf(answer.edited),
				},
			),
		)
		reload()
		return true
	}

	return {
		/**
		 * `Ontwerp opnieuw laden` on the portal's detail page.
		 *
		 * @param {{item: object}} payload The action payload; `item` is the portal.
		 * @return {Promise<boolean>} Whether anything was loaded.
		 * @spec openspec/changes/example-site-reload/specs/example-site/spec.md#requirement-an-administrator-reloads-a-shipped-site-without-losing-edits
		 */
		async reloadPortalDesign({ item }) {
			const slug = String(item?.slug ?? '').trim()
			if (slug === '') {
				notifyError(translate(reloadFailure({ response: { status: 404 } })))
				return false
			}
			try {
				const answer = await send(slug, 'keep')
				const unrecorded = countOf(answer.unrecorded)
				if (
					unrecorded === 0
					|| (await confirmUnrecorded(unrecorded)) !== true
				) {
					return done(answer)
				}
				return done(await send(slug, 'replace'))
			} catch (error) {
				notifyError(translate(reloadFailure(error)))
				return false
			}
		},
	}
}
