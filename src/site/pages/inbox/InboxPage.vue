<!--
  - SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
  - SPDX-License-Identifier: EUPL-1.2
  -->

<!--
	The unified inbox (portal-inbox-v2): every app's messages for this
	resident, merged and newest first. Each row has an unread mark in text,
	a "mark as read" button, the optional readiness fields (nature, legal
	effect, deadline), the message box delivery line, "Open" for the record a
	message is about and "View task" for a task it asks for. The notice choices
	sit at the top, also when the inbox is empty.
-->
<template>
	<div class="pq-inbox-page" :class="{ 'pq-inbox-page--split': split }">
		<!-- A new message (board conduction/PtMessages "Nieuw bericht"): the
		     endpoint action the page-head button names, as a form. -->
		<form
			v-if="compose"
			class="pq-inbox-compose"
			data-testid="inbox-compose"
			novalidate
			@submit.prevent="sendCompose">
			<h2 class="utrecht-heading-3">
				{{ compose.action.label || tr('New message') }}
			</h2>
			<label class="utrecht-form-label" for="pq-inbox-compose-subject">{{
				tr('Subject')
			}}</label>
			<input
				id="pq-inbox-compose-subject"
				v-model="compose.subject"
				class="utrecht-textbox"
				type="text"
				maxlength="255"
				required
				:aria-invalid="composeInvalid('subject')"
				:aria-describedby="composeDescribedBy()"
				data-testid="inbox-compose-subject" />
			<label class="utrecht-form-label" for="pq-inbox-compose-text">{{
				tr('Your message')
			}}</label>
			<textarea
				id="pq-inbox-compose-text"
				v-model="compose.text"
				class="utrecht-textarea"
				rows="5"
				maxlength="5000"
				required
				:aria-invalid="composeInvalid('text')"
				:aria-describedby="composeDescribedBy()"
				data-testid="inbox-compose-text" />
			<p
				v-if="compose.error"
				id="pq-inbox-compose-error"
				class="utrecht-paragraph pq-inbox-compose__error"
				role="alert"
				data-testid="inbox-compose-error">
				{{ compose.error }}
			</p>
			<div class="pq-inbox-compose__actions">
				<button
					type="submit"
					class="utrecht-button utrecht-button--primary-action"
					:disabled="compose.sending"
					data-testid="inbox-compose-send">
					{{ compose.action.submitLabel || tr('Send message') }}
				</button>
				<button
					type="button"
					class="utrecht-button utrecht-button--subtle"
					@click="compose = null">
					{{ tr('Cancel') }}
				</button>
			</div>
		</form>
		<!-- One message on its own page (a-resident-opens-one-message). -->
		<MessagePage
			v-if="opened"
			:opened="opened"
			:inboxMessages="messages"
			:api="api"
			:t="t"
			:locale="locale"
			:contributions="contributions"
			:nav="nav"
			@navigate="go"
			@read="onOpenedRead"
			@titled="$emit('titled', $event)" />
		<BusyStatus v-else-if="loading" :t="tr" />
		<template v-else>
			<!-- Board kvk/PtMessages: the line under the heading, with the
			     notice choices at its end (inbox-split). -->
			<div v-if="split" class="pq-inbox-split__lead">
				<p
					v-if="splitIntro"
					class="utrecht-paragraph pq-inbox-split__intro"
					data-testid="inbox-intro">
					{{ splitIntro }}
				</p>
				<NotificationSettings
					:api="api"
					:t="tr"
					:contributions="contributions"
					:iconPath="splitConfig?.settingsIconPath || ''" />
			</div>
			<NotificationSettings
				v-else
				:api="api"
				:t="tr"
				:contributions="contributions" />
			<!-- Board conduction/PtMessagesEmpty: what the portal words for an
			     empty inbox (inbox-empty-state), else the plain line. -->
			<InboxEmptyState
				v-if="messages.length === 0 && emptyState"
				:state="emptyState"
				:portalSlug="String((portal && portal.slug) || '')"
				:mijn="emptyAsideContext"
				:locale="lang"
				@navigate="go" />
			<p v-else-if="messages.length === 0" class="utrecht-paragraph pq-empty">
				<em>{{ tr('No messages.') }}</em>
			</p>
			<div v-if="deletableIds.length > 0 && !split" class="pq-inbox__bulk">
				<label class="pq-inbox__select-all">
					<input
						type="checkbox"
						:checked="allSelected"
						data-testid="inbox-select-all"
						@change="toggleAll()" />
					{{ tr('Select all') }}
				</label>
				<button
					v-if="selected.length > 0"
					type="button"
					class="utrecht-button utrecht-button--secondary-action"
					data-testid="inbox-delete-selected"
					@click="askDelete(selectedMessages)">
					{{ tr('Delete selected ({count})', { count: selected.length }) }}
				</button>
			</div>
			<div
				v-if="confirming.length > 0"
				ref="confirm"
				class="pq-inbox__confirm"
				role="group"
				aria-labelledby="pq-inbox-confirm-question"
				tabindex="-1"
				data-testid="inbox-delete-confirm">
				<p id="pq-inbox-confirm-question" class="utrecht-paragraph">
					{{ question }}
				</p>
				<div class="pq-inbox__confirm-actions">
					<button
						type="button"
						class="utrecht-button utrecht-button--primary-action"
						:disabled="deleting"
						data-testid="inbox-delete-yes"
						@click="confirmDelete()">
						{{ tr('Yes, delete') }}
					</button>
					<button
						type="button"
						class="utrecht-button utrecht-button--secondary-action"
						:disabled="deleting"
						@click="cancelDelete()">
						{{ tr('Cancel') }}
					</button>
				</div>
			</div>
			<p class="utrecht-paragraph pq-inbox__notice" role="status">
				{{ notice }}
			</p>
			<p v-if="failed" class="utrecht-paragraph pq-inbox__failed" role="alert">
				{{ tr('Not every message could be deleted. Please try again.') }}
			</p>
			<div
				v-if="tabsOn && !split && messages.length > 0"
				class="pq-inbox__tabs"
				role="group"
				:aria-label="tr('Filter messages')">
				<button
					v-for="tab in tabs"
					:key="tab.key"
					type="button"
					class="utrecht-button utrecht-button--subtle pq-inbox__tab"
					:class="{ 'pq-inbox__tab--on': tab.key === activeTab }"
					:aria-pressed="tab.key === activeTab ? 'true' : 'false'"
					:data-testid="`inbox-tab-${tab.key}`"
					@click="activeTab = tab.key">
					{{ tabLabel(tab) }}
				</button>
				<button
					v-if="shownUnread > 0"
					type="button"
					class="utrecht-button utrecht-button--subtle"
					:disabled="markingAll"
					data-testid="inbox-mark-all-read"
					@click="markAllRead()">
					{{ tr('Mark all as read') }}
				</button>
			</div>
			<div
				v-if="split && messages.length > 0"
				class="pq-inbox-split"
				data-testid="inbox-split">
				<section
					class="pq-inbox-split__list"
					aria-labelledby="pq-inbox-split-list">
					<div
						v-if="splitListTitle"
						class="pq-inbox-split__list-head"
						data-testid="inbox-list-head">
						<h2
							id="pq-inbox-split-list"
							class="pq-inbox-split__list-title">
							{{ splitListTitle }}
						</h2>
						<span
							v-if="splitListUnread"
							class="pq-inbox-split__list-unread"
							>{{ splitListUnread }}</span
						>
					</div>
					<h2 v-else id="pq-inbox-split-list" class="sr-only">
						{{ tr('All messages') }}
					</h2>
					<label
						v-if="splitConfig.search === true"
						class="pq-inbox-split__search"
						data-testid="inbox-split-search">
						<span class="sr-only">{{ tr('Search messages') }}</span>
						<svg
							class="pq-inbox-split__search-icon"
							viewBox="0 0 24 24"
							aria-hidden="true"
							focusable="false">
							<path
								d="M9.5,3A6.5,6.5 0 0,1 16,9.5C16,11.11 15.41,12.59 14.44,13.73L14.71,14H15.5L20.5,19L19,20.5L14,15.5V14.71L13.73,14.44C12.59,15.41 11.11,16 9.5,16A6.5,6.5 0 0,1 3,9.5A6.5,6.5 0 0,1 9.5,3M9.5,5C7,5 5,7 5,9.5C5,12 7,14 9.5,14C12,14 14,12 14,9.5C14,7 12,5 9.5,5Z"
								fill="currentColor" />
						</svg>
						<input
							v-model="searchQuery"
							type="search"
							class="pq-inbox-split__search-field"
							:placeholder="tr('Search messages')" />
					</label>
					<div
						class="pq-inbox-split__tabs"
						:class="{
							'pq-inbox-split__tabs--pills':
								splitConfig.tabStyle === 'pills',
						}"
						role="tablist"
						:aria-label="tr('Filter messages')"
						@keydown="onSplitTabKey">
						<button
							v-for="tab in splitTabList"
							:id="`pq-inbox-split-tab-${tab.key}`"
							:key="tab.key"
							type="button"
							role="tab"
							class="pq-inbox-split__tab"
							:aria-selected="tab.key === activeTab ? 'true' : 'false'"
							aria-controls="pq-inbox-split-panel"
							:tabindex="tab.key === activeTab ? 0 : -1"
							:data-testid="`inbox-tab-${tab.key}`"
							@click="activeTab = tab.key">
							{{ splitTabLabel(tab) }}
							<span
								v-if="splitConfig.tabCounts !== false"
								class="pq-inbox-split__count"
								>{{ tab.count }}</span
							>
						</button>
					</div>
					<div
						id="pq-inbox-split-panel"
						role="tabpanel"
						:aria-labelledby="`pq-inbox-split-tab-${activeTab}`">
						<p
							v-if="shownMessages.length === 0"
							class="utrecht-paragraph pq-inbox-split__empty">
							{{
								searchQuery.trim() !== ''
									? tr('No messages match your search.')
									: tr('No messages.')
							}}
						</p>
						<ul v-else class="pq-inbox-split__items">
							<li
								v-for="(message, i) in shownMessages"
								:key="idOf(message, i)">
								<button
									type="button"
									class="pq-inbox-split__item"
									:class="{
										'pq-inbox-split__item--unread':
											message.read !== true,
										'pq-inbox-split__item--avatar':
											avatarOf(message) !== '',
									}"
									:aria-current="
										chosen === message ? 'true' : 'false'
									"
									data-testid="inbox-split-item"
									@click="choose(message)">
									<span
										class="pq-inbox-split__dot"
										aria-hidden="true" />
									<!-- The sender's initials (inboxSplit.itemAvatar,
									     board conduction/PtMessages): decorative,
									     the row's words name the sender. -->
									<span
										v-if="avatarOf(message) !== ''"
										class="pq-inbox-split__avatar"
										:class="`pq-inbox-split__avatar--${splitConfig.itemAvatar}`"
										aria-hidden="true"
										data-testid="inbox-split-avatar"
										>{{ avatarOf(message) }}</span
									>
									<span class="pq-inbox-split__item-text">
										<!-- Sender left, moment right, the subject under it
										     (inboxSplit.itemHead, board conduction/PtMessages). -->
										<span
											v-if="headOf(message)"
											class="pq-inbox-split__item-head"
											data-testid="inbox-split-item-head">
											<span
												class="pq-inbox-split__item-sender"
												>{{ headOf(message).sender }}</span
											>
											<span
												class="pq-inbox-split__item-moment"
												>{{ headOf(message).moment }}</span
											>
										</span>
										<span class="pq-inbox-split__item-title">
											{{ titleOf(message)
											}}<span
												v-if="message.read !== true"
												class="sr-only">
												({{ tr('New') }})</span
											>
										</span>
										<!-- The start of its text on one line
										     (inboxSplit.itemPreview, board conduction/PtMessages). -->
										<span
											v-if="previewOf(message) !== ''"
											class="pq-inbox-split__item-preview"
											data-testid="inbox-split-item-preview"
											>{{ previewOf(message) }}</span
										>
										<span class="pq-inbox-split__item-meta">
											<span>{{ itemMeta(message) }}</span>
											<span
												v-if="message.waitsForYou === true"
												class="pq-inbox-split__badge"
												data-testid="inbox-split-waits"
												>{{ tr('Waiting for you') }}</span
											>
											<svg
												v-if="
													attachments(message).length > 0
												"
												class="pq-inbox-split__clip"
												viewBox="0 0 24 24"
												role="img"
												focusable="false"
												:aria-label="tr('With attachment')">
												<path
													d="M16.5,6V17.5A4,4 0 0,1 12.5,21.5A4,4 0 0,1 8.5,17.5V5A2.5,2.5 0 0,1 11,2.5A2.5,2.5 0 0,1 13.5,5V15.5A1,1 0 0,1 12.5,16.5A1,1 0 0,1 11.5,15.5V6H10V15.5A2.5,2.5 0 0,0 12.5,18A2.5,2.5 0 0,0 15,15.5V5A4,4 0 0,0 11,1A4,4 0 0,0 7,5V17.5A5.5,5.5 0 0,0 12.5,23A5.5,5.5 0 0,0 18,17.5V6H16.5Z"
													fill="currentColor" />
											</svg>
										</span>
									</span>
								</button>
							</li>
						</ul>
					</div>
					<p
						v-if="splitListNote"
						class="utrecht-paragraph pq-inbox-split__note"
						data-testid="inbox-list-note">
						{{ splitListNote }}
					</p>
				</section>

				<article
					v-if="chosen"
					class="pq-inbox-split__open"
					aria-labelledby="pq-inbox-split-title"
					data-testid="inbox-split-open">
					<div class="pq-inbox-split__head">
						<div class="pq-inbox-split__head-text">
							<p
								v-if="
									!splitFromLine
									&& (chosen.senderRole || chosen._source?.label)
								"
								class="utrecht-paragraph pq-inbox-split__from">
								<span
									v-if="splitConfig.senderMark"
									class="pq-inbox-split__mark"
									aria-hidden="true"
									>{{ splitConfig.senderMark }}</span
								>{{ chosen.senderRole || chosen._source.label }}
							</p>
							<h2
								id="pq-inbox-split-title"
								class="pq-inbox-split__title">
								{{ chosen.subject || '' }}
							</h2>
							<!-- Who takes part in the thread, each once (inboxSplit.threadParticipants, board conduction/PtMessages). -->
							<ul
								v-if="threadParticipants.length > 0"
								class="pq-inbox-split__participants"
								:aria-label="tr('Participants')"
								data-testid="inbox-split-participants">
								<li
									v-for="name in threadParticipants"
									:key="name"
									class="pq-inbox-split__participant">
									{{ name }}
								</li>
							</ul>
							<p
								v-if="splitFromLine"
								class="utrecht-paragraph pq-inbox-split__from-line"
								data-testid="inbox-split-from-line">
								<span>{{ fromLineText(chosen) }}</span
								><template v-if="aboutOf(chosen)">
									· {{ tr('belongs to') }}
									<a
										v-if="openRouteOf(chosen)"
										class="utrecht-link"
										:href="hrefOf(openRouteOf(chosen))"
										data-testid="inbox-split-about-link"
										@click="
											onOpenClick($event, chosen.recordLink)
										"
										>{{ aboutLine(chosen) }}</a
									><span v-else>{{ aboutLine(chosen) }}</span>
								</template>
							</p>
							<p
								v-else-if="chosen.receivedAt"
								class="utrecht-paragraph pq-inbox-split__received">
								{{
									tr('Received {moment}', {
										moment: moment(chosen.receivedAt),
									})
								}}
							</p>
						</div>
						<button
							v-if="chosen._source?.archivable === true"
							type="button"
							class="utrecht-button utrecht-button--subtle pq-inbox-split__archive"
							:disabled="busyId === idOf(chosen)"
							data-testid="inbox-split-archive"
							@click="setArchived(chosen, chosen.archived !== true)">
							{{
								chosen.archived === true
									? tr('Take out of the archive')
									: tr('Archive')
							}}
						</button>
					</div>
					<div
						v-if="
							!splitFromLine
							&& (attachments(chosen).length > 0
								|| openRouteOf(chosen))
						"
						class="pq-inbox-split__actions">
						<DownloadButton
							v-if="attachments(chosen).length > 0"
							:label="tr('Download the attachment')"
							:iconPath="splitConfig.downloadIconPath || ''"
							:busy="downloadingId === attachments(chosen)[0].id"
							data-testid="inbox-split-download"
							@click="download(chosen, attachments(chosen)[0])" />
						<a
							v-if="openRouteOf(chosen)"
							class="utrecht-button-link utrecht-button-link--html-a utrecht-button-link--secondary-action"
							:href="hrefOf(openRouteOf(chosen))"
							data-testid="inbox-split-case"
							@click="onOpenClick($event, chosen.recordLink)">
							{{ tr('Go to your case') }}
						</a>
					</div>
					<dl
						v-if="!splitFromLine && aboutRows.length > 0"
						class="pq-inbox-split__meta">
						<template v-for="row in aboutRows" :key="row.key">
							<dt>{{ row.label }}</dt>
							<dd>{{ row.value }}</dd>
						</template>
					</dl>
					<!-- The whole thread, oldest first, one post per message with
					     its sender, role and moment (inboxSplit.threadPosts,
					     board conduction/PtMessages). -->
					<ol
						v-if="threadPostsOn"
						class="pq-inbox-split__posts"
						data-testid="inbox-split-posts">
						<li
							v-for="(post, i) in threadPosts"
							:key="idOf(post, i)"
							class="pq-inbox-split__said"
							:class="{
								'pq-inbox-split__said--avatar':
									avatarOf(post) !== '',
								'pq-inbox-split__said--own': isOwnPost(post),
							}"
							data-testid="inbox-split-post">
							<span
								v-if="avatarOf(post) !== ''"
								class="pq-inbox-split__avatar"
								:class="`pq-inbox-split__avatar--${splitConfig.itemAvatar}`"
								aria-hidden="true"
								>{{ avatarOf(post) }}</span
							>
							<div
								class="pq-inbox-split__body"
								:class="{
									'pq-inbox-split__body--bubble':
										splitConfig.bodyBubble === true,
								}">
								<p
									class="utrecht-paragraph pq-inbox-split__post-head"
									data-testid="inbox-split-post-head">
									<span
										><strong>{{ postHead(post).name }}</strong
										><span
											v-if="postHead(post).role !== ''"
											class="pq-inbox-split__post-role">
											{{ postHead(post).role }}</span
										></span
									><span class="pq-inbox-split__post-moment">{{
										listMoment(post.receivedAt)
									}}</span>
								</p>
								<p
									v-for="(paragraph, p) in paragraphs(post)"
									:key="p"
									class="utrecht-paragraph pq-inbox-split__paragraph">
									{{ paragraph }}
								</p>
								<!-- An earlier post's files inside its bubble (board
								     conduction/PtMessages); the opened message keeps
								     its files block under the thread. -->
								<ul
									v-if="postFiles(post).length > 0"
									class="pq-inbox-split__post-files"
									data-testid="inbox-split-post-files">
									<li
										v-for="file in postFiles(post)"
										:key="file.id">
										<button
											type="button"
											class="pq-inbox-split__post-file"
											:disabled="downloadingId === file.id"
											@click="download(post, file)">
											{{ file.name || file.id }}
										</button>
									</li>
								</ul>
								<p
									v-if="
										post !== chosen
										&& downloadFailedFor === idOf(post)
									"
									class="utrecht-paragraph"
									role="alert">
									{{ tr('The download did not work.') }}
								</p>
							</div>
						</li>
					</ol>
					<div
						v-else
						class="pq-inbox-split__said"
						:class="{
							'pq-inbox-split__said--avatar': avatarOf(chosen) !== '',
						}">
						<!-- The sender's initials beside the text (board
						     conduction/PtMessages: a hex avatar per bubble). -->
						<span
							v-if="avatarOf(chosen) !== ''"
							class="pq-inbox-split__avatar"
							:class="`pq-inbox-split__avatar--${splitConfig.itemAvatar}`"
							aria-hidden="true"
							data-testid="inbox-split-open-avatar"
							>{{ avatarOf(chosen) }}</span
						>
						<div
							class="pq-inbox-split__body"
							:class="{
								'pq-inbox-split__body--bubble':
									splitConfig.bodyBubble === true,
							}">
							<p
								v-for="(paragraph, p) in paragraphs(chosen)"
								:key="p"
								class="utrecht-paragraph pq-inbox-split__paragraph">
								{{ paragraph }}
							</p>
						</div>
					</div>
					<div
						v-if="attachments(chosen).length > 0"
						class="pq-inbox-split__files">
						<h3 class="pq-inbox-split__files-title">
							{{ tr('Attachment') }}
						</h3>
						<div
							v-for="file in attachments(chosen)"
							:key="file.id"
							class="pq-inbox-split__file">
							<span
								class="pq-inbox-split__file-mark"
								aria-hidden="true">
								<svg
									v-if="splitConfig.fileIconPath"
									viewBox="0 0 24 24"
									focusable="false"
									data-testid="inbox-split-file-icon">
									<path
										:d="splitConfig.fileIconPath"
										fill="currentColor" />
								</svg>
							</span>
							<span class="pq-inbox-split__file-text">
								<span class="pq-inbox-split__file-name">{{
									file.name || file.id
								}}</span>
								<span
									v-if="chosen.fileNote"
									class="pq-inbox-split__file-note"
									data-testid="inbox-split-file-note"
									>{{ chosen.fileNote }}</span
								>
							</span>
							<span
								class="pq-inbox-split__file-actions"
								:class="{
									'pq-inbox-split__file-actions--compact':
										splitConfig.compactFileButtons === true,
								}">
								<button
									v-if="splitConfig.openFiles === true"
									type="button"
									class="utrecht-button utrecht-button--secondary-action"
									:disabled="downloadingId === file.id"
									data-testid="inbox-split-open-file"
									@click="openFile(chosen, file)">
									{{ tr('Open') }}
								</button>
								<button
									type="button"
									class="utrecht-button utrecht-button--primary-action"
									:disabled="downloadingId === file.id"
									@click="download(chosen, file)">
									{{ tr('Download') }}
								</button>
							</span>
						</div>
						<p
							v-if="downloadFailedFor === idOf(chosen)"
							class="utrecht-paragraph"
							role="alert">
							{{ tr('The download did not work.') }}
						</p>
					</div>
					<p
						v-if="splitDetailNote"
						class="utrecht-paragraph pq-inbox-split__detail-note"
						:class="{
							'pq-inbox-split__detail-note--icon': splitDetailNoteIcon,
						}"
						data-testid="inbox-detail-note">
						<PathGlyph
							v-if="splitDetailNoteIcon"
							class="pq-inbox-split__detail-note-icon"
							data-testid="inbox-detail-note-icon"
							:d="splitDetailNoteIcon"
							fill="currentColor" />
						<span>{{ splitDetailNote }}</span>
					</p>
					<!-- The app lets the resident answer this message, in the
					     open message itself (board frankendesk/PtMessages). -->
					<InboxReply
						v-if="splitConfig.reply === true && replyOf(chosen) && api"
						:key="`split-reply-${idOf(chosen)}`"
						:message="chosen"
						:reply="replyOf(chosen)"
						:api="api"
						:locale="lang"
						inline
						compact
						:idBase="`pq-inbox-split-reply-${idOf(chosen)}`" />
					<div
						v-if="splitConfig.endActions !== false"
						class="pq-inbox-split__actions pq-inbox-split__actions--end">
						<DownloadButton
							v-if="
								splitConfig.downloadAtEnd === true
								&& attachments(chosen).length > 0
							"
							:label="tr('Download the attachment')"
							:iconPath="splitConfig.downloadIconPath || ''"
							:busy="downloadingId === attachments(chosen)[0].id"
							data-testid="inbox-split-download-end"
							@click="download(chosen, attachments(chosen)[0])" />
						<button
							v-if="
								splitConfig.markUnread === true
								&& chosen.read === true
							"
							type="button"
							class="utrecht-button utrecht-button--secondary-action"
							:disabled="busyId === idOf(chosen)"
							data-testid="inbox-split-unread"
							@click="markUnread(chosen)">
							{{ tr('Mark as unread') }}
						</button>
						<button
							v-else
							type="button"
							class="utrecht-button utrecht-button--secondary-action"
							:disabled="
								chosen.read === true || busyId === idOf(chosen)
							"
							data-testid="inbox-split-read"
							@click="markRead(chosen)">
							{{
								chosen.read === true
									? tr('Read')
									: tr('Mark as read')
							}}
						</button>
					</div>
				</article>
			</div>
			<ul v-if="messages.length > 0 && !split" class="pq-inbox">
				<li
					v-for="(message, i) in shownMessages"
					:key="idOf(message, i)"
					class="pq-inbox-row"
					:class="{ 'pq-inbox-row--unread': message.read !== true }">
					<div class="pq-inbox-row__header">
						<label
							v-if="deletable(message)"
							class="pq-inbox-row__select">
							<input
								type="checkbox"
								:checked="selected.includes(idOf(message, i))"
								@change="toggleSelected(idOf(message, i))" />
							{{ tr('Select') }}
							<span class="sr-only">{{ message.subject || '' }}</span>
						</label>
						<strong
							v-if="message.read !== true"
							class="pq-inbox-row__unread">
							{{ tr('New') }}
						</strong>
						<a
							v-if="messageRouteOf(message)"
							class="utrecht-link pq-inbox-row__subject"
							:href="hrefOf(messageRouteOf(message))"
							data-testid="inbox-row-title"
							@click="followSameSite($event, messageRouteOf(message))"
							>{{ message.subject || '' }}</a
						>
						<span v-else class="pq-inbox-row__subject">{{
							message.subject || ''
						}}</span>
						<span
							v-if="message._source?.label"
							class="pq-inbox-row__source">
							{{ message._source.label }}
						</span>
						<span class="pq-inbox-row__date">
							{{ moment(message.receivedAt) }}
						</span>
					</div>
					<p
						v-if="message.senderRole && !fromLine"
						class="utrecht-paragraph pq-inbox-row__role"
						data-testid="inbox-row-role">
						{{ message.senderRole }}
					</p>
					<p
						v-if="message.about && !fromLine"
						class="utrecht-paragraph pq-inbox-row__about"
						data-testid="inbox-row-about">
						<a
							v-if="aboutHref(message)"
							:href="aboutHref(message)"
							@click="onAboutClick($event, message)"
							>{{ tr('About: {value}', { value: message.about }) }}</a
						>
						<template v-else>
							{{ tr('About: {value}', { value: message.about }) }}
						</template>
					</p>

					<TranslatedText
						v-if="shownBody(message)"
						:id="idOf(message, i)"
						:text="shownBody(message)"
						:translation="shownTranslation(message)"
						:partsOf="partsOf"
						:t="tr"
						:locale="lang"
						bodyClass="utrecht-paragraph pq-inbox-row__body"
						@navigate="go" />
					<!-- The portal draws sender and record as one line under the
					     text (inboxFromLine, board warmtepompacademie/Berichten). -->
					<p
						v-if="fromLine && fromLineOf(message)"
						class="utrecht-paragraph pq-inbox-row__from"
						data-testid="inbox-row-from">
						{{ fromLineOf(message).before
						}}<a
							v-if="fromLineOf(message).record && aboutHref(message)"
							:href="aboutHref(message)"
							@click="onAboutClick($event, message)"
							>{{ fromLineOf(message).record }}</a
						><template v-else>{{ fromLineOf(message).record }}</template
						>{{ fromLineOf(message).after }}
					</p>

					<dl v-if="readiness(message)" class="pq-inbox-row__meta">
						<div v-if="message.nature">
							<dt>{{ tr('Nature') }}</dt>
							<dd>{{ message.nature }}</dd>
						</div>
						<div v-if="message.rechtsgevolg">
							<dt>{{ tr('Legal effect') }}</dt>
							<dd>{{ message.rechtsgevolg }}</dd>
						</div>
						<div v-if="message.term">
							<dt>{{ tr('Deadline') }}</dt>
							<dd>{{ dateTime(message.term) }}</dd>
						</div>
					</dl>

					<div
						v-if="attachments(message).length > 0"
						class="pq-inbox-row__files"
						data-testid="inbox-row-files">
						<p
							:id="`pq-inbox-files-${idOf(message, i)}`"
							class="utrecht-paragraph pq-inbox-row__files-title">
							{{ tr('Attachments') }}
						</p>
						<ul
							class="pq-inbox-row__file-list"
							:aria-labelledby="`pq-inbox-files-${idOf(message, i)}`">
							<li v-for="file in attachments(message)" :key="file.id">
								<button
									type="button"
									class="utrecht-button utrecht-button--subtle"
									:disabled="downloadingId === file.id"
									data-testid="inbox-row-download"
									@click="download(message, file)">
									{{ file.name || file.id }}
								</button>
							</li>
						</ul>
						<p
							v-if="downloadFailedFor === idOf(message, i)"
							class="utrecht-paragraph pq-inbox-row__download-error"
							role="alert">
							{{ tr('The download did not work.') }}
						</p>
					</div>

					<!-- A submission receipt offers its answers as a PDF (REQ-CRG-005). -->
					<div
						v-if="receiptPdf(message)"
						class="pq-inbox-row__receipt-pdf">
						<button
							type="button"
							class="utrecht-button utrecht-button--subtle"
							:disabled="downloadingId === receiptPdf(message).id"
							data-testid="inbox-row-receipt-pdf"
							@click="downloadReceipt(message)">
							{{ tr('Download as PDF') }}
						</button>
						<p
							v-if="downloadFailedFor === idOf(message, i)"
							class="utrecht-paragraph pq-inbox-row__download-error"
							role="alert">
							{{ tr('The download did not work.') }}
						</p>
					</div>

					<!-- The message asks something the app's own form answers, in
					     place (a-message-carries-its-answer-form): the times of a
					     mentor talk inside its invitation. -->
					<div
						v-if="formOf(message) && api"
						class="pq-inbox-row__form"
						data-testid="inbox-row-form">
						<SchemaForm
							:action="formOf(message).action"
							:api="api"
							:t="t"
							:app="formOf(message).app"
							@submitted="onFormSent(message)" />
					</div>

					<p
						v-if="delivery(message)"
						class="utrecht-paragraph pq-inbox-row__delivery">
						{{ delivery(message) }}
					</p>

					<!-- The sender asked to see when this opens; the resident is told
					     before they open it (inbox-read-receipt-on-request). -->
					<p
						v-if="message.readReceiptRequested === true"
						class="utrecht-paragraph pq-inbox-row__receipt"
						data-testid="inbox-row-receipt-notice">
						{{ tr('Read receipt requested') }}
					</p>

					<div class="pq-inbox-row__actions">
						<!-- A real link (a new tab, a bookmark); a plain click keeps
						     the record for the page it opens, as an e-mail link does. -->
						<a
							v-if="openRouteOf(message)"
							class="utrecht-button-link utrecht-button-link--html-a utrecht-button-link--secondary-action"
							:href="hrefOf(openRouteOf(message))"
							data-testid="inbox-row-open"
							@click="onOpenClick($event, message.recordLink)">
							{{ tr('Open') }}
						</a>
						<a
							v-if="actionOf(message, origin) && !formOf(message)"
							class="utrecht-button-link utrecht-button-link--html-a utrecht-button-link--primary-action"
							:href="actionHref(message)"
							data-testid="inbox-row-action"
							@click="onActionClick($event, message)">
							{{ actionOf(message, origin).label }}
						</a>
						<button
							v-if="message.taskUuid"
							type="button"
							class="utrecht-button utrecht-button--secondary-action"
							@click="openTask(message.taskUuid)">
							{{ tr('View task') }}
						</button>
						<button
							type="button"
							class="utrecht-button utrecht-button--subtle"
							:disabled="
								message.read === true || busyId === idOf(message, i)
							"
							@click="markRead(message)">
							{{
								message.read === true
									? tr('Read')
									: tr('Mark as read')
							}}
						</button>
						<button
							v-if="deletable(message)"
							type="button"
							class="utrecht-button utrecht-button--subtle"
							data-testid="inbox-delete"
							:disabled="deleting"
							@click="askDelete([message])">
							{{ tr('Delete') }}
						</button>
					</div>

					<!-- The app lets the resident answer this message
					     (inbox-reply-with-attachments). -->
					<InboxReply
						v-if="replyOf(message) && api"
						:message="message"
						:reply="replyOf(message)"
						:api="api"
						:locale="lang"
						:idBase="`pq-inbox-reply-${idOf(message, i)}`" />
				</li>
			</ul>
		</template>
	</div>
