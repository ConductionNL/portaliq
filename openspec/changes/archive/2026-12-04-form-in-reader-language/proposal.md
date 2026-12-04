# Proposal: form-in-reader-language

## Why

A published intake form spoke Dutch only: its own words (name, questions, options, steps, confirmation) and the form layer's words (step progress, buttons, review, error summary). On an English page, such as Mijn Zuidwaard's "Request a quote" (board zuidwaard/PtQuote) or MijnOverheid (voorbeeld)'s Woo request, a reader got a Dutch form inside an English page.

## What changes

- The binding (portalFormBinding 0.10.0, new property `translations`) and the form may carry their words per language code; the render passes them as text only (`FormTranslations`, binding over form).
- The site overlays the words for the page's language (`forms/formLanguage.js`), falling back to the primary subtag; absent words stay as written. The confirmation shown after sending uses the translated text.
- The form layer has an English word set beside the Dutch one (`ENGLISH`, `formWords`), and the block's label props default to the page's language; a host that passes a label keeps it.
- The Zuidwaard quote form's binding carries its English words.
