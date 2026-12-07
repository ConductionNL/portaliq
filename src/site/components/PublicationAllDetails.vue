<!--
  - SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
  - SPDX-License-Identifier: EUPL-1.2
  -->

<template>
	<section
		class="pq-detail__all"
		data-testid="publication-all-details">
		<h2 id="pq-detail-all-details" class="utrecht-heading-2">
			{{ t('All details') }}
		</h2>
		<p class="utrecht-paragraph pq-detail__all-intro">
			{{
				t(
					'Every property as the publication is stored, also what is not worded above. A value that is a web address is a link.',
				)
			}}
		</p>
		<table
			class="utrecht-table pq-detail__all-table"
			aria-labelledby="pq-detail-all-details">
			<thead class="utrecht-table__header">
				<tr class="utrecht-table__row">
					<th scope="col" class="utrecht-table__header-cell">
						{{ t('Property') }}
					</th>
					<th scope="col" class="utrecht-table__header-cell">
						{{ t('Value') }}
					</th>
				</tr>
			</thead>
			<tbody class="utrecht-table__body">
				<tr
					v-for="row in rows"
					:key="row.name"
					class="utrecht-table__row"
					:data-property="row.name">
					<th scope="row" class="utrecht-table__header-cell">
						{{ row.label }}
					</th>
					<td class="utrecht-table__cell">
						<ul
							v-if="row.items.length > 1"
							class="pq-detail__list">
							<li
								v-for="(item, index) in row.items"
								:key="index">
								<a
									v-if="item.href"
									class="utrecht-link"
									:href="item.href"
									rel="noopener noreferrer"
									>{{ item.text }}</a
								>
								<span v-else>{{ item.text }}</span>
							</li>
						</ul>
						<template v-else>
							<a
								v-if="row.items[0].href"
								class="utrecht-link"
								:href="row.items[0].href"
								rel="noopener noreferrer"
								>{{ row.items[0].text }}</a
							>
							<span v-else>{{ row.items[0].text }}</span>
						</template>
					</td>
				</tr>
			</tbody>
		</table>
	</section>
</template>

<script>
/**
 * The "All details" card of a publication page (board Publication): every
 * stored property with its label in the reader's language and its value, a
 * value shaped like a URL as a link. The publication block draws it under
 * the worded part, or the page places it as its own block across the grid.
 *
 * @spec openspec/specs/portal-federated-search/spec.md#requirement-the-publication-page-must-end-with-an-all-details-table-of-every-stored-property
 */
export default {
	name: 'PublicationAllDetails',

	props: {
		/** The rows, as `allDetailRows()` gives them. */
		rows: { type: Array, required: true },
		/** The site's translator. */
		t: { type: Function, required: true },
	},
}
</script>

<style scoped>
/* All details (board Publication): a bordered card with an intro and a
   head row, label column and value column, tokens only. */
.pq-detail__all {
	display: flex;
	flex-direction: column;
	gap: 14px;
	margin-block-start: 24px;
	padding: 24px;
	border: 1px solid
		var(--nldesign-color-border, var(--nldesign-color-border-dark, currentcolor));
	border-radius: var(--nldesign-border-radius, 6px);
	background: var(--nldesign-color-background, transparent);
}

.pq-detail__all > h2,
.pq-detail__all-intro {
	margin: 0;
}

.pq-detail__all > h2 {
	font-size: 1.5rem;
}

.pq-detail__all-intro {
	color: var(
		--thematiq-website-text-muted,
		var(--nldesign-color-text-muted, #65757b)
	);
}

.pq-detail__all-table {
	inline-size: 100%;
	border-collapse: collapse;
}

.pq-detail__all-table th,
.pq-detail__all-table td {
	padding-block: 12px;
	padding-inline: 16px;
	border-block-end: 1px solid
		var(--nldesign-color-border, var(--nldesign-color-border-dark, currentcolor));
	text-align: start;
	vertical-align: top;
	overflow-wrap: anywhere;
}

.pq-detail__all-table th {
	font-weight: 600;
	overflow-wrap: normal;
}

@media (max-width: 600px) {
	.pq-detail__all {
		padding: 16px;
	}

	.pq-detail__all-table th,
	.pq-detail__all-table td {
		padding-inline: 8px;
	}
}

.pq-detail__all-table tr > :first-child {
	inline-size: 30%;
}

.pq-detail__all-table thead th {
	font-weight: 700;
	border-block-end: 2px solid currentcolor;
}

.pq-detail__list {
	display: inline-block;
	margin: 0;
	padding-inline-start: 20px;
	vertical-align: top;
}
</style>
