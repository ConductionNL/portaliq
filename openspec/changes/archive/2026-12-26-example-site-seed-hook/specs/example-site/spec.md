# example-site delta

## ADDED Requirements

### Requirement: The example set installs the example site

When OpenRegister installs an example set whose portaliq fragment declares a seed with hook
`OCA\Portaliq\Service\ExampleSite\ExampleSiteSeedHook`, portaliq MUST install the shipped
example site named by the seed id, without changing content that already exists, and MUST
record what it created so that removing the set removes the site.

#### Scenario: The config line installs the Zuiddrecht site

- GIVEN an instance with the `zuiddrecht` example set configured in `openregister.example_sets`
- WHEN the trigger job runs the set's install
- THEN the portal `zuiddrecht` exists and `/apps/portaliq/site?portal=zuiddrecht` shows "Gemeente Zuiddrecht"

#### Scenario: A repeated run records nothing new

- GIVEN the example site is already installed
- WHEN the set runs again (daily refresh)
- THEN the hook creates nothing and records nothing

#### Scenario: An unknown site fails the hook, not the set

- GIVEN a seed id that names no shipped example site
- WHEN the hook applies
- THEN it fails with "No example site" and OpenRegister reports the seed as failed
