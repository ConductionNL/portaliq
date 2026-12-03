# A visitor follows a job by reference and postcode

## Why

Board zuidwaard/PtStart draws "Je afspraak of storing volgen zonder in te loggen": a
klusnummer, a postcode and "Stand bekijken", which shows where the work stands and when the
engineer comes, without Mijn Zuidwaard. Portaliq has a lookup form (`nlLookupForm`) that opens a
page with the values in its address, but nothing on that page can ask an app about them: the
public catalogue only answers public items, and a household's job is not public.

## What changes

- A provider contract method `lookupByReference(string $portal, string $reference, string
  $postcode, string $locale): ?array`. The app answers only when the reference and the postcode
  belong together, in the public detail shape (`title`, `facts`, `sections`); portaliq keeps those
  three keys and drops everything else.
- `GET /api/content/lookup?app=&reference=&postcode=&locale=`: public, gated like the rest of
  `/api/content`, anonymous rate limit, brute-force throttle on every miss, one 404 for every kind
  of miss, never cached.
- Site widget `nlLookupAnswer`: placed on the page a lookup form opens; reads the two values from
  the address and shows the app's answer, or "nothing found".
- The site shell: a link with a query (`/stand-van-je-klus?reference=...`) moves to its route and
  puts the query on the address as parameters of their own. Before, on a Nextcloud-served address
  the query ended up inside `?route=` and the page answered 404 (the Zuiddrecht lookup form too).
- Example site `mijn-zuidwaard`: the board's lookup block on the start page and a page
  `/stand-van-je-klus` that answers it (planninq), nl and en.

## Out of scope

Which records an app answers for and what it shows: that is the app's (planninq: a project's
`clientReference` and the postcode of its client's address).