</template>

<script>
import { defineAsyncComponent } from 'vue'
import BusyStatus from '../../components/inbox/BusyStatus.vue'
import DownloadButton from '../../components/inbox/DownloadButton.vue'
import InboxEmptyState from '../../components/inbox/InboxEmptyState.vue'
import NotificationSettings from '../../components/inbox/NotificationSettings.vue'
import TranslatedText from '../../components/inbox/TranslatedText.vue'
import PathGlyph from '../../components/PathGlyph.vue'
import { unreadIn } from '../../../shared/inboxUnread.js'
import { deliveryLine } from '../../../shared/messageBox.js'
import { inboxEmptyStateFor } from '../../components/inbox/emptyState.js'
import { siteHref } from '../../components/mijn/siteHref.js'
import { takePlainClick } from '../../lib/plainClick.js'
import {
	composeDraft,
	endpointActionOf,
	fieldInvalid,
	forwardDraft,
	missingField,
} from './compose.js'
import {
	aboutOf,
	actionOf,
	archiveCall,
	attachmentsOf,
	bodyParts,
	bodyWithoutOpenLink,
	canDelete,
	conversationsOf,
	detailRowsOf,
	downloadCollection,
	formActionOf,
	formatDateTime,
	formatListMoment,
	formatMessageMoment,
	hasReadiness,
	inboxTabs,
	keepRecordToOpen,
	keepTaskToOpen,
	listHead,
	listPreview,
	markedRead,
	markedUnread,
	messagesMatching,
	messagesOnTab,
	openBeside,
	openingOf,
	paragraphsOf,
	postHeadOf,
	receiptPdfOf,
	recordRoute,
	rowId,
	senderInitials,
	senderRecordLine,
	sessionStore,
	splitTabs,
	TASKS_ROUTE,
	threadParticipantsOf,
	threadPostsOf,
	withArchived,
	withCounts,
	withoutMessages,
} from './inbox.js'
import { messageOfRoute, messageRoute } from './message.js'
import { PAGE_EMITS, PAGE_PROPS } from './pageProps.js'
import { pageLocale, withStrings } from './translate.js'

