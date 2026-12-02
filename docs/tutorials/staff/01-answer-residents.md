---
sidebar_position: 1
title: Answer residents who write about a record
description: Read and answer the conversations residents start about one of their records, on the Conversations page
---

# Answer residents who write about a record

A resident can write to you about one of their records: a parent about a child, a student about an enrolment. Those conversations come together on one page in portaliq's Nextcloud app. The pictures show Meester Daan, a teacher at the demo school De Wilgenboom, after a parent wrote to him about Vera.

## Goal

At the end you have read a resident's message, opened the record it is about and replied.

## Prerequisites

- You are portaliq staff: an administrator, or a member of the group `portaliq-medewerkers`.
- An app names you as a contact for the record. learniq does this for the teacher of a child's group.

## Steps

### 1. Open Conversations

Open portaliq and choose "Conversations" in the menu. The number beside it counts the conversations with messages you have not read. Each row names the resident, the record ("about Vera"), the subject and the newest message.

![The Conversations page](/screenshots/tutorials/staff/01-conversations.png)

Narrow the list with "Unread" or "Waiting for your reply", pick one record under "About", or search by name, record or subject.

### 2. Read the conversation

Open a row. The messages read from old to new, with the day above them. A line marks "New since your last visit". Opening the conversation marks it as read, so its number disappears.

![One conversation, opened](/screenshots/tutorials/staff/02-conversation-open.png)

### 3. Look at the record

"Record of Vera" opens the record in the app it belongs to, in a new tab. Use it to check details before you answer.

### 4. Reply

Type your answer under "Your reply to" and press "Send". Only the resident reads it. They see it on the site under "Gesprekken". When a reply cannot be sent, your text stays in the box and the page says so.

## Verification

The conversation shows your reply under "You". It is no longer counted under "Waiting for your reply".

## Common issues

| Symptom | Fix |
|---|---|
| "Access forbidden" when opening portaliq | You are not portaliq staff. Ask an administrator to add you to `portaliq-medewerkers`. |
| A conversation has no "Record of" button | The app that holds the record names no page for it. |
| The list is empty | Nobody has written to you yet. A conversation always starts with a resident. |

## Reference

- Spec: `openspec/specs/guardian-direct-messaging/spec.md`, "The staff conversations page shows the staff member's record threads and lets them reply"
- The pictures are made by `tests/e2e/docs-screenshots.spec.ts`, staff track.
