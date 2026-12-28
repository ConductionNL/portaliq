# example-set-wilgenboom Specification

## Purpose
The Wilgenboom example set (basisschool De Wilgenboom, the po school of learniq's example data): portaliq's part holds the conversations between the school and the guardians that learniq's pupil page reads.

## Requirements

### Requirement: Fatima's question about the topography is a thread about Vera

The Wilgenboom fragment SHALL declare a direct thread between Fatima Hulstkamp (`po-ouder-009`) and Meester Daan (`po-leerkracht-09`) about Vera (`recordRef` `po-leerling-147`), with Fatima's question of 27 September 2026, 20:14 and Daan's answer of 28 September 2026, 8:02, in the words of the board wilgenboom/LqDetail. The fragment SHALL carry no cast; the accounts come from learniq's po set, which is loaded first.

#### Scenario: Daan reads the conversation on Vera's page
- **GIVEN** learniq's po set and then the Wilgenboom set are installed
- **WHEN** Daan opens Vera's page in learniq
- **THEN** "Contact met de ouders" SHALL show "Moet Vera de topografie voor donderdag uit het hoofd kennen? Ze maakt zich er zorgen over." from Fatima Hulstkamp on 27 September at 20:14 and "Nee hoor. Oefenen met de kaart is genoeg. Zeg maar tegen Vera dat het goed komt." from him on 28 September at 8:02
- @e2e exclude covered by tests/Unit/Settings/WilgenboomTopographyConversationTest.php::testTheThreadIsAboutVeraBetweenFatimaAndDaan and ::testTheMessagesReadAsTheBoard (phpunit)

#### Scenario: Only the participants read it
- **GIVEN** the set is installed
- **WHEN** a teacher who is no participant lists his staff threads
- **THEN** the thread SHALL NOT be among them
- @e2e exclude covered by tests/Unit/Service/Messaging/InAppMessagingLeafTest.php::testATeacherWhoIsNoParticipantDoesNotListTheThread (phpunit), which runs the real leaf over a thread shaped like the fragment's and a guard that admits only its participants; the guard itself is MessageThreadAccessGuardTest