// "Open" is a button link; without this stylesheet its classes name
// nothing and the browser draws its own blue link.
import '@utrecht/button-link-css/dist/index.css'

/**
 * The page's origin, or '' where there is no window (a render in node).
 *
 * @return {string} The origin.
 */
function pageOrigin() {
	try {
		return typeof window !== 'undefined' ? window.location.origin : ''
	} catch {
		return ''
	}
}

/**
 * @spec openspec/specs/site-portal-parity/spec.md#requirement-the-inbox-must-merge-every-apps-messages-req-srp-030
 */
/**
 * The contributions as a list, whether the aggregate or the list is given.
 *
 * @param {object|Array<object>|null} all The contributions aggregate or list.
 * @return {Array<object>} The contributions.
 */
function contributionList(all) {
	if (Array.isArray(all)) {
		return all
	}
	return all?.contributions || []
}

/**
 * The page's starting state; data() copies it, so no two pages share a list.
 */
const INBOX_STATE = {
	loading: true,
	searchQuery: '',
	messages: [],
	busyId: null,
	downloadingId: null,
	downloadFailedFor: null,
	selected: [],
	confirming: [],
	deleting: false,
	notice: '',
	failed: false,
	activeTab: 'all',
	markingAll: false,
	lastUnread: null,
	chosenId: null,
}

