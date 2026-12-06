---
sidebar_position: 3
title: Answer residents in Conversations
description: A staff member reads and answers what residents write about their records, on the Conversations page of the portaliq app
---

# Answer residents in Conversations

Residents can write to the municipality about one of their records (a case, a permit) from the own area of the site. Staff read and answer those messages in the portaliq app, on the page "Conversations".

## Goal

You know where residents' messages arrive and how to answer one.

## Prerequisites

- portaliq installed, and a portal whose contributing app declares a message contact on its records (`contacts` with `recordLink`).
- You are a member of the portal's staff group.

## Steps

### 1. Open Conversations

Open the portaliq app and choose "Conversations" under the portal's own area in the menu. Without any message yet the page says so: "No conversations yet".

![The Conversations page, before any resident has written](/screenshots/tutorials/user/staff-01-conversations.png)

### 2. Read and answer

When residents have written, the list shows each conversation with the resident, the record it is about and the newest message, newest first, with the unread ones marked. Open one to read it; your reply goes to that resident only. "Mark all as read" clears the unread marks of the list.

The picture shows Meester Daan, a teacher at the demo school De Wilgenboom, after a parent wrote about Vera. The messages read from old to new. A line marks what is new since your last visit, and opening the conversation marks it as read. "Record of Vera" opens the child's record in learniq, in a new tab. Type your answer under "Your reply to" and press "Send". The parent reads it on the site under "Gesprekken".

![One conversation opened, with the record link](/screenshots/tutorials/user/staff-02-conversation.png)

A teacher opens portaliq only as portaliq staff: an administrator or a member of `portaliq-medewerkers`.

## Verification

- A message a resident sends from the site appears in the list, marked unread.
- Your reply shows to the resident on the site under "Gesprekken".

## Common issues

| Symptom | Fix |
|---|---|
| "Conversations" is not in the menu | Your account is not in the portal's staff group. |
| A resident cannot write about a record | The contributing app declares no `contacts` on that collection. |

## Reference

- `openspec/changes/staff-screen-for-record-messages`
