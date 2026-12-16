# A field config may read a moment as a date

## Why

A collection's detail card reads a field through the column that shows it.
A moment without a column (pipelinq's ticket `firstResponseAt`, board
conduction/PtTicket) reads as its raw ISO string, because `fieldConfigs.format`
knows `nl-licence-plate`, `eur`, `address`, `iban`, `lines` and `facts`, but no
date.

## What changes

- `fieldConfigs.<field>.format` accepts `date`: the field renders as a date, as
  a column with `render: date` does. The server-side normaliser keeps it.