// The word a fixed split-inbox tab carries when the portal names none.
const SPLIT_TAB_WORDS = {
	unread: 'New',
	files: 'With attachment',
	archived: 'Archived',
}

export default {
	name: 'InboxPage',

	components: {
		PathGlyph,
		BusyStatus,
		DownloadButton,
		InboxEmptyState,
		MessagePage: defineAsyncComponent(() => import('./MessagePage.vue')),
		// On demand: only a message that can be answered needs the form.
		InboxReply: defineAsyncComponent(
			() => import('../../components/inbox/InboxReply.vue'),
		),

		NotificationSettings,
		// On demand: only a message that carries its app's form needs it.
		SchemaForm: defineAsyncComponent(
			() => import('../../components/c/SchemaForm.vue'),
		),

		TranslatedText,
	},

	props: {
		...PAGE_PROPS,
		/** The route on screen: a message route opens that message's page. */
		currentRoute: { type: String, default: '' },
	},

	emits: PAGE_EMITS,

	data() {
		return { ...structuredClone(INBOX_STATE), compose: null }
	},

	computed: {
		/**
		 * @return {string} This page's origin, to tell links into the site from others.
		 * @spec openspec/changes/archive/2026-12-26-inbox-split-search/tasks.md#t2
		 */
		origin() {
			return pageOrigin()
		},

		/**
		 * The message the route opens, or null on the list.
		 *
		 * @return {{source: string, id: string}|null}
		 * @spec openspec/changes/archive/2026-12-02-a-resident-opens-one-message/tasks.md#T05
		 */
		opened() {
			return messageOfRoute(this.currentRoute)
		},

		/**
		 * @return {string} `nl` or `en`.
		 * @spec openspec/specs/site-portal-parity/spec.md#requirement-the-inbox-must-merge-every-apps-messages-req-srp-030
		 */
		lang() {
			return pageLocale(this.locale)
		},

		/**
		 * @return {(key: string, vars?: object) => string} The translator.
		 * @spec openspec/specs/site-portal-parity/spec.md#requirement-the-inbox-must-merge-every-apps-messages-req-srp-030
		 */
		tr() {
			return withStrings(this.t, this.lang)
		},

		/**
		 * @return {boolean} Whether the portal draws sender and record as one line under the text (`inboxFromLine`).
		 * @spec openspec/specs/portal-notifications-and-preferences/spec.md#requirement-a-portal-may-draw-a-messages-sender-and-record-on-one-line
		 */
		fromLine() {
			return this.portal?.inboxFromLine === true
		},

		/**
		 * The unread count, always from the rows on screen. The page used to
		 * start from the sign-in count (`contributions.unreadCount`) and count
		 * down from it; a page that mounted again after a read, before the
		 * shell reloaded the contributions, counted down from that old number.
		 *
		 * @return {number} How many of the loaded rows are unread.
		 * @spec openspec/specs/portal-notifications-and-preferences/spec.md#requirement-the-inbox-badge-counts-the-unread-messages-the-inbox-shows-req-nap-011
		 */
		unread() {
			return unreadIn(this.messages)
		},

		/**
		 * @return {boolean} Whether the inbox page declares tabs (`entry.tabs`) or the portal asks for them (`inboxTabs`).
		 * @spec openspec/changes/archive/2026-12-02-a-message-names-its-record-and-links-its-action/tasks.md#task-2
		 * @spec openspec/specs/portal-notifications-and-preferences/spec.md#requirement-the-inbox-may-be-filtered-by-tabs-and-marked-read-at-once
		 */
		tabsOn() {
			return (
				Boolean(this.entry?.tabs)
				|| this.portal?.inboxTabs === true
				|| this.split
			)
		},

		/**
		 * @return {object|null} The portal's `inboxSplit`, or null for the list of cards.
		 * @spec openspec/changes/archive/2026-12-06-inbox-split/tasks.md#t2
		 */
		splitConfig() {
			const split = this.portal?.inboxSplit
			return split && typeof split === 'object' ? split : null
		},

		/**
		 * @return {object|null} What the inbox shows while empty, in the page language (board conduction/PtMessagesEmpty).
		 * @spec openspec/specs/portal-notifications-and-preferences/spec.md#requirement-a-portal-may-word-what-an-empty-inbox-shows
		 */
		emptyState() {
			return inboxEmptyStateFor(this.splitConfig?.empty, this.lang)
		},

		/**
		 * @return {boolean} Whether the inbox is a list beside the open message (board kvk/PtMessages).
		 * @spec openspec/changes/archive/2026-12-06-inbox-split/tasks.md#t2
		 */
		split() {
			return this.splitConfig !== null
		},

		/**
		 * The signed-in context the empty inbox's side widget reads through, or
		 * null without a session.
		 *
		 * @return {object|null} `{api, contributions, nav, t, locale}`.
		 * @spec openspec/specs/portal-notifications-and-preferences/spec.md#requirement-the-empty-inbox-may-place-a-live-widget-beside-it
		 */
		emptyAsideContext() {
			if (!this.session || !this.emptyState?.aside) {
				return null
			}
			return {
				api: this.api,
				contributions: contributionList(this.contributions),
				nav: this.nav,
				t: this.t,
				locale: this.lang,
			}
		},

		/**
		 * @return {Array<object>} All, new and with attachment, with their counts.
		 * @spec openspec/changes/archive/2026-12-06-inbox-split/tasks.md#t2
		 */
		splitTabList() {
			return splitTabs(this.conversations, this.splitConfig)
		},

		/**
		 * @return {boolean} Whether the open message heads with one line: sender, moment and the record it belongs to (board frankendesk/PtMessages).
		 * @spec openspec/changes/archive/2026-12-10-inbox-split-record-filters/tasks.md#t2
		 */
		splitFromLine() {
			return this.splitConfig?.fromLine === true
		},

		/**
		 * @return {string} The list's own heading, with the counts filled in, or ''.
		 * @spec openspec/changes/archive/2026-12-10-inbox-split-record-filters/tasks.md#t2
		 */
		splitListTitle() {
			return withCounts(this.splitText('listTitle'), this.splitCounts)
		},

		/**
		 * @return {string} The unread count beside the list's heading, or ''.
		 * @spec openspec/changes/archive/2026-12-10-inbox-split-record-filters/tasks.md#t2
		 */
		splitListUnread() {
			return withCounts(this.splitText('listUnread'), this.splitCounts)
		},

		/**
		 * @return {{count: number, unread: number}} The numbers the split inbox's texts take.
		 * @spec openspec/changes/archive/2026-12-10-inbox-split-record-filters/tasks.md#t2
		 */
		splitCounts() {
			return {
				count: this.conversations.length,
				unread: unreadIn(this.conversations),
			}
		},

		/**
		 * @return {object|null} The message open beside the list.
		 * @spec openspec/changes/archive/2026-12-06-inbox-split/tasks.md#t2
		 */
		chosen() {
			return openBeside(this.shownMessages, this.chosenId)
		},

		/**
		 * @return {string} The id of the open message, '' with none: what
		 *                  readOnOpen watches, so a change of its read state
		 *                  alone never counts as opening it again.
		 * @spec openspec/specs/portal-notifications-and-preferences/spec.md#requirement-the-message-a-split-inbox-opens-by-itself-may-count-as-read
		 */
		openId() {
			return this.chosen ? String(rowId(this.chosen) || '') : ''
		},

		/**
		 * @return {string} The open message's id while the portal says the
		 *                  split inbox reads what it opens, '' otherwise: so
		 *                  the portal's settings arriving after the messages
		 *                  still mark the open one read.
		 * @spec openspec/changes/archive/2026-12-06-inbox-message-details/specs/portal-notifications-and-preferences/spec.md#requirement-the-open-message-is-read-whichever-arrives-first
		 */
		readOnOpenId() {
			return this.splitConfig?.readOnOpen === true ? this.openId : ''
		},

		/**
		 * @return {string} The line under the heading, with the counts filled in.
		 * @spec openspec/changes/archive/2026-12-06-inbox-split/tasks.md#t2
		 */
		splitIntro() {
			return withCounts(this.splitText('intro'), {
				count: this.conversations.length,
				unread: unreadIn(this.conversations),
			})
		},

		/**
		 * @return {string} The line under the list.
		 * @spec openspec/changes/archive/2026-12-06-inbox-split/tasks.md#t2
		 */
		splitListNote() {
			return this.splitText('listNote')
		},

		/**
		 * @return {string} The note in the open message.
		 * @spec openspec/changes/archive/2026-12-06-inbox-split/tasks.md#t2
		 */
		splitDetailNote() {
			return this.splitText('detailNote')
		},

		/**
		 * The mark before the note in the open message: an SVG path on a
		 * 24 px grid the portal declares as `inboxSplit.detailNoteIconPath`
		 * (board kvk/PtMessages: a shield). '' draws the note without one.
		 *
		 * @return {string} The path, or ''.
		 * @spec openspec/specs/portal-notifications-and-preferences/spec.md#requirement-a-portal-may-put-a-mark-before-the-note-in-the-open-message
		 */
		splitDetailNoteIcon() {
			const path = this.splitConfig?.detailNoteIconPath
			return typeof path === 'string' ? path.trim() : ''
		},

		/**
		 * @return {Array<{key: string, label: string, value: string}>} What the open message is about, who sent it, what came with it.
		 * @spec openspec/changes/archive/2026-12-06-inbox-split/tasks.md#t2
		 */
		aboutRows() {
			const message = this.chosen
			if (!message) {
				return []
			}
			const rows = []
			if (message.about) {
				rows.push({
					key: 'about',
					label: this.tr('About'),
					value: message.about,
				})
			}
			if (message.senderRole) {
				rows.push({
					key: 'sender',
					label: this.tr('Sender'),
					value: message.senderRole,
				})
			}
			const files = attachmentsOf(message)
			if (files.length > 0) {
				rows.push({
					key: 'files',
					label: this.tr('Attachment'),
					value: files.map((f) => f.name || String(f.id)).join(', '),
				})
			}
			// inbox-message-details: the sender's own facts, label and value.
			return rows.concat(detailRowsOf(message))
		},

		/**
		 * @return {Array<object>} The tabs: all, unread, one per tab value.
		 * @spec openspec/changes/archive/2026-12-02-a-message-names-its-record-and-links-its-action/tasks.md#task-2
		 */
		tabs() {
			return inboxTabs(this.conversations)
		},

		/**
		 * @return {Array<object>} The open conversation's posts, oldest first.
		 * @spec openspec/changes/inbox-thread-posts/tasks.md#t2
		 */
		threadPosts() {
			return threadPostsOf(this.messages, this.chosen)
		},

		/**
		 * @return {boolean} Whether the open message shows its whole thread
		 *                   (inboxSplit.threadPosts and more than one post).
		 * @spec openspec/changes/inbox-thread-posts/tasks.md#t2
		 */
		threadPostsOn() {
			return (
				this.splitConfig?.threadPosts === true && this.threadPosts.length > 1
			)
		},

		/**
		 * @return {Array<string>} The names of the chips under the open
		 *                         conversation's title (inboxSplit
		 *                         .threadParticipants), empty when off.
		 * @spec openspec/changes/inbox-thread-participants/tasks.md#t2
		 */
		threadParticipants() {
			if (this.splitConfig?.threadParticipants !== true) {
				return []
			}
			return threadParticipantsOf(this.threadPosts)
		},

		/**
		 * @return {Array<object>} Each conversation once, by its newest message.
		 * @spec openspec/changes/archive/2026-12-05-an-inbox-shows-a-conversation-once/tasks.md#task-2
		 */
		conversations() {
			return conversationsOf(this.messages)
		},

		/**
		 * @return {Array<object>} The messages on the active tab, or all without tabs.
		 * @spec openspec/changes/archive/2026-12-02-a-message-names-its-record-and-links-its-action/tasks.md#task-2
		 */
		shownMessages() {
			const onTab = this.tabsOn
				? messagesOnTab(this.conversations, this.activeTab)
				: this.conversations
			return this.split && this.splitConfig?.search === true
				? messagesMatching(onTab, this.searchQuery)
				: onTab
		},

		/**
		 * @return {number} How many of the shown messages are unread.
		 * @spec openspec/changes/archive/2026-12-02-a-message-names-its-record-and-links-its-action/tasks.md#task-2
		 */
		shownUnread() {
			return unreadIn(this.shownMessages)
		},

		/**
		 * @return {Array<string>} The ids of the rows the resident may delete.
		 * @spec openspec/specs/portal-notifications-and-preferences/spec.md#requirement-a-resident-can-delete-their-own-inbox-messages
		 */
		deletableIds() {
			return this.messages.filter(canDelete).map((m) => rowId(m))
		},

		/**
		 * @return {boolean} Whether every deletable row is chosen.
		 * @spec openspec/specs/portal-notifications-and-preferences/spec.md#requirement-a-resident-can-delete-their-own-inbox-messages
		 */
		allSelected() {
			return (
				this.deletableIds.length > 0
				&& this.deletableIds.every((id) => this.selected.includes(id))
			)
		},

		/**
		 * @return {Array<object>} The chosen messages.
		 * @spec openspec/specs/portal-notifications-and-preferences/spec.md#requirement-a-resident-can-delete-their-own-inbox-messages
		 */
		selectedMessages() {
			return this.messages.filter((m) => this.selected.includes(rowId(m)))
		},

		/**
		 * @return {string} The question before a delete, singular or plural.
		 * @spec openspec/specs/portal-notifications-and-preferences/spec.md#requirement-a-resident-can-delete-their-own-inbox-messages
		 */
		question() {
			return this.confirming.length === 1
				? this.tr('Delete this message? You cannot undo this.')
				: this.tr('Delete {count} messages? You cannot undo this.', {
						count: this.confirming.length,
					})
		},
	},

	watch: {
		/**
		 * With `inboxSplit.readOnOpen`, the message the split inbox opens by
		 * itself counts as read, as one the resident chooses does.
		 *
		 * @param {string} id The open message's id.
		 * @return {void}
		 * @spec openspec/specs/portal-notifications-and-preferences/spec.md#requirement-the-message-a-split-inbox-opens-by-itself-may-count-as-read
		 */
		readOnOpenId(id) {
			if (id !== '' && this.chosen?.read !== true) {
				// Keep this message open once it is read: without the pin the
				// split opens the next unread one by itself and reads that too,
				// until nothing is left unread (inbox-split-record-filters).
				this.chosenId = rowId(this.chosen)
				this.markRead(this.chosen)
			}
		},

		/**
		 * Back on the list from a message page opened cold: read the list now.
		 *
		 * @param {object|null} opened The message the route opens.
		 * @return {void}
		 * @spec openspec/changes/inbox-new-message/tasks.md#task-1
		 */
		opened(opened) {
			// One task at a time: opening a message closes a new message.
			if (opened) {
				this.compose = null
			}
			if (!opened && this.loading) {
				this.load()
			}
		},
	},

	created() {
		// A message page reads its one message; the list waits until it shows.
		if (!this.opened) {
			this.load()
		}
	},

	methods: {
		/**
		 * A page-head button opens the call to action it names
		 * (AccountArea.openHeadAction): here a new message, when the
		 * contributions declare it as an endpoint action.
		 *
		 * @param {string} action The action id.
		 * @return {void}
		 * @spec openspec/changes/inbox-new-message/tasks.md#task-1
		 */
		openFromAction(action) {
			const found = endpointActionOf(this.contributions, action)
			if (!found) {
				return
			}
			this.notice = ''
			this.compose = composeDraft(found)
			this.$nextTick(() => {
				document.getElementById('pq-inbox-compose-subject')?.focus()
			})
		},

		/**
		 * @param {string} field `subject` or `text`.
		 * @return {string|null} `true` when the last send failed and this field is empty, else null (no attribute).
		 * @spec openspec/changes/inbox-new-message/tasks.md#task-1
		 */
		composeInvalid(field) {
			return fieldInvalid(this.compose, field) ? 'true' : null
		},

		/**
		 * @return {string|null} The id of the error line while it shows, else null (no attribute).
		 * @spec openspec/changes/inbox-new-message/tasks.md#task-1
		 */
		composeDescribedBy() {
			return this.compose?.error ? 'pq-inbox-compose-error' : null
		},

		/**
		 * Send the new message through portaliq's endpoint forward, then
		 * reload the inbox so the conversation shows.
		 *
		 * @return {Promise<void>}
		 * @spec openspec/changes/inbox-new-message/tasks.md#task-1
		 */
		async sendCompose() {
			if (!this.canSendCompose()) {
				return
			}
			const compose = this.compose
			compose.error =
				missingField(compose) === ''
					? ''
					: this.tr('Fill in a subject and a message.')
			if (compose.error === '') {
				await this.forwardCompose(compose)
			}
		},

		/**
		 * @return {boolean} Whether a new message is open, not on its way yet, and can be forwarded.
		 * @spec openspec/changes/inbox-new-message/tasks.md#task-1
		 */
		canSendCompose() {
			return Boolean(
				this.compose && !this.compose.sending && this.api?.forwardAction,
			)
		},

		/**
		 * Forward a filled-in new message; on success say so in the page's
		 * status line and reload the inbox, else say it could not be sent.
		 *
		 * @param {object} compose The open new message.
		 * @return {Promise<void>}
		 * @spec openspec/changes/inbox-new-message/tasks.md#task-1
		 */
		async forwardCompose(compose) {
			compose.sending = true
			const result = await forwardDraft(this.api, compose)
			compose.sending = false
			if (!result?.ok) {
				compose.error = this.tr('Your message could not be sent. Try again.')
				return
			}
			this.notice =
				compose.action.successMessage
				|| this.tr('Your message has been sent.')
			this.compose = null
			await this.load()
		},

		/**
		 * The portal's own name for a fixed tab (`tabNames`, per language in
		 * `tabNamesByLanguage`), or ''.
		 *
		 * @param {string} kind all, unread or files.
		 * @return {string} The name, or ''.
		 * @spec openspec/changes/archive/2026-12-10-inbox-split-record-filters/tasks.md#t2
		 */
		splitTabName(kind) {
			const config = this.splitConfig || {}
			const own = config.tabNamesByLanguage?.[this.lang]?.[kind]
			if (typeof own === 'string' && own !== '') {
				return own
			}
			const name = config.tabNames?.[kind]
			return typeof name === 'string' ? name : ''
		},

		/**
		 * The open message's line: from whom and when (board frankendesk/PtMessages).
		 *
		 * @param {object} message The message.
		 * @return {string} 'Van Team Bevolkingsregister · vandaag 10:12'.
		 * @spec openspec/changes/archive/2026-12-10-inbox-split-record-filters/tasks.md#t2
		 */
		fromLineText(message) {
			const sender = message.senderRole || message._source?.label || ''
			return [
				sender !== '' ? this.tr('From {sender}', { sender }) : '',
				this.listMoment(message.receivedAt),
			]
				.filter((part) => typeof part === 'string' && part !== '')
				.join(' · ')
		},

		/**
		 * The record the open message belongs to, with the record's own
		 * title when the message names one (`aboutTitle`).
		 *
		 * @param {object} message The message.
		 * @return {string} 'LM-2026-00871, Verhuizing doorgeven'.
		 * @spec openspec/changes/archive/2026-12-10-inbox-split-record-filters/tasks.md#t2
		 */
		aboutLine(message) {
			const title =
				typeof message.aboutTitle === 'string'
					? message.aboutTitle.trim()
					: ''
			return [aboutOf(message), title].filter((part) => part !== '').join(', ')
		},

		aboutOf,

		/**
		 * One of the portal's split texts in the page language.
		 *
		 * @param {string} key `intro`, `listNote`, `detailNote`, `listTitle` or `listUnread`.
		 * @return {string} The text, or ''.
		 * @spec openspec/changes/archive/2026-12-06-inbox-split/tasks.md#t2
		 */
		splitText(key) {
			const config = this.splitConfig || {}
			const own = config[`${key}s`]?.[this.lang]
			return typeof own === 'string' && own !== ''
				? own
				: String(config[key] || '')
		},

		/**
		 * Open a message beside the list; an unread one is read from then on.
		 *
		 * @param {object} message The message.
		 * @return {void}
		 * @spec openspec/changes/archive/2026-12-06-inbox-split/tasks.md#t2
		 */
		choose(message) {
			this.chosenId = rowId(message)
			if (message.read !== true) {
				this.markRead(message)
			}
		},

		/**
		 * @param {{kind: string}} tab A split tab.
		 * @return {string} Its name.
		 * @spec openspec/changes/archive/2026-12-06-inbox-split/tasks.md#t2
		 */
		splitTabLabel(tab) {
			if (tab.kind === 'record') {
				return tab.value
			}
			const named = this.splitTabName(tab.kind)
			if (named !== '') {
				return named
			}
			return this.tr(SPLIT_TAB_WORDS[tab.kind] || 'All')
		},

		/**
		 * The initials before a listed message when the portal draws them
		 * (inboxSplit.itemAvatar round or hex), else ''.
		 *
		 * @param {object} message The message.
		 * @return {string} The sender's initials, or ''.
		 * @spec openspec/changes/archive/2026-12-26-inbox-split-avatars/tasks.md#t2
		 */
		avatarOf(message) {
			return ['round', 'hex'].includes(this.splitConfig?.itemAvatar)
				? senderInitials(message?.senderRole || message?._source?.label)
				: ''
		},

		/**
		 * The head line of a listed message when the portal draws one
		 * (inboxSplit.itemHead "sender"): its sender and when it came in.
		 *
		 * @param {object} message The message.
		 * @return {{sender: string, moment: string}|null} The head, or null.
		 * @spec openspec/changes/archive/2026-12-26-inbox-split-item-head/tasks.md#t2
		 */
		headOf(message) {
			return this.splitConfig?.itemHead === 'sender'
				? listHead(message, this.listMoment(message?.receivedAt))
				: null
		},

		/**
		 * The preview line under a listed message when the portal draws one
		 * (inboxSplit.itemPreview): the start of its shown text, else ''.
		 *
		 * @param {object} message The message.
		 * @return {string} The preview.
		 * @spec openspec/changes/inbox-split-item-preview/tasks.md#t2
		 */
		previewOf(message) {
			return this.splitConfig?.itemPreview === true
				? listPreview(this.shownBody(this.headMessageOf(message)))
				: ''
		},

		/**
		 * The message a listed conversation is named after: its opening one
		 * when the portal asks for that (inboxSplit.threadTitle), else the
		 * listed (newest) message itself.
		 *
		 * @param {object} message The listed message.
		 * @return {object} The message whose subject and preview the row shows.
		 * @spec openspec/changes/inbox-thread-title/tasks.md#t2
		 */
		headMessageOf(message) {
			return this.splitConfig?.threadTitle === true
				? openingOf(this.messages, message) || message
				: message
		},

		/**
		 * The bold name and the role of one post in the open thread.
		 *
		 * @param {object} message A post.
		 * @return {{name: string, role: string}} Its head.
		 * @spec openspec/changes/inbox-thread-posts/tasks.md#t2
		 */
		postHead(message) {
			return postHeadOf(message)
		},

		/**
		 * The files a post in the open thread carries inside its bubble: an
		 * earlier post's attachments; none for the opened message, whose files
		 * stand in the block under the thread.
		 *
		 * @param {object} message A post.
		 * @return {Array<object>} Its files.
		 * @spec openspec/changes/inbox-post-files/tasks.md#t1
		 */
		postFiles(message) {
			return message === this.chosen ? [] : this.attachments(message)
		},

		/**
		 * Whether a post in the open thread is the client's own: its app says
		 * the message came in from the client (`direction` inbound).
		 *
		 * @param {object} message A post.
		 * @return {boolean} True for the client's own post.
		 * @spec openspec/specs/portal-notifications-and-preferences/spec.md#requirement-the-open-thread-draws-the-clients-own-posts-apart
		 */
		isOwnPost(message) {
			return message?.direction === 'inbound'
		},

		/**
		 * The subject a listed conversation shows (inboxSplit.threadTitle:
		 * the opening message's, falling back to the listed one's).
		 *
		 * @param {object} message The listed message.
		 * @return {string} The subject.
		 * @spec openspec/changes/inbox-thread-title/tasks.md#t2
		 */
		titleOf(message) {
			const subject = this.headMessageOf(message)?.subject
			return typeof subject === 'string' && subject !== ''
				? subject
				: message?.subject || ''
		},

		/**
		 * The grey line under a listed message: its record and when it came in.
		 * With a head line (inboxSplit.itemHead) the sender and moment stand
		 * there, so this line keeps only the record.
		 *
		 * @param {object} message The message.
		 * @return {string} The line.
		 * @spec openspec/changes/archive/2026-12-06-inbox-split/tasks.md#t2
		 */
		itemMeta(message) {
			if (this.headOf(message) !== null) {
				return typeof message.about === 'string' ? message.about : ''
			}
			const sender =
				this.splitConfig?.itemSender === true ? message.senderRole : ''
			return [sender, message.about, this.listMoment(message.receivedAt)]
				.filter((part) => typeof part === 'string' && part !== '')
				.join(' · ')
		},

		/**
		 * @param {object} message The message.
		 * @return {Array<string>} Its shown text as paragraphs.
		 * @spec openspec/changes/archive/2026-12-06-inbox-split/tasks.md#t2
		 */
		paragraphs(message) {
			return paragraphsOf(this.shownBody(message))
		},

		/**
		 * The app's form that answers a message in place, or null.
		 *
		 * @param {object} message The message.
		 * @return {{action: object, app: string}|null} The create action and its app.
		 * @spec openspec/changes/archive/2026-12-04-a-message-carries-its-answer-form/tasks.md#t4
		 */
		formOf(message) {
			return formActionOf(message, this.contributions)
		},

		/**
		 * The form inside a message was sent: read the inbox again, so a
		 * message the answer settles (a time booked) leaves the list.
		 *
		 * @param {object} message The message answered.
		 * @return {Promise<void>}
		 * @spec openspec/changes/archive/2026-12-04-a-message-carries-its-answer-form/tasks.md#t4
		 */
		async onFormSent(message) {
			const action = this.formOf(message)?.action
			this.notice =
				typeof action?.successMessage === 'string'
				&& action.successMessage !== ''
					? action.successMessage
					: this.tr('Your answer has been sent.')
			const messages = await this.api.fetchInbox()
			if (Array.isArray(messages)) {
				this.messages = messages
				this.$emit('unread', this.unread)
			}
		},

		/**
		 * The reply a message can be answered with, or null.
		 *
		 * @param {object} message The message.
		 * @return {object|null} The reply declaration.
		 * @spec openspec/changes/archive/2026-10-09-inbox-reply-with-attachments/tasks.md#t05
		 */
		replyOf(message) {
			const reply = message && message._source && message._source.reply
			return reply && reply.action && typeof reply.action.id === 'string'
				? reply
				: null
		},

		/**
		 * Read the merged inbox.
		 *
		 * Then tell the shell how many of the loaded rows are unread: a notice
		 * a job wrote after sign-in is not in the sign-in count.
		 *
		 * @return {Promise<void>}
		 * @spec openspec/specs/site-portal-parity/spec.md#requirement-the-inbox-must-merge-every-apps-messages-req-srp-030
		 * @spec openspec/specs/portal-notifications-and-preferences/spec.md#requirement-the-inbox-badge-counts-the-unread-messages-the-inbox-shows-req-nap-011
		 */
		async load() {
			this.loading = true
			const messages = await this.api.fetchInbox()
			this.messages = Array.isArray(messages) ? messages : []
			this.loading = false
			// A failed read says nothing about the count: the shell keeps its own.
			if (Array.isArray(messages)) {
				this.$emit('unread', this.unread)
			}
		},

		/**
		 * The message page marked its message read: the row follows, and the
		 * menu's count drops by one.
		 *
		 * @param {string|number} id The message's id.
		 * @return {void}
		 * @spec openspec/changes/archive/2026-12-02-a-resident-opens-one-message/tasks.md#T07
		 */
		onOpenedRead(id) {
			if (!this.loading) {
				this.messages = markedRead(this.messages, id)
				this.$emit('unread', this.unread)
				return
			}
			const before =
				this.lastUnread ?? Number(this.contributions?.unreadCount || 0)
			this.lastUnread = Math.max(0, before - 1)
			this.$emit('unread', this.lastUnread)
		},

		/**
		 * The route a message's title opens.
		 *
		 * @param {object} message A message.
		 * @return {string} The route, or ''.
		 * @spec openspec/changes/archive/2026-12-02-a-resident-opens-one-message/tasks.md#T06
		 */
		messageRouteOf(message) {
			return messageRoute(message)
		},

		/**
		 * @param {object} message A message.
		 * @param {number} i Its position.
		 * @return {string|number} Its id.
		 * @spec openspec/specs/site-portal-parity/spec.md#requirement-the-inbox-must-merge-every-apps-messages-req-srp-030
		 */
		idOf(message, i) {
			return rowId(message, i)
		},

		/**
		 * When a message came in, with the month in words.
		 *
		 * @param {string} value An ISO date-time.
		 * @return {string} The formatted value.
		 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-contribution-may-declare-the-board-displays
		 */
		moment(value) {
			return formatMessageMoment(value, this.lang)
		},

		/**
		 * A listed message's moment as board kvk/PtMessages writes it: the
		 * time today and yesterday, the day in words before that.
		 *
		 * @param {string} value An ISO date-time.
		 * @return {string} The value in the page language.
		 * @spec openspec/changes/archive/2026-12-06-inbox-split/tasks.md#t5
		 */
		listMoment(value) {
			return formatListMoment(value, this.lang, {
				today: this.tr('today {time}'),
				yesterday: this.tr('yesterday {time}'),
			})
		},

		/**
		 * Arrow keys, Home and End move between the split inbox's tabs and
		 * choose the one they land on (the WAI-ARIA tabs pattern).
		 *
		 * @param {KeyboardEvent} event The key.
		 * @return {void}
		 * @spec openspec/changes/archive/2026-12-06-inbox-split/tasks.md#t5
		 */
		onSplitTabKey(event) {
			const keys = this.splitTabList.map((tab) => tab.key)
			const at = keys.indexOf(this.activeTab)
			const next = {
				ArrowRight: (at + 1) % keys.length,
				ArrowLeft: (at - 1 + keys.length) % keys.length,
				Home: 0,
				End: keys.length - 1,
			}[event.key]
			if (next === undefined || keys.length === 0) {
				return
			}
			event.preventDefault()
			this.activeTab = keys[next]
			this.$nextTick(() => {
				document.getElementById(`pq-inbox-split-tab-${keys[next]}`)?.focus()
			})
		},

		/**
		 * @param {string} value An ISO date-time.
		 * @return {string} The value in the page language.
		 * @spec openspec/specs/site-portal-parity/spec.md#requirement-the-inbox-must-merge-every-apps-messages-req-srp-030
		 */
		dateTime(value) {
			return formatDateTime(value, this.lang)
		},

		/**
		 * The route the row's "Open" button leads to, or null without one.
		 *
		 * @param {object} message A message.
		 * @return {string|null} The route.
		 * @spec openspec/specs/portal-notifications-and-preferences/spec.md#requirement-the-inbox-does-not-repeat-the-open-link-in-the-text-req-nap-012
		 */
		openRouteOf(message) {
			return message?.recordLink?.id ? this.routeOf(message.recordLink) : null
		},

		/**
		 * The body as the row shows it: without the web address that leads
		 * where "Open" leads, which the e-mail needs and the row does not.
		 *
		 * @param {object} message A message.
		 * @return {string} The body to show.
		 * @spec openspec/specs/portal-notifications-and-preferences/spec.md#requirement-the-inbox-does-not-repeat-the-open-link-in-the-text-req-nap-012
		 */
		shownBody(message) {
			return bodyWithoutOpenLink(
				message?.body || '',
				message?.recordLink || null,
				this.openRouteOf(message),
			)
		},

		/**
		 * A shown text as text and named links: an address into this site
		 * becomes a link with a name, any other address stays text.
		 *
		 * @param {string} text The shown body or translation.
		 * @return {Array<object>} The parts.
		 * @spec openspec/specs/portal-notifications-and-preferences/spec.md#requirement-the-inbox-shows-other-site-addresses-as-named-links-req-nap-013
		 */
		partsOf(text) {
			return bodyParts(text, this.origin, {
				publication: this.tr('View the publication'),
				link: this.tr('View the link'),
			})
		},

		/**
		 * The reader's translation, with the same address taken out.
		 *
		 * @param {object} message A message.
		 * @return {object|null} The translation entry, or null.
		 * @spec openspec/specs/portal-notifications-and-preferences/spec.md#requirement-the-inbox-does-not-repeat-the-open-link-in-the-text-req-nap-012
		 */
		shownTranslation(message) {
			const translation = message?.translation || null
			if (!translation || typeof translation.text !== 'string') {
				return translation
			}
			return {
				...translation,
				text: bodyWithoutOpenLink(
					translation.text,
					message.recordLink || null,
					this.openRouteOf(message),
				),
			}
		},

		/**
		 * @param {object} message A message.
		 * @return {boolean} Whether it carries readiness fields.
		 * @spec openspec/specs/site-portal-parity/spec.md#requirement-the-inbox-must-merge-every-apps-messages-req-srp-030
		 */
		readiness(message) {
			return hasReadiness(message)
		},

		/**
		 * @param {object} message A message.
		 * @return {Array<object>} The files that came with it.
		 * @spec openspec/specs/portal-inbox-reply/spec.md#requirement-files-that-came-with-a-message-open-req-ira-004
		 */
		attachments(message) {
			return attachmentsOf(message)
		},

		/**
		 * Download one file of a message through the scoped download, which
		 * proves the message is the resident's before it serves the file.
		 *
		 * @param {object} message The message.
		 * @param {object} file The file: `id`, `name`.
		 * @return {Promise<void>}
		 * @spec openspec/specs/portal-inbox-reply/spec.md#requirement-files-that-came-with-a-message-open-req-ira-004
		 */
		async download(message, file) {
			const id = rowId(message)
			const collection = downloadCollection(message)
			if (!id || !collection) {
				return
			}
			this.downloadingId = file.id
			this.downloadFailedFor = null
			const result = await this.api.downloadFile(collection, id, file)
			this.downloadingId = null
			if (!result?.ok) {
				this.downloadFailedFor = id
			}
		},

		/**
		 * Open one file of a message in a new tab (`inboxSplit.openFiles`),
		 * through the same scoped download that proves the message is the
		 * resident's. The tab opens on the click, so no pop-up blocker stops it.
		 *
		 * @param {object} message The message.
		 * @param {object} file The file: `id`, `name`.
		 * @return {Promise<void>}
		 * @spec openspec/specs/portal-notifications-and-preferences/spec.md#requirement-a-split-inbox-may-open-an-attachment-in-a-new-tab
		 */
		async openFile(message, file) {
			const id = rowId(message)
			const collection = downloadCollection(message)
			if (!id || !collection) {
				return
			}
			const tab =
				typeof window !== 'undefined' ? window.open('', '_blank') : null
			this.downloadingId = file.id
			this.downloadFailedFor = null
			const result = await this.api.openFile(collection, id, file, tab)
			this.downloadingId = null
			if (!result?.ok) {
				tab?.close()
				this.downloadFailedFor = id
			}
		},

		/**
		 * The PDF a receipt offers, or null for any other message.
		 *
		 * @param {object} message The message.
		 * @return {{id: string, name: string}|null} The receipt.
		 * @spec openspec/specs/supplier-portal/spec.md#requirement-a-submission-receipt-offers-the-answers-as-a-pdf-req-crg-005
		 */
		receiptPdf(message) {
			return receiptPdfOf(message)
		},

		/**
		 * Download a receipt's PDF; a refusal or failure says the download did not work.
		 *
		 * @param {object} message The receipt message.
		 * @return {Promise<void>}
		 * @spec openspec/specs/supplier-portal/spec.md#requirement-a-submission-receipt-offers-the-answers-as-a-pdf-req-crg-005
		 */
		async downloadReceipt(message) {
			const receipt = receiptPdfOf(message)
			if (!receipt) {
				return
			}
			this.downloadingId = receipt.id
			this.downloadFailedFor = null
			const result = await this.api.downloadReceiptPdf(receipt)
			this.downloadingId = null
			if (!result?.ok) {
				this.downloadFailedFor = rowId(message)
			}
		},

		/**
		 * @param {object} message A message.
		 * @return {string|null} The message box delivery line.
		 * @spec openspec/specs/site-portal-parity/spec.md#requirement-the-inbox-must-merge-every-apps-messages-req-srp-030
		 */
		delivery(message) {
			return deliveryLine(message, { t: this.tr, locale: this.lang })
		},

		/**
		 * @param {object} link A record link.
		 * @return {string|null} The route of the page that shows it.
		 * @spec openspec/specs/site-portal-parity/spec.md#requirement-the-inbox-must-merge-every-apps-messages-req-srp-030
		 */
		routeOf(link) {
			return recordRoute(this.nav, link)
		},

		/**
		 * Mark one message read; the server confirms, then the row and the
		 * menu's unread count follow.
		 *
		 * @param {object} message The message.
		 * @return {Promise<void>}
		 * @spec openspec/specs/site-portal-parity/spec.md#requirement-the-inbox-must-merge-every-apps-messages-req-srp-030
		 */
		async markRead(message) {
			const id = rowId(message)
			if (!id || message.read === true || this.busyId === id) {
				return
			}
			this.busyId = id
			const result = await this.api.markMessageRead(message)
			this.busyId = null
			if (result?.ok) {
				this.messages = markedRead(this.messages, id)
				this.$emit('unread', this.unread)
			}
		},

		/**
		 * Archive the open message, or take it out of the archive again
		 * (board conduction/PtMessages "Archiveer"). A refused write keeps it where it was.
		 *
		 * @param {object} message The message.
		 * @param {boolean} archived True to archive, false to take it back.
		 * @return {Promise<void>}
		 * @spec openspec/specs/portal-notifications-and-preferences/spec.md#requirement-a-resident-may-archive-a-message
		 */
		async setArchived(message, archived) {
			const id = rowId(message)
			const call = archiveCall(message, archived)
			if (!id || call === null || this.busyId === id) {
				return
			}
			this.busyId = id
			const result = await this.api.request(call.method, call.path)
			this.busyId = null
			if (result?.ok) {
				this.messages = withArchived(this.messages, { id, archived })
			}
		},

		/**
		 * Mark the open message unread again (`inboxSplit.markUnread`); the
		 * server refuses an inbox that keeps its own read date.
		 *
		 * @param {object} message The message.
		 * @return {Promise<void>}
		 * @spec openspec/specs/portal-notifications-and-preferences/spec.md#requirement-a-resident-may-mark-a-message-unread-again
		 */
		async markUnread(message) {
			const id = rowId(message)
			if (!id || message.read !== true || this.busyId === id) {
				return
			}
			this.busyId = id
			const result = await this.api.markMessageUnread(message)
			this.busyId = null
			if (result?.ok) {
				this.messages = markedUnread(this.messages, id)
				this.$emit('unread', this.unread)
			}
		},

		/**
		 * @param {object} message A message.
		 * @return {boolean} Whether the resident may delete it.
		 * @spec openspec/specs/portal-notifications-and-preferences/spec.md#requirement-a-resident-can-delete-their-own-inbox-messages
		 */
		deletable(message) {
			return canDelete(message)
		},

		/**
		 * Choose a row, or leave it out again. A row the resident may not
		 * delete is never chosen.
		 *
		 * @param {string} id The row id.
		 * @return {void}
		 * @spec openspec/specs/portal-notifications-and-preferences/spec.md#requirement-a-resident-can-delete-their-own-inbox-messages
		 */
		toggleSelected(id) {
			if (!this.deletableIds.includes(id)) {
				return
			}
			this.selected = this.selected.includes(id)
				? this.selected.filter((other) => other !== id)
				: [...this.selected, id]
		},

		/**
		 * Choose every deletable row, or none when all are chosen already.
		 *
		 * @return {void}
		 * @spec openspec/specs/portal-notifications-and-preferences/spec.md#requirement-a-resident-can-delete-their-own-inbox-messages
		 */
		toggleAll() {
			this.selected = this.allSelected ? [] : [...this.deletableIds]
		},

		/**
		 * Ask on the page before deleting: nothing is deleted until the
		 * resident answers "Yes, delete".
		 *
		 * @param {Array<object>} messages The messages to delete.
		 * @return {void}
		 * @spec openspec/specs/portal-notifications-and-preferences/spec.md#requirement-a-resident-can-delete-their-own-inbox-messages
		 */
		askDelete(messages) {
			this.confirming = (messages || []).filter(canDelete).map((m) => rowId(m))
			this.notice = ''
			this.failed = false
			// Outside a mounted page (a render or a test) there is nothing to focus.
			if (this.confirming.length > 0 && this.$refs) {
				this.$nextTick(() => this.$refs?.confirm?.focus?.())
			}
		},

		/**
		 * Leave the question without deleting anything.
		 *
		 * @return {void}
		 * @spec openspec/specs/portal-notifications-and-preferences/spec.md#requirement-a-resident-can-delete-their-own-inbox-messages
		 */
		cancelDelete() {
			this.confirming = []
		},

		/**
		 * Delete the messages the question named, one call each; the server
		 * checks each is the resident's own. A message it refuses stays, and
		 * stays chosen.
		 *
		 * @return {Promise<void>}
		 * @spec openspec/specs/portal-notifications-and-preferences/spec.md#requirement-a-resident-can-delete-their-own-inbox-messages
		 */
		async confirmDelete() {
			const ids = [...this.confirming]
			this.deleting = true
			const deleted = await this.deleteChosen(ids)
			this.deleting = false
			this.confirming = []
			this.messages = withoutMessages(this.messages, deleted)
			this.selected = this.selected.filter((id) => !deleted.includes(id))
			this.failed = deleted.length < ids.length
			this.notice = this.deletedNotice(deleted.length)
			if (deleted.length > 0) {
				this.$emit('unread', this.unread)
			}
		},

		/**
		 * Delete the chosen messages one by one.
		 *
		 * @param {Array<string>} ids The chosen messages' ids.
		 * @return {Promise<Array<string>>} The ids the server deleted.
		 */
		async deleteChosen(ids) {
			const deleted = []
			for (const message of this.messages.filter((m) =>
				ids.includes(rowId(m)),
			)) {
				const result = await this.api.deleteMessage(message)
				if (result?.ok) {
					deleted.push(rowId(message))
				}
			}
			return deleted
		},

		/**
		 * What the page says after deleting: one, several, or nothing.
		 *
		 * @param {number} count How many were deleted.
		 * @return {string} The notice.
		 */
		deletedNotice(count) {
			if (count === 1) {
				return this.tr('The message is deleted.')
			}
			return count > 1
				? this.tr('{count} messages are deleted.', { count })
				: ''
		},

		/**
		 * Open the record a message is about, as a link from the e-mail does.
		 *
		 * @param {{app: string, collection: string, id: string}} link The record link.
		 * @return {void}
		 * @spec openspec/specs/site-portal-parity/spec.md#requirement-the-inbox-must-merge-every-apps-messages-req-srp-030
		 */
		openRecord(link) {
			const route = recordRoute(this.nav, link)
			if (!route) {
				return
			}
			keepRecordToOpen(sessionStore(), link)
			this.go(route)
		},

		/**
		 * The link's real address for an in-site route.
		 *
		 * @param {string} route The in-site route.
		 * @return {string} The address.
		 * @spec openspec/specs/site-portal-parity/spec.md#requirement-the-inbox-must-merge-every-apps-messages-req-srp-030
		 */
		hrefOf(route) {
			return siteHref(route)
		},

		/**
		 * A plain click on "Open" stays in the site; a click for a new tab or
		 * window (a modifier key, another button) is the browser's.
		 *
		 * @param {MouseEvent} event The click.
		 * @param {{app: string, collection: string, id: string}} link The record link.
		 * @return {void}
		 * @spec openspec/specs/site-portal-parity/spec.md#requirement-the-inbox-must-merge-every-apps-messages-req-srp-030
		 */
		onOpenClick(event, link) {
			if (!takePlainClick(event)) {
				return
			}
			this.openRecord(link)
		},

		/**
		 * Open "My tasks" on the task a message asks for.
		 *
		 * @param {string} uuid The task uuid.
		 * @return {void}
		 * @spec openspec/specs/site-portal-parity/spec.md#requirement-a-resident-must-be-able-to-complete-their-tasks-req-srp-035
		 */
		openTask(uuid) {
			keepTaskToOpen(sessionStore(), uuid)
			this.go(TASKS_ROUTE)
		},

		/**
		 * @param {{key: string, kind: string, value?: string}} tab A tab.
		 * @return {string} Its label: "All (6)", "Unread (2)" or the tab value with its count, "Facturen (1)".
		 * @spec openspec/changes/archive/2026-12-02-a-message-names-its-record-and-links-its-action/tasks.md#task-2
		 * @spec openspec/changes/archive/2026-12-05-an-inbox-shows-a-conversation-once/tasks.md#task-5
		 */
		tabLabel(tab) {
			if (tab.kind === 'unread') {
				return this.tr('Unread ({count})', { count: this.unread })
			}
			// Board zuidwaard/PtMessages: every chip names how many
			// conversations it holds, as the unread one does.
			const name = tab.kind === 'all' ? this.tr('All') : tab.value
			const count = messagesOnTab(this.conversations, tab.key).length
			return `${name} (${count})`
		},

		/**
		 * Mark the shown unread messages read, each through its own
		 * collection's read endpoint. A message the server refuses stays unread.
		 *
		 * @return {Promise<void>}
		 * @spec openspec/changes/archive/2026-12-02-a-message-names-its-record-and-links-its-action/tasks.md#task-2
		 */
		async markAllRead() {
			this.markingAll = true
			for (const message of this.shownMessages.filter(
				(m) => m.read !== true,
			)) {
				const id = rowId(message)
				if (!id) {
					continue
				}
				const result = await this.api.markMessageRead(message)
				if (result?.ok) {
					this.messages = markedRead(this.messages, id)
				}
			}
			this.markingAll = false
			this.$emit('unread', this.unread)
		},

		/**
		 * @param {object} message A message.
		 * @return {{label: string, href: string}|null} Its action, only when it stays in the portal.
		 * @spec openspec/changes/archive/2026-12-02-a-message-names-its-record-and-links-its-action/tasks.md#task-2
		 */
		actionOf(message) {
			return actionOf(message, this.origin)
		},

		/**
		 * @param {object} message A message.
		 * @return {string} The address its action button opens.
		 * @spec openspec/changes/archive/2026-12-02-a-message-names-its-record-and-links-its-action/tasks.md#task-2
		 */
		actionHref(message) {
			return this.portalHref(actionOf(message, this.origin)?.href)
		},

		/**
		 * @param {object} message A message.
		 * @return {{before: string, record: string, after: string}|null} The one line of sender and record, cut around the record.
		 * @spec openspec/specs/portal-notifications-and-preferences/spec.md#requirement-a-portal-may-draw-a-messages-sender-and-record-on-one-line
		 */
		fromLineOf(message) {
			return senderRecordLine(message, this.tr)
		},

		/**
		 * @param {object} message A message.
		 * @return {string|null} The record page its "About" line links to, if any.
		 * @spec openspec/changes/archive/2026-12-02-a-message-names-its-record-and-links-its-action/tasks.md#task-2
		 */
		aboutHref(message) {
			const link = actionOf(
				{ action: { label: 'x', href: message?.aboutLink } },
				this.origin,
			)
			return link ? this.portalHref(link.href) : null
		},

		/**
		 * @param {string} href A same-portal address from `actionOf`.
		 * @return {string} The address as the browser should follow it.
		 * @spec openspec/changes/archive/2026-12-02-a-message-names-its-record-and-links-its-action/tasks.md#task-2
		 */
		portalHref(href) {
			return typeof href === 'string'
				&& href.startsWith('/')
				&& !href.startsWith('//')
				&& !href.startsWith(this.origin + '/')
				? siteHref(href)
				: href
		},

		/**
		 * A plain click on the action stays in the site.
		 *
		 * @param {MouseEvent} event The click.
		 * @param {object} message The message.
		 * @return {void}
		 * @spec openspec/changes/archive/2026-12-02-a-message-names-its-record-and-links-its-action/tasks.md#task-2
		 */
		onActionClick(event, message) {
			const action = actionOf(message, this.origin)
			if (action && action.href.startsWith('/')) {
				this.followSameSite(event, action.href)
			}
		},

		/**
		 * @param {MouseEvent} event The click.
		 * @param {object} message The message.
		 * @return {void}
		 * @spec openspec/changes/archive/2026-12-02-a-message-names-its-record-and-links-its-action/tasks.md#task-2
		 */
		onAboutClick(event, message) {
			const href = this.aboutHref(message)
			if (href && message.aboutLink.startsWith('/')) {
				this.followSameSite(event, message.aboutLink)
			}
		},

		/**
		 * @param {MouseEvent} event The click.
		 * @param {string} route The in-site route.
		 * @return {void}
		 * @spec openspec/changes/archive/2026-12-02-a-message-names-its-record-and-links-its-action/tasks.md#task-2
		 */
		followSameSite(event, route) {
			if (!takePlainClick(event)) {
				return
			}
			this.go(route)
		},

		/**
		 * Go elsewhere in the signed-in area.
		 *
		 * @param {string} route The in-site route.
		 * @return {void}
		 * @spec openspec/specs/site-portal-parity/spec.md#requirement-the-inbox-must-merge-every-apps-messages-req-srp-030
		 */
		go(route) {
			if (typeof this.navigate === 'function') {
				this.navigate(route)
				return
			}
			this.$emit('navigate', route)
		},
	},
}
</script>

