// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// The plain logic of a `file` field on the request form (board FormMap,
// "Plattegrond van het feest"): what a chosen file is stored as, the size
// limit, and the words. Imports nothing, so the node specs run it as is.
//
// A file travels with the answers as a data address, as a signature does, so
// the app that receives the request receives the file with it.

/** The most one file may weigh, in bytes; the server refuses more. */
export const MAX_FILE_BYTES = 2 * 1024 * 1024

/** The most files one field holds. */
export const MAX_FILES = 5

const WORDS = {
	nl: {
		choose: 'Bestand of foto kiezen',
		limit: 'Hoogstens 2 MB per bestand.',
		remove: '{file} verwijderen',
		tooLarge: 'Het bestand {file} is groter dan 2 MB. Kies een kleiner bestand.',
		files: '{count} bestanden',
	},
	en: {
		choose: 'Choose a file or photo',
		limit: 'At most 2 MB per file.',
		remove: 'Remove {file}',
		tooLarge: 'The file {file} is larger than 2 MB. Choose a smaller file.',
		files: '{count} files',
	},
}

/**
 * The file field's words in the page language.
 *
 * @param {string} locale The page language.
 * @return {Record<string, string>} The words.
 * @spec openspec/changes/resident-identity-in-forms/specs/portal-form-identity/spec.md#requirement-a-request-form-may-ask-for-a-file
 */
export function fileWords(locale) {
	return String(locale || '')
		.toLowerCase()
		.startsWith('en')
		? WORDS.en
		: WORDS.nl
}

/**
 * Whether a value is a stored file: a name and a data address.
 *
 * @param {*} value A value.
 * @return {boolean}
 * @spec openspec/changes/resident-identity-in-forms/specs/portal-form-identity/spec.md#requirement-a-request-form-may-ask-for-a-file
 */
export function isStoredFile(value) {
	return (
		!!value
		&& typeof value === 'object'
		&& typeof value.name === 'string'
		&& typeof value.data === 'string'
		&& value.data.startsWith('data:')
	)
}

/**
 * The files a field holds, whatever was stored.
 *
 * @param {*} value The field's answer.
 * @return {Array<{name: string, type: string, size: number, data: string}>} The files.
 * @spec openspec/changes/resident-identity-in-forms/specs/portal-form-identity/spec.md#requirement-a-request-form-may-ask-for-a-file
 */
export function storedFiles(value) {
	return (Array.isArray(value) ? value : []).filter(isStoredFile)
}

/**
 * The review's answer for a file field: the file names, or ''.
 *
 * @param {*} value The field's answer.
 * @return {string} The names, comma separated.
 * @spec openspec/changes/resident-identity-in-forms/specs/portal-form-identity/spec.md#requirement-a-request-form-may-ask-for-a-file
 */
export function fileAnswer(value) {
	return storedFiles(value)
		.map((file) => file.name)
		.join(', ')
}

/**
 * Read one chosen file as the stored shape.
 *
 * @param {File} file A file from the input.
 * @param {Function} Reader The FileReader constructor (a test passes its own).
 * @return {Promise<{name: string, type: string, size: number, data: string}>} The stored file.
 * @spec openspec/changes/resident-identity-in-forms/specs/portal-form-identity/spec.md#requirement-a-request-form-may-ask-for-a-file
 */
export function readFile(file, Reader = globalThis.FileReader) {
	return new Promise((resolve, reject) => {
		const reader = new Reader()
		reader.onload = () =>
			resolve({
				name: String(file.name || ''),
				type: String(file.type || ''),
				size: Number(file.size) || 0,
				data: String(reader.result || ''),
			})
		reader.onerror = () => reject(reader.error)
		reader.readAsDataURL(file)
	})
}
