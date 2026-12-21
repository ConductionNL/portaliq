# Delta: portal-contribution-contract (record-head-moment)

## ADDED Requirements

### Requirement: a record head may write a field as a moment

A record head MAY name `moments`, a list of up to four record fields. Where its meta line or intro
names one of those fields and its value is a date with a time, that placeholder MUST read as a
moment: the day and month in words in the page language, the year only when it is not the current
year, then the time to the minute ("9 december, 11:20"). A value without a time MUST read as its date
in words. Fields not named in `moments` keep reading as a date. The server MUST keep only plain field
names, without repeats, at most four, and MUST leave out a `moments` that is not a list.

#### Scenario: the ticket head on Mijn Conduction says when the ticket was reported
@e2e exclude covered by tests/record-head.spec.mjs (node) and PortalRecordHeadsTest::testMomentsAreKeptAsFieldNames (phpunit): the head's filled intro is a pure function of the head and the record.
- GIVEN mijn-conduction's `clientRequests` head reads "Gemeld door {reporterName} op {occurredAt}." and names `occurredAt` in `moments`
- WHEN a client opens a ticket reported by Fatima el Idrissi on 9 December of this year at 11:20
- THEN the intro reads "Gemeld door Fatima el Idrissi op 9 december, 11:20."
- AND a ticket reported on 9 December of last year reads the year after the month

#### Scenario: a head without moments keeps its dates
@e2e exclude covered by tests/record-head.spec.mjs (node): no visible difference to set up in a browser beyond the scenario above.
- GIVEN a record head whose intro names `{startDate}` and that names no `moments`
- WHEN a resident opens a case started on 4 November 2026 at 10:00
- THEN the intro reads "4 november 2026" without a time