<style scoped>
.pq-inbox__tabs {
	display: flex;
	flex-wrap: wrap;
	gap: 0.5rem;
	margin-block-end: 1rem;
}

.pq-inbox__tab--on {
	font-weight: 700;
	text-decoration: underline;
}

.pq-inbox-row__role,
.pq-inbox-row__about {
	margin-block: 0.25rem;
}

.pq-inbox-row__from {
	margin-block: 0.25rem;
	color: var(
		--utrecht-paragraph-small-color,
		var(--color-text-maxcontrast, currentcolor)
	);
	font-size: var(--utrecht-paragraph-small-font-size, 0.9375rem);
}

.pq-inbox {
	margin: 0;
	padding: 0;
	list-style: none;
}

.pq-inbox-row {
	padding-block: 12px;
	border-block-end: 1px solid var(--utrecht-color-grey-80, currentcolor);
}

.pq-inbox-row__header {
	display: flex;
	flex-wrap: wrap;
	gap: 8px;
	align-items: baseline;
}

.pq-inbox-row--unread .pq-inbox-row__subject {
	font-weight: bold;
}

.pq-inbox-row__form {
	margin-block: var(--utrecht-space-block-md, 1rem);
	max-inline-size: 48rem;
}

.pq-inbox-row__actions {
	display: flex;
	flex-wrap: wrap;
	gap: 8px;
}

.pq-inbox-row__meta div {
	display: flex;
	gap: 8px;
}

.pq-inbox-row__meta dd {
	margin: 0;
}

.pq-inbox-row__files-title {
	margin-block-end: 4px;
	font-weight: bold;
}

.pq-inbox__bulk,
.pq-inbox__confirm-actions {
	display: flex;
	flex-wrap: wrap;
	gap: 8px;
	align-items: center;
}

.pq-inbox__confirm {
	margin-block: 12px;
	padding: 12px;
	border: 2px solid var(--utrecht-color-grey-80, currentcolor);
	border-radius: 4px;
}

.pq-inbox__notice:empty {
	display: none;
}

.pq-inbox-row__select {
	display: inline-flex;
	gap: 4px;
	align-items: center;
}

.pq-inbox-row__file-list {
	display: flex;
	flex-wrap: wrap;
	gap: 8px;
	margin: 0;
	padding: 0;
	list-style: none;
}
</style>
