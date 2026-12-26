<!--
  - SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
  - SPDX-License-Identifier: EUPL-1.2
  -->

<template>
	<span v-if="hasLinks" class="pq-detail__document-links">
		<!-- The document's own page (REQ-PDC-002). -->
		<a
			v-if="page"
			class="utrecht-link"
			:href="href"
			data-testid="publication-document-page"
			@click.prevent="$emit('navigate', page)">
			{{ t('Details') }}<span class="sr-only">{{ ` ${document.title}` }}</span>
		</a>
		<!-- Opens in the browser's viewer (REQ-PDC-001). -->
		<a
			v-if="document.view"
			class="utrecht-link"
			:href="document.view"
			target="_blank"
			rel="noopener noreferrer"
			data-testid="publication-document-view">
			{{ t('View')
			}}<span class="sr-only">{{
				` ${document.title}, ${t('opens in a new tab')}`
			}}</span>
		</a>
		<!-- Only the metadata links the read carries (REQ-PDC-004). -->
		<a
			v-if="document.metadataUrl"
			class="utrecht-link"
			:href="document.metadataUrl"
			:aria-label="t('Metadata of {title} as JSON', { title: document.title })"
			data-testid="publication-document-metadata">
			{{ t('Metadata (JSON)') }}
		</a>
		<a
			v-if="document.diwooUrl"
			class="utrecht-link"
			:href="document.diwooUrl"
			:aria-label="
				t('Metadata of {title} as DiWoo XML', { title: document.title })
			"
			data-testid="publication-document-diwoo">
			{{ t('Metadata (DiWoo XML)') }}
		</a>
	</span>
</template>

<script>
import { createTranslator } from '../../shared/i18n/index.js'

/**
 * The links beside one public document: its own page, the viewer, and the
 * metadata files the read carries. Shared by both document lists of
 * PublicationDetailBlock.
 *
 * @spec openspec/specs/portal-federated-search/spec.md#requirement-every-public-document-has-a-page-of-its-own-req-pdc-002
 */
export default {
	name: 'PublicationDocumentLinks',

	props: {
		/** One row of the publication's documents. */
		document: { type: Object, required: true },
		/** The page language, for the link words. */
		locale: { type: String, default: 'en' },
		/** The in-site route of the document's own page, or ''. */
		page: { type: String, default: '' },
		/** The href of the document's own page, or ''. */
		href: { type: String, default: '' },
	},

	emits: ['navigate'],

	computed: {
		/**
		 * @return {(key: string) => string} The translator for the page's language.
		 *
		 * @spec openspec/specs/portal-federated-search/spec.md#requirement-every-public-document-has-a-page-of-its-own-req-pdc-002
		 */
		t() {
			return createTranslator(this.locale)
		},

		/**
		 * @return {boolean} Whether the document carries any link at all.
		 *
		 * @spec openspec/specs/portal-federated-search/spec.md#requirement-every-public-document-has-a-page-of-its-own-req-pdc-002
		 */
		hasLinks() {
			const d = this.document
			return Boolean(this.page || d.view || d.metadataUrl || d.diwooUrl)
		},
	},
}
</script>
