# Tasks: lindenmark-move-form

- [x] T01 `translations.<lang>.confirmation` (title, body, next) reads on a page in that language (formLanguage.js confirmationIn; IntakeFormBlock prefers the render's translated confirmation over the submit answer's).
- [x] T02 frankendesk example set: the Verhuizing form and its binding to a dossiq case of case type verhuizing-doorgeven (frankendesk.d/10-verhuizing-form.json), nl + en + fr + de; the portal words the statement of truth (statementTexts.truth, board PtCheck).
- [x] T03 Site mijn-lindenmark: page /verhuizing-doorgeven/aanvragen (nl, en, fr, de) with the form; the service page's start button opens it.
- [x] T04 Tests: tests/form-in-reader-language.spec.mjs (confirmation overlay; the Lindenmark form has no Dutch word left in English); live on NC 34 + PG16.
