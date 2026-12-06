# Design: details-from-linked-record

LinkedRecord reads the link from the first claim namespace that names register, schema and object
id, and the object through OpenRegister's ObjectService `find` with ObjectFindOptions (as
PartyTreeSource does), RBAC off because the account is the object's own; `@self` is dropped and
`_updated` added. It is constructed in place with the container the service already has, so the
service's constructor and DI stay as they are.

The page is a `v-else-if` branch of RegisteredDetailsPage, so the existing person/company page is
untouched. All decisions (fill, leave out, language, tone) live in recordDetails.js, which imports
only format.js and is tested in node. No field name, register or KVK term is in code: the kvk site's
manifest names every path and text. Cards are square, borders 1px, every colour a set token with a
currentcolor-based fallback; the notice is a tinted block without a coloured edge.
