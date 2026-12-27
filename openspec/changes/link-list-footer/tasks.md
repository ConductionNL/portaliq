## Tasks

- [x] 1. `listFooter` in `src/site/widgets/nlLinkList/footer.js`: the footer's words in the page language, the organisation filled in, unsafe or empty links left out.
- [x] 2. `NlLinkList` declares `footer`, draws it under the links with a rule, and the editor meta offers it.
- [x] 3. The plain renderer (`PlainTextBlocks::authoredLinks`) lists the footer's link last.
- [x] 4. The mijn-conduction account pages (nl and en) move "Team" from the menu into the footer.
- [x] 5. Tests: `tests/link-list-footer.spec.mjs` and `PlainTextBlocksTest::testLinksBlockListsTheFooterLinkLast`.
- [ ] 6. Compare the render at 1440 and 390 px with PtAccount and PtAccountPhone (needs a signed-in stack).
