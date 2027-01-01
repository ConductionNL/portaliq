# Proposal: New article is a registry modal, not a custom page

`ArticleNew` on `/articles/new` was a `type: "custom"` page whose component, `ArticleFormView`, only mounted the article editor modal in create mode and routed back on close or save. The Articles page's New article header action is now an `open-modal` action naming the registry modal `article-create-modal`. The modal entry carries `navigateOn` (nextcloud-vue, ConductionNL/nextcloud-vue#3834), so a saved article opens on its own page, ArticleDetail. The page entry, the `ArticleFormView` component and its spec are gone; the editor, its markdown editor and Files picker, and the ArticleController create path are unchanged.

The app now uses @conduction/nextcloud-vue 2.313.0-dev.58, the first dev build that holds `navigateOn`.

Refs ConductionNL/portaliq#5868
