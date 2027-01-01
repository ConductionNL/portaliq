## ADDED Requirements

### Requirement: The example site shows a rights-free photo with each news item

The Zuiddrecht example site SHALL ship four photos that are CC0 or public domain, as files in the
repository with their source, author and licence. `occ portaliq:example-site:install zuiddrecht`
SHALL create a media item of the portal for each, attach the file to it, and reference it from its
news item as `photoRefs: ["media:<id>"]`. No request SHALL go to wikimedia.org when the news is shown.

#### Scenario: Every Zuiddrecht news item has a photo
- **GIVEN** the zuiddrecht example site after `occ portaliq:example-site:install zuiddrecht`
- **WHEN** a visitor opens the home page and the news overview
- **THEN** each of the four news items shows its photo and no "Foto: ..." placeholder is left
- @e2e exclude the installer test proves the media items, files and references; the page render is covered by the news reader tests

#### Scenario: The photos are served from the portal, not hotlinked
- **GIVEN** the installed example site
- **WHEN** the news is rendered
- **THEN** each image is a `media` item of the portal with an attached file, referenced as `media:<id>`
- @e2e exclude covered by ExampleSiteInstallerTest::testEveryNewsItemGetsAPhotoFromTheSitesMediaLibrary

#### Scenario: The source and licence stay traceable
- **GIVEN** a media item created from this set
- **WHEN** an editor opens it
- **THEN** its description names the Commons file page, the author and "CC0"
- @e2e exclude covered by ExampleSiteInstallerTest::testEveryNewsItemGetsAPhotoFromTheSitesMediaLibrary
