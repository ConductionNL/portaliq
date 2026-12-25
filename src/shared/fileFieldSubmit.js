// SPDX-License-Identifier: EUPL-1.2
//
// The submit flow of a portal form with a file field
// (assignment-portal-file-upload). A file field holds references to files in
// the record's own folder, so the record has to exist before a file can go in:
// create first, with every file field left out, then upload the picked files
// one at a time into the field. The server writes each reference itself.
//
// Pure and React-free, so `node --test` can drive it with a fake api while the
// live attach is blocked on a fresh instance (portaliq#29).

/** The one field type the manifest knows. */
export const FILE_TYPE = 'file'

/** The size limit when a file field declares none, in megabytes. */
export const DEFAULT_MAX_SIZE_MB = 20

/**
 * The whitelisted fields of an action that are declared file fields.
 *
 * @param {object} action The normalised manifest action.
 * @return {string[]} The file field names.
 */
export function fileFields(action) {
	const configs = action.fieldConfigs || {}
	return (action.fields || []).filter(
		(field) => configs[field]?.type === FILE_TYPE,
	)
}

/**
 * The picked files that are larger than their field allows.
 *
 * @param {object} action The normalised manifest action.
 * @param {Record<string, File[]>} filesByField The picked files per field.
 * @return {string[]} The names of the files that are too large.
 */
export function oversizedFiles(action, filesByField) {
	const configs = action.fieldConfigs || {}
	return fileFields(action).flatMap((field) => {
		const limit = (configs[field].maxSizeMb || DEFAULT_MAX_SIZE_MB) * 1024 * 1024
		return (filesByField[field] || [])
			.filter((file) => file.size > limit)
			.map((file) => file.name)
	})
}

/**
 * The id of a saved object, wherever the server put it.
 *
 * @param {object|null} object The saved object.
 * @return {string} The id, or '' when there is none.
 */
export function objectIdOf(object) {
	if (!object) {
		return ''
	}
	return String(object.id || object.uuid || object['@self']?.id || '')
}

/**
 * Upload the picked files into their fields, one at a time.
 *
 * @param {object} api The portal api adapter (`uploadFieldFile`).
 * @param {object} action The normalised manifest action.
 * @param {string} id The record the files go into.
 * @param {Record<string, File[]>} filesByField The picked files per field.
 * @return {Promise<{failed: Array<{field: string, file: File}>}>} The files that did not attach.
 */
export async function uploadFiles(api, action, id, filesByField) {
	const failed = []
	for (const field of fileFields(action)) {
		failed.push(
			...(await uploadField(api, action, id, {
				field,
				files: filesByField[field],
			})),
		)
	}
	return { failed }
}

/**
 * Upload the files of one field, one at a time.
 *
 * @param {object} api The portal api adapter.
 * @param {object} action The normalised manifest action.
 * @param {string} id The record the files go into.
 * @param {{field: string, files: File[]|undefined}} picked The field and its picked files.
 * @return {Promise<Array<{field: string, file: File}>>} The files that did not attach.
 */
async function uploadField(api, action, id, { field, files }) {
	const failed = []
	for (const file of files || []) {
		const result = await api.uploadFieldFile(action, id, field, file)
		if (!result || !result.ok) {
			failed.push({ field, file })
		}
	}
	return failed
}

/**
 * The form values without the file fields: those travel as uploads.
 *
 * @param {Record<string, string>} values The form values.
 * @param {Set<string>} skip The file fields.
 * @return {Record<string, string>} The create body.
 */
function withoutFileFields(values, skip) {
	return Object.fromEntries(
		Object.entries(values).filter(([field]) => !skip.has(field)),
	)
}

/**
 * The answer for a create the server refused.
 *
 * @param {object|null} created The create's answer.
 * @return {object} Not ok, with the status, errors and invalid fields it carried.
 */
function refusedCreate(created) {
	return {
		ok: false,
		status: (created && created.status) || 0,
		object: null,
		id: '',
		failed: [],
		errors: (created && created.errors) || {},
		invalid: (created && created.invalid) || {},
	}
}

/**
 * Every picked file of the file fields, field by field.
 *
 * @param {Set<string>} skip The file fields.
 * @param {Record<string, File[]>} filesByField The picked files per field.
 * @return {Array<{field: string, file: File}>} The picked files.
 */
function pickedFiles(skip, filesByField) {
	return [...skip].flatMap((field) =>
		(filesByField[field] || []).map((file) => ({ field, file })),
	)
}

/**
 * Create the record without its file fields, then upload the picked files.
 *
 * @param {object} api The portal api adapter (`createObject`, `uploadFieldFile`).
 * @param {object} action The normalised manifest action.
 * @param {Record<string, string>} values The form values.
 * @param {Record<string, File[]>} filesByField The picked files per field.
 * @return {Promise<{ok: boolean, status?: number, object: object|null, id: string, failed: Array<{field: string, file: File}>, errors?: Record<string, string>, invalid?: Record<string, string>}>}
 */
export async function submitWithFiles(api, action, values, filesByField) {
	const skip = new Set(fileFields(action))
	const created = await api.createObject(action, withoutFileFields(values, skip))
	if (!created || !created.ok) {
		return refusedCreate(created)
	}

	const id = objectIdOf(created.object)
	const picked = pickedFiles(skip, filesByField)
	if (picked.length === 0 || id === '') {
		// A record the server did not identify cannot take a file.
		return { ok: true, object: created.object, id, failed: picked }
	}

	const { failed } = await uploadFiles(api, action, id, filesByField)
	return { ok: true, object: created.object, id, failed }
}
