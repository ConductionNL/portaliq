/**
 * `Load the shipped design again` on a portal's detail page (example-site-reload).
 *
 * Posts to SiteReloadController. Objects nobody changed take the shipped
 * definition and objects staff edited are kept. A portal installed before
 * the install kept fingerprints answers with `unrecorded` objects: those are
 * replaced only after the administrator confirms. A kept portal object answers
 * under `portal.kept` with its settings that still differ from the shipped
 * file; the administrator ticks the fields to take from the shipped file and
 * those settings take the shipped value (`apply`,
 * example-site-reload-portal-settings).
 *
 * @spec openspec/changes/example-site-reload/specs/example-site/spec.md#requirement-an-administrator-reloads-a-shipped-site-without-losing-edits
 */

/**
 * The reload address of a portal.
 *
 * @param {string} slug The portal's slug.
 * @return {string} The path.
 * @spec openspec/changes/example-site-reload/specs/example-site/spec.md#requirement-an-administrator-reloads-a-shipped-site-without-losing-edits
 */
export function reloadPath(slug) {
	return `/apps/portaliq/api/sites/${encodeURIComponent(slug)}/reload`
}

/**
 * How many keys a per-schema list holds.
 *
 * @param {object|Array|undefined} perSchema Schema to keys, as the route answers.
 * @return {number} The count.
 * @spec openspec/changes/example-site-reload/specs/example-site/spec.md#requirement-an-administrator-reloads-a-shipped-site-without-losing-edits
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
 * The toast after a reload.
 */
const RELOADED =
	'Design loaded again: {replaced} replaced, {edited} kept because they were changed.'

/**
 * How many objects a reload replaced and kept as edited.
 *
 * @param {object} answer The route's answer.
 * @return {{replaced: number, edited: number}} The counts.
 * @spec openspec/changes/example-site-reload/specs/example-site/spec.md#requirement-an-administrator-reloads-a-shipped-site-without-losing-edits
 */
export function reloadCounts(answer) {
	return { replaced: countOf(answer.replaced), edited: countOf(answer.edited) }
}

/**
 * The portal settings a reload kept although the shipped file differs:
 * `portal.kept`, or `portal.differs` from a server that does not answer `kept`.
 *
 * @param {object} answer The route's answer.
 * @return {string[]} Dotted setting paths, such as `residentMenu.onlyDeclared`.
 * @spec openspec/changes/example-site-reload-portal-settings/specs/example-site/spec.md#requirement-a-reload-names-and-on-request-applies-the-portals-own-settings
 */
export function differingSettings(answer) {
	const kept = answer?.portal?.kept ?? answer?.portal?.differs
	return Array.isArray(kept)
		? kept.filter((path) => typeof path === 'string' && path !== '')
		: []
}

/**
 * Differing setting paths grouped by the portal field they belong to, the
 * way the administrator chooses them: one checkbox per field.
 *
 * @param {string[]} paths Dotted setting paths.
 * @return {{field: string, paths: string[]}[]} The fields in the order they first appear.
 * @spec openspec/changes/example-site-reload-portal-settings/specs/example-site/spec.md#requirement-the-administrator-chooses-per-field-which-shipped-settings-to-take
 */
export function settingFields(paths) {
	const fields = new Map()
	for (const path of paths) {
		const field = path.split('.')[0]
		fields.set(field, [...(fields.get(field) ?? []), path])
	}
	return [...fields].map(([field, fieldPaths]) => ({ field, paths: fieldPaths }))
}

/**
 * The setting paths of the chosen fields.
 *
 * @param {string[]} paths Dotted setting paths.
 * @param {unknown} chosen The fields the administrator ticked.
 * @return {string[]} The paths to send as `apply`.
 * @spec openspec/changes/example-site-reload-portal-settings/specs/example-site/spec.md#requirement-the-administrator-chooses-per-field-which-shipped-settings-to-take
 */
export function chosenSettings(paths, chosen) {
	if (!Array.isArray(chosen)) {
		return []
	}
	return paths.filter((path) => chosen.includes(path.split('.')[0]))
}

/**
 * The error text per answer status.
 */
const RELOAD_FAILURES = {
	401: 'Only an administrator may load the shipped design again.',
	403: 'Only an administrator may load the shipped design again.',
	404: 'This portal has no shipped design.',
	503: 'OpenRegister is not available. Try again later.',
}

/**
 * The error text for a failed reload.
 *
 * @param {object} error The axios error.
 * @return {string} The English text, translated by the caller.
 * @spec openspec/changes/example-site-reload/specs/example-site/spec.md#requirement-an-administrator-reloads-a-shipped-site-without-losing-edits
 */
export function reloadFailure(error) {
	return (
		RELOAD_FAILURES[error?.response?.status ?? 0]
		?? 'The design could not be loaded again. Try again.'
	)
}

/**
 * The handlers.
 *
 * @param {object} deps Collaborators.
 * @param {(url: string, body: object) => Promise<object>} deps.post HTTP POST.
 * @param {(path: string) => string} deps.generateUrl Nextcloud URL generator.
 * @param {(count: number) => Promise<boolean>} deps.confirmUnrecorded Asks whether objects with no record may be replaced.
 * @param {(fields: {field: string, paths: string[]}[]) => Promise<string[]|null>} [deps.choosePortalSettings] Asks which differing fields take the shipped value; resolves with the ticked fields.
 * @param {(text: string) => void} deps.notify Success toast.
 * @param {(text: string) => void} deps.notifyError Error toast.
 * @param {(text: string, vars?: object) => string} deps.translate Translator.
 * @param {() => void} deps.reload Shows the page again.
 * @return {{reloadPortalDesign: (payload: {item: object}) => Promise<boolean>}}
 * @spec openspec/changes/example-site-reload/specs/example-site/spec.md#requirement-an-administrator-reloads-a-shipped-site-without-losing-edits
 */
export function createSiteReloadHandlers(deps) {
	// One reload request: `{slug, unrecorded, apply}`; `apply` names portal settings.
	const send = async (request) =>
		(
			await deps.post(
				deps.generateUrl(reloadPath(request.slug))
					+ '?unrecorded='
					+ request.unrecorded,
				request.apply ? { apply: request.apply } : {},
			)
		)?.data ?? {}

	const done = (answer) => {
		deps.notify(deps.translate(RELOADED, reloadCounts(answer)))
		deps.reload()
		return true
	}

	// A kept portal's differing settings take the shipped value for the fields the administrator ticks.
	const settingsOf = async (request, answer) => {
		const paths = differingSettings(answer)
		if (paths.length === 0 || typeof deps.choosePortalSettings !== 'function') {
			return answer
		}
		const apply = chosenSettings(
			paths,
			await deps.choosePortalSettings(settingFields(paths)),
		)
		return apply.length > 0 ? send({ ...request, apply }) : answer
	}

	// Reload, and replace the unrecorded objects too once the administrator confirms.
	const reloadOf = async (slug) => {
		const answer = await send({ slug, unrecorded: 'keep' })
		const unrecorded = countOf(answer.unrecorded)
		const confirmed =
			unrecorded > 0 && (await deps.confirmUnrecorded(unrecorded)) === true
		if (!confirmed) {
			return settingsOf({ slug, unrecorded: 'keep' }, answer)
		}
		const request = { slug, unrecorded: 'replace' }
		return settingsOf(request, await send(request))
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
				deps.notifyError(
					deps.translate(reloadFailure({ response: { status: 404 } })),
				)
				return false
			}
			try {
				return done(await reloadOf(slug))
			} catch (error) {
				deps.notifyError(deps.translate(reloadFailure(error)))
				return false
			}
		},
	}
}
