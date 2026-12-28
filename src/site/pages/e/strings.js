// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// The strings of slice e (account, registered details, access requests, my
// cases, citizen case), in Dutch and English. Keys and texts are the React
// portal's own (src/shared/i18n/*.json): the key is the English source string.
// tests/account-page.spec.mjs checks every key the slice-e files use
// is here, in both languages, without em-dashes.

export default {
	nl: {
		'Last active {when} · signed in with the link of {date}':
			'Laatst actief {when} · ingelogd via de link van {date}',
		'You sign in with a link we send to your e-mail address. There is no password to forget or to steal. A link works for 15 minutes and once.':
			'U logt in met een link die wij naar uw e-mailadres sturen. Er is geen wachtwoord dat u kunt vergeten of dat gestolen kan worden. Een link werkt 15 minuten en één keer.',
		'Signing in and security': 'Inloggen en veiligheid',
		'These are the devices you are signed in on. Sign out on a device you no longer use.':
			'Op deze apparaten bent u ingelogd. Log uit op een apparaat dat u niet meer gebruikt.',
		'Your devices could not be loaded.':
			'Uw apparaten konden niet worden geladen.',
		'This device': 'Dit apparaat',
		'Sign out': 'Uitloggen',
		'Sign out on {device}': 'Uitloggen op {device}',
		'Sign out everywhere': 'Overal uitloggen',
		'Is there a device you do not recognise? Sign out everywhere and call us.':
			'Herkent u een apparaat niet? Log overal uit en bel ons.',
		'{device} is signed out.': '{device} is uitgelogd.',
		'The device could not be signed out.':
			'Uitloggen op dat apparaat is niet gelukt.',
		'Not every device could be signed out. Try again.':
			'Niet op elk apparaat is het uitloggen gelukt. Probeer het opnieuw.',
		Phone: 'Telefoon',
		Tablet: 'Tablet',
		Computer: 'Computer',
		'Unknown device': 'Onbekend apparaat',
		today: 'vandaag',
		'Last active {when} · signed in on {date}':
			'Laatst actief {when} · ingelogd op {date}',
		'Last active {when}': 'Laatst actief {when}',
		'More actions for this case': 'Meer acties voor deze zaak',
		'You can no longer do this on this case.':
			'Dit kan niet meer bij deze zaak.',
		'We have received it.': 'Wij hebben het ontvangen.',
		'We have received it. Reference {reference}.':
			'Wij hebben het ontvangen. Kenmerk {reference}.',
		'You will find it as a case of its own in My cases.':
			'U vindt het als eigen zaak in Mijn zaken.',
		'How you are signed in, how we reach you and what we let you know about.':
			'Hoe u bent ingelogd, hoe wij u bereiken en waarover wij u laten weten.',
		'Contact preferences': 'Contactvoorkeuren',
		'For example the name or the KvK number of a company':
			'Bijvoorbeeld de naam of het KvK-nummer van een bedrijf',
		'Send the invitation': 'Uitnodiging sturen',
		'Who may arrange matters for you, and for whom you arrange matters.':
			'Wie zaken voor u mag regelen, en voor wie u zaken regelt.',
		'Who may arrange matters for you?': 'Wie mag zaken regelen voor u?',
		'Authorise someone': 'Iemand machtigen',
		'Nobody may arrange matters for you yet.':
			'Nog niemand mag zaken voor u regelen.',
		Who: 'Wie',
		'What may this person arrange': 'Wat mag deze persoon',
		'Until when': 'Tot wanneer',
		Status: 'Status',
		Action: 'Actie',
		'A mandate counts only once the other person signs in and accepts the invitation.':
			'Een machtiging geldt pas als de ander inlogt en de uitnodiging accepteert.',
		Active: 'Actief',
		Revoke: 'Intrekken',
		'Withdraw invitation': 'Uitnodiging intrekken',
		'All cases': 'Alle zaken',
		'No end date': 'Geen einddatum',
		'On whose behalf you work': 'Namens wie u werkt',
		'Do you choose a company or person? Then My cases shows their cases.':
			'Kiest u een bedrijf of persoon? Dan ziet u bij Mijn zaken hun zaken.',
		'Your mandate for {party}': 'Uw machtiging voor {party}',
		'given by {party} on {date}': 'gegeven door {party} op {date}',
		'given by {organisation} on {date}': 'gegeven door {organisation} op {date}',
		'given by {party}': 'gegeven door {party}',
		'given by {organisation}': 'gegeven door {organisation}',
		'Reaches: the company only': 'Reikt tot: alleen het bedrijf',
		'Reaches: the company and the organisation below it':
			'Reikt tot: het bedrijf en de organisatie eronder',
		'Reaches: the company and the {count} organisations below it':
			'Reikt tot: het bedrijf en de {count} organisaties eronder',
		'level {level}, the organisation of the mandate':
			'niveau {level}, de organisatie van de machtiging',
		'level {level}, below it': 'niveau {level}, eronder',
		'Whether you see a case of an organisation below it is decided by the case app for each kind of case. Such a case always says which organisation it belongs to.':
			"Of u een zaak van een organisatie eronder ziet, bepaalt de zaakapp per soort zaak. Bij zo'n zaak staat altijd van welke organisatie hij is.",
		'The organisations below it could not be read. Try again later.':
			'De organisaties eronder konden niet worden gelezen. Probeer het later opnieuw.',
		'Stop mandate': 'Machtiging stoppen',
		'Stop this mandate? You can no longer act for them.':
			'Deze machtiging stoppen? U kunt dan niet meer namens hen handelen.',
		'We send an invitation by e-mail. The mandate counts only once this person signs in and accepts the invitation.':
			'Wij sturen een uitnodiging per e-mail. De machtiging geldt pas als deze persoon inlogt en de uitnodiging accepteert.',
		'What may this person arrange?': 'Wat mag deze persoon regelen?',
		'Only these kinds of case': 'Alleen deze soorten zaken',
		'Until when?': 'Tot wanneer?',
		'(optional)': '(niet verplicht)',
		'For example 31 12 2026': 'Bijvoorbeeld 31 12 2026',
		Day: 'Dag',
		Month: 'Maand',
		Year: 'Jaar',
		'Fill in an end date after today, or leave it empty.':
			'Vul een einddatum na vandaag in, of laat het leeg.',
		'Choose at least one kind of case.': 'Kies minstens één soort zaak.',
		'The invitation could not be sent. Try again later.':
			'De uitnodiging kon niet worden verstuurd. Probeer het later opnieuw.',
		'Mandates through DigiD Machtigen': 'Machtigen via DigiD Machtigen',
		'Did you authorise someone through DigiD Machtigen? You do not see that mandate here. You arrange and view it on digid.nl.':
			'Heeft u iemand gemachtigd via DigiD Machtigen? Die machtiging ziet u hier niet. U regelt en bekijkt haar op digid.nl.',
		'What do I need to arrange': 'Wat moet ik regelen',
		'View all tasks ({count})': 'Bekijk alle taken ({count})',
		'What can I arrange': 'Wat kan ik regelen',
		'My {products}': 'Mijn {products}',
		products: 'producten',
		'Nothing for you at {theme} right now.':
			'Er is nu niets voor u bij {theme}.',
		Valid: 'Geldig',
		Expired: 'Verlopen',
		'Starts on {date}': 'Gaat in op {date}',
		'Valid until {date}': 'Geldig tot en met {date}',
		'Valid until': 'Geldig tot en met',
		'in effect since {date}': 'ingegaan op {date}',
		'View all {products}': 'Bekijk alle {products}',
		'Back to {theme}': 'Terug naar {theme}',
		'Due {date}': 'Voor {date}',
		'{count} in total': '{count} in totaal',
		'Your change is saved.': 'Uw wijziging is opgeslagen.',
		Save: 'Opslaan',
		Themes: "Thema's",
		'My contacts': 'Mijn contacten',
		'Invite someone': 'Iemand uitnodigen',
		'People and organisations you work with. With a contact you can send messages and make a plan together.':
			'Mensen en organisaties met wie u samenwerkt. Met een contact kunt u berichten sturen en samen een plan maken.',
		'Waiting for approval': 'Wacht op goedkeuring',
		'{name} wants to add you as a contact': '{name} wil u toevoegen als contact',
		'Invitation to {email}': 'Uitnodiging aan {email}',
		'Waiting for a reply': 'Wacht op reactie',
		'Someone only becomes your contact once you have both approved each other.':
			'Iemand wordt pas uw contact als u elkaar allebei heeft goedgekeurd.',
		'Requested on {date}': 'Gevraagd op {date}',
		'Not accepted': 'Niet geaccepteerd',
		'Sent on {date}': 'Verstuurd op {date}',
		Accept: 'Accepteren',
		Decline: 'Weigeren',
		'Send again': 'Opnieuw versturen',
		Withdraw: 'Intrekken',
		'Your contacts': 'Uw contacten',
		'Send message': 'Bericht sturen',
		'Message to {name}': 'Bericht aan {name}',
		'Your message': 'Uw bericht',
		'You find the conversation under Messages.':
			'U vindt het gesprek terug onder Berichten.',
		'Your message has been sent. You find the conversation under Messages.':
			'Uw bericht is verstuurd. U vindt het gesprek terug onder Berichten.',
		'Your message could not be sent. Try again.':
			'Uw bericht kon niet worden verstuurd. Probeer het opnieuw.',
		'Write a message first.': 'Schrijf eerst een bericht.',
		All: 'Alles',
		Guide: 'Begeleider',
		Contact: 'Contact',
		Organisation: 'Organisatie',
		'You have no contacts yet.': 'U heeft nog geen contacten.',
		'What does a contact see of you?': 'Wat ziet een contact van u?',
		'A contact sees your name and the messages you send them. A contact never sees your cases.':
			'Een contact ziet uw naam en de berichten die u hen stuurt. Een contact ziet nooit uw zaken.',
		'The invitation is sent.': 'De uitnodiging is verstuurd.',
		'E-mail address': 'E-mailadres',
		'Message (optional)': 'Bericht (niet verplicht)',
		'What happens after you send it?': 'Wat gebeurt er na het versturen?',
		'Invite someone to become your contact, for example a family member or someone who helps you. We send an e-mail with a personal link.':
			'Nodig iemand uit om uw contact te worden, bijvoorbeeld een familielid of iemand die u helpt. Wij sturen een e-mail met een persoonlijke link.',
		'Of the person you want to invite.': 'Van de persoon die u wilt uitnodigen.',
		'This message is in the e-mail, below your name.':
			'Dit bericht staat in de e-mail, onder uw naam.',
		'The person gets an e-mail with a link. The link works for 14 days.':
			'De persoon krijgt een e-mail met een link. De link werkt 14 dagen.',
		'With the link they create an account. The e-mail address is already filled in.':
			'Met de link maakt hij of zij een account. Het e-mailadres staat dan al ingevuld.',
		'Once the account is made you are contacts of each other. You do not have to approve anything else.':
			'Na het aanmaken van het account bent u elkaars contact. U hoeft niets meer goed te keuren.',
		'Does this person already have an account? Then they get no invitation, but a request to approve you.':
			'Heeft deze persoon al een account? Dan krijgt hij of zij geen uitnodiging, maar een verzoek om u goed te keuren.',
		'The person receives your invitation.': 'De ander ontvangt uw uitnodiging.',
		'If they have no account yet, they can create one with the link. It works for 14 days.':
			'Heeft de ander nog geen account, dan kan die er met de link een aanmaken. De link werkt 14 dagen.',
		'You become contacts once they accept.':
			'U bent contacten zodra de ander accepteert.',
		'Send invitation': 'Uitnodiging versturen',
		'Fill in a valid e-mail address.': 'Vul een geldig e-mailadres in.',
		'You have already invited this person, or you are already connected.':
			'U heeft deze persoon al uitgenodigd, of u bent al met elkaar verbonden.',
		'You sent the most invitations for today. Try again tomorrow.':
			'U heeft het maximale aantal uitnodigingen voor vandaag verstuurd. Probeer het morgen opnieuw.',
		'Code from a letter': 'Code uit een brief',
		'Did you get a letter with a code? Fill it in here. After that you see what is shared with you.':
			'Heeft u een brief met een code gekregen? Vul de code hier in. Daarna ziet u wat met u is gedeeld.',
		Code: 'Code',
		'Use the code': 'Code gebruiken',
		'The code is right. You now see what is shared with you.':
			'De code klopt. U ziet nu wat met u is gedeeld.',
		'This code is not right or no longer valid. Check the code, or ask for a new one.':
			'Deze code klopt niet of is niet meer geldig. Controleer de code of vraag een nieuwe aan.',
		'Too many attempts. Try again in an hour.':
			'Te veel pogingen. Probeer het over een uur opnieuw.',
		'You need a more secure way to sign in for this invitation.':
			'Voor deze uitnodiging moet u op een veiligere manier inloggen.',
		'Access to cases': 'Toegang tot zaken',
		'Acting for': 'Namens',
		'Add a document': 'Document toevoegen',
		'Add an e-mail address so we can tell you when something changes.':
			'Voeg een e-mailadres toe. Dan laten we u weten als er iets verandert.',
		'Add e-mail address': 'E-mailadres toevoegen',
		'Add phone number': 'Telefoonnummer toevoegen',
		Address: 'Adres',
		'Ask for access': 'Toegang aanvragen',
		'Ask for access to the cases of a company or person you act for. The organisation answers your request.':
			'Vraag toegang aan tot de zaken van een bedrijf of persoon namens wie u handelt. De organisatie beantwoordt uw aanvraag.',
		'Asked on {date}': 'Aangevraagd op {date}',
		'Branch number {number}': 'Vestigingsnummer {number}',
		Branches: 'Vestigingen',
		'By e-mail': 'Per e-mail',
		'By phone': 'Telefonisch',
		'By post': 'Per post',
		Cancel: 'Annuleren',
		Close: 'Sluiten',
		'Check the address and try again.':
			'Controleer het adres en probeer het opnieuw.',
		'Choose another preferred address first.':
			'Kies eerst een ander voorkeursadres.',
		'Closed ({count})': 'Afgerond ({count})',
		'Confirm this address first.': 'Bevestig dit adres eerst.',
		'Date of birth': 'Geboortedatum',
		Decision: 'Besluit',
		Documents: 'Documenten',
		'E-mail addresses': 'E-mailadressen',
		'Five addresses are waiting for confirmation. Confirm or remove one first.':
			'Er wachten vijf adressen op bevestiging. Bevestig of verwijder er eerst een.',
		'For {party}': 'Voor {party}',
		'Give a reason for your request.': 'Geef een reden voor uw aanvraag.',
		'Go to My account': 'Naar mijn account',
		Granted: 'Toegekend',
		'How should we contact you?': 'Hoe wilt u dat we contact met u opnemen?',
		'If you withdraw, we stop handling your request. You cannot undo this.':
			'Als u intrekt, stoppen wij met de behandeling. U kunt dit niet terugdraaien.',
		'Keep my request': 'Aanvraag houden',
		'KvK number': 'KvK-nummer',
		'Legal form': 'Rechtsvorm',
		'Loading…': 'Laden…',
		'Main branch': 'hoofdvestiging',
		'Make preferred': 'Maak voorkeursadres',
		'My account': 'Mijn account',
		'My cases': 'Mijn zaken',
		'Due by': 'Uiterlijk klaar op',
		'My details': 'Mijn gegevens',
		'Change details': 'Gegevens wijzigen',
		'Download everything': 'Alles downloaden',
		'Asking for your data…': 'Je gegevens worden aangevraagd…',
		'We are making one zip of your data. Within the hour you get an e-mail with a link to download it.':
			'We maken één zip van je gegevens. Binnen een uur krijg je een e-mail met een link om hem te downloaden.',
		'You asked for your data less than an hour ago. The link is in your e-mail.':
			'Je hebt je gegevens minder dan een uur geleden aangevraagd. De link staat in je e-mail.',
		'We have no e-mail address to send the link to. Add one first.':
			'We hebben geen e-mailadres om de link naar te sturen. Voeg er eerst een toe.',
		'Your data could not be requested. Try again later.':
			'Je gegevens konden niet worden aangevraagd. Probeer het later opnieuw.',
		'Your data is being downloaded…': 'Je gegevens worden gedownload…',
		'Your data has been downloaded.': 'Je gegevens zijn gedownload.',
		'This download link no longer works. Ask for your data again.':
			'Deze downloadlink werkt niet meer. Vraag je gegevens opnieuw aan.',
		'Messages and notifications': 'Berichten en meldingen',
		Messages: 'Berichten',
		'E-mail about a new message is on.':
			'E-mail bij een nieuw bericht staat aan.',
		'E-mail about a new message is off.':
			'E-mail bij een nieuw bericht staat uit.',
		'E-mail about a change on a case is on.':
			'E-mail bij een wijziging in een zaak staat aan.',
		'E-mail about a change on a case is off.':
			'E-mail bij een wijziging in een zaak staat uit.',
		'News is on.': 'Nieuws staat aan.',
		'News is off.': 'Nieuws staat uit.',
		'You change this under Messages.': 'Aanpassen kan bij Berichten.',
		Name: 'Naam',
		'New e-mail address': 'Nieuw e-mailadres',
		'New phone number': 'Nieuw telefoonnummer',
		'No cases yet.': 'Nog geen zaken.',
		'No closed cases.': 'Geen afgeronde zaken.',
		'No registered details were found for you.':
			'Er zijn geen geregistreerde gegevens van u gevonden.',
		'Not now': 'Niet nu',
		'Only through the portal': 'Alleen via het portaal',
		'Open ({count})': 'Lopend ({count})',
		'Phone numbers': 'Telefoonnummers',
		Preferred: 'Voorkeur',
		'Reason: {reason}': 'Reden: {reason}',
		Refused: 'Afgewezen',
		Remove: 'Verwijderen',
		'Remove my account': 'Mijn account verwijderen',
		'Report an error in these details': 'Een fout in deze gegevens melden',
		'Save my change': 'Mijn wijziging opslaan',
		'Save name': 'Naam opslaan',
		'Say whose cases you need access to.':
			'Vul in voor wiens zaken u toegang wilt.',
		'Select a case.': 'Kies een zaak.',
		'Send the link again': 'Stuur de link opnieuw',
		'Sent by you': 'Door u gestuurd',
		'Something wrong at this address?': 'Klopt er iets niet op dit adres?',
		'That did not work. Try again later.':
			'Dat is niet gelukt. Probeer het later opnieuw.',
		'The KvK lists no branches for this company.':
			'De KvK heeft geen vestigingen van dit bedrijf.',
		'The address is removed.': 'Het adres is verwijderd.',
		'The change could not be saved. Please try again.':
			'De wijziging kon niet worden opgeslagen. Probeer het opnieuw.',
		'The document could not be added. Please try again.':
			'Het document kon niet worden toegevoegd. Probeer het opnieuw.',
		'The document could not be opened. Try again later.':
			'Het document kon niet worden geopend. Probeer het later opnieuw.',
		'The number of residents at this address is not available.':
			'Het aantal bewoners op dit adres is niet beschikbaar.',
		'The phone number is added.': 'Het telefoonnummer is toegevoegd.',
		'The portal cannot show registered details for this way of signing in.':
			'Bij deze manier van inloggen kan het portaal geen geregistreerde gegevens tonen.',
		'There are no documents on this case yet.':
			'Er staan nog geen stukken bij deze zaak.',
		'There is no portal account for this sign-in.':
			'Er is geen portaalaccount voor deze inlog.',
		'These are the details the Chamber of Commerce (KvK) holds about your company.':
			'Dit zijn de gegevens die de Kamer van Koophandel (KvK) over uw bedrijf heeft.',
		'These are the details the Personal Records Database (BRP) holds about you.':
			'Dit zijn de gegevens die de Basisregistratie Personen (BRP) over u heeft.',
		'This address is already on your account.':
			'Dit adres staat al bij uw account.',
		'This answer cannot be changed from the portal.':
			'Dit antwoord kunt u niet vanuit het portaal wijzigen.',
		'This case is not yours.': 'Deze zaak is niet van u.',
		'This link is no longer valid.': 'Deze link is niet meer geldig.',
		'This organisation has too many cases to list here. Choose a narrower mandate.':
			'Deze organisatie heeft te veel zaken om hier te tonen. Kies een smallere machtiging.',
		'Trade name': 'Handelsnaam',
		'Waiting for an answer': 'Wacht op antwoord',
		'Waiting for confirmation': 'Wacht op bevestiging',
		'We sent a link to {address}. Follow it to confirm the address.':
			'We hebben een link gestuurd naar {address}. Open de link om het adres te bevestigen.',
		'Whose cases do you need access to?': 'Voor wiens zaken wilt u toegang?',
		'Why are you withdrawing? (optional)': 'Waarom trekt u in? (niet verplicht)',
		'Why do you need access?': 'Waarom hebt u toegang nodig?',
		'Withdraw request': 'Aanvraag intrekken',
		'Withdraw this request': 'Aanvraag intrekken',
		'Withdraw this request?': 'Wilt u deze aanvraag intrekken?',
		'Withdrawn on {date}.': 'Ingetrokken op {date}.',
		'We still need documents from you. Send them before {due}, and we will decide by {legal}.':
			'Wij hebben nog stukken van u nodig. Stuur ze voor {due}, dan nemen wij uiterlijk {legal} een besluit.',
		'We still need documents from you. Send them before {due}.':
			'Wij hebben nog stukken van u nodig. Stuur ze voor {due}.',
		'We still need documents from you.': 'Wij hebben nog stukken van u nodig.',
		'Your tasks could not be loaded.': 'Uw taken konden niet worden geladen.',
		'Expected decision': 'Verwacht besluit',
		'Ready by': 'Uiterlijk klaar op',
		'See the result': 'Bekijk het resultaat',
		'Please answer before {date}': 'Graag antwoord voor {date}',
		'We have your answer. The handler is looking at it.':
			'Wij hebben uw antwoord. De behandelaar kijkt ernaar.',
		'Send answer': 'Antwoord versturen',
		'Your reply': 'Uw antwoord',
		'Add documents': 'Documenten toevoegen',
		'Your answer could not be sent. Please try again.':
			'Uw antwoord kon niet worden verstuurd. Probeer het opnieuw.',
		'This question has already been dealt with.':
			'Deze vraag is al afgehandeld.',
		'Next step: {step}': 'Volgende stap: {step}',
		"The deadline of {date} passed {days} days ago. We have not made a decision yet. You may ask us for an explanation.": "De termijn van {date} is {days} dagen voorbij. Wij hebben nog geen besluit genomen. U mag ons om uitleg vragen.",
		"The deadline of my case {reference} passed on {date}. Can you explain why there is no decision yet and when I can expect it?": "De termijn van mijn zaak {reference} is op {date} verstreken. Kunt u mij uitleggen waarom er nog geen besluit is en wanneer ik het kan verwachten?",
		"Time left until the deadline of {date}: {days} days.": "Nog {days} dagen tot de termijn van {date}.",
		"Ask for an explanation": "Vraag om uitleg",
		Outcome: 'Uitkomst',
		'Yes, remove my account': 'Ja, verwijder mijn account',
		'You have no e-mail address on your account.':
			'Er staat geen e-mailadres bij uw account.',
		'You have no phone number on your account.':
			'Er staat geen telefoonnummer bij uw account.',
		'You have not asked for access yet.': 'U hebt nog geen toegang aangevraagd.',
		'Your account cannot be shown right now.':
			'Uw account kan nu niet worden getoond.',
		'Your cases could not be loaded. Try again later.':
			'Uw zaken konden niet worden geladen. Probeer het later opnieuw.',
		'Your change has been saved.': 'Uw wijziging is opgeslagen.',
		'Your choice is saved.': 'Uw keuze is opgeslagen.',
		'Your e-mail address is confirmed.': 'Uw e-mailadres is bevestigd.',
		'Your name is saved.': 'Uw naam is opgeslagen.',
		'Your portal account is removed. Your cases stay with the organisation.':
			'Uw portaalaccount wordt verwijderd. Uw zaken blijven bij de organisatie.',
		'Your preferred address is changed.': 'Uw voorkeursadres is gewijzigd.',
		'Your reason: {reason}': 'Uw reden: {reason}',
		'Your registered details cannot be shown right now.':
			'Uw geregistreerde gegevens kunnen nu niet worden getoond.',
		'Your request could not be sent. Try again later.':
			'Uw aanvraag kon niet worden verstuurd. Probeer het later opnieuw.',
		'Your request has been sent.': 'Uw aanvraag is verstuurd.',
		'Your request has been withdrawn.': 'Uw aanvraag is ingetrokken.',
		'Your requests': 'Uw aanvragen',
		'{count} people are registered at this address.':
			'Op dit adres staan {count} personen ingeschreven.',
		'1 person is registered at this address.':
			'Op dit adres staat 1 persoon ingeschreven.',
		'{name} has been added to your case.': '{name} is aan uw zaak toegevoegd.',
	},
	en: {
		'Last active {when} · signed in with the link of {date}':
			'Last active {when} · signed in with the link of {date}',
		'You sign in with a link we send to your e-mail address. There is no password to forget or to steal. A link works for 15 minutes and once.':
			'You sign in with a link we send to your e-mail address. There is no password to forget or to steal. A link works for 15 minutes and once.',
		'Signing in and security': 'Signing in and security',
		'These are the devices you are signed in on. Sign out on a device you no longer use.':
			'These are the devices you are signed in on. Sign out on a device you no longer use.',
		'Your devices could not be loaded.': 'Your devices could not be loaded.',
		'This device': 'This device',
		'Sign out': 'Sign out',
		'Sign out on {device}': 'Sign out on {device}',
		'Sign out everywhere': 'Sign out everywhere',
		'Is there a device you do not recognise? Sign out everywhere and call us.':
			'Is there a device you do not recognise? Sign out everywhere and call us.',
		'{device} is signed out.': '{device} is signed out.',
		'The device could not be signed out.': 'The device could not be signed out.',
		'Not every device could be signed out. Try again.':
			'Not every device could be signed out. Try again.',
		Phone: 'Phone',
		Tablet: 'Tablet',
		Computer: 'Computer',
		'Unknown device': 'Unknown device',
		today: 'today',
		'Last active {when} · signed in on {date}':
			'Last active {when} · signed in on {date}',
		'Last active {when}': 'Last active {when}',
		'More actions for this case': 'More actions for this case',
		'You can no longer do this on this case.':
			'You can no longer do this on this case.',
		'We have received it.': 'We have received it.',
		'We have received it. Reference {reference}.':
			'We have received it. Reference {reference}.',
		'You will find it as a case of its own in My cases.':
			'You will find it as a case of its own in My cases.',
		'How you are signed in, how we reach you and what we let you know about.':
			'How you are signed in, how we reach you and what we let you know about.',
		'Contact preferences': 'Contact preferences',
		'For example the name or the KvK number of a company':
			'For example the name or the KvK number of a company',
		'Send the invitation': 'Send the invitation',
		'Who may arrange matters for you, and for whom you arrange matters.':
			'Who may arrange matters for you, and for whom you arrange matters.',
		'Who may arrange matters for you?': 'Who may arrange matters for you?',
		'Authorise someone': 'Authorise someone',
		'Nobody may arrange matters for you yet.':
			'Nobody may arrange matters for you yet.',
		Who: 'Who',
		'What may this person arrange': 'What may this person arrange',
		'Until when': 'Until when',
		Status: 'Status',
		Action: 'Action',
		'A mandate counts only once the other person signs in and accepts the invitation.':
			'A mandate counts only once the other person signs in and accepts the invitation.',
		Active: 'Active',
		Revoke: 'Revoke',
		'Withdraw invitation': 'Withdraw invitation',
		'All cases': 'All cases',
		'No end date': 'No end date',
		'On whose behalf you work': 'On whose behalf you work',
		'Do you choose a company or person? Then My cases shows their cases.':
			'Do you choose a company or person? Then My cases shows their cases.',
		'Your mandate for {party}': 'Your mandate for {party}',
		'given by {party} on {date}': 'given by {party} on {date}',
		'given by {organisation} on {date}': 'given by {organisation} on {date}',
		'given by {party}': 'given by {party}',
		'given by {organisation}': 'given by {organisation}',
		'Reaches: the company only': 'Reaches: the company only',
		'Reaches: the company and the organisation below it':
			'Reaches: the company and the organisation below it',
		'Reaches: the company and the {count} organisations below it':
			'Reaches: the company and the {count} organisations below it',
		'level {level}, the organisation of the mandate':
			'level {level}, the organisation of the mandate',
		'level {level}, below it': 'level {level}, below it',
		'Whether you see a case of an organisation below it is decided by the case app for each kind of case. Such a case always says which organisation it belongs to.':
			'Whether you see a case of an organisation below it is decided by the case app for each kind of case. Such a case always says which organisation it belongs to.',
		'The organisations below it could not be read. Try again later.':
			'The organisations below it could not be read. Try again later.',
		'Stop mandate': 'Stop mandate',
		'Stop this mandate? You can no longer act for them.':
			'Stop this mandate? You can no longer act for them.',
		'We send an invitation by e-mail. The mandate counts only once this person signs in and accepts the invitation.':
			'We send an invitation by e-mail. The mandate counts only once this person signs in and accepts the invitation.',
		'What may this person arrange?': 'What may this person arrange?',
		'Only these kinds of case': 'Only these kinds of case',
		'Until when?': 'Until when?',
		'(optional)': '(optional)',
		'For example 31 12 2026': 'For example 31 12 2026',
		Day: 'Day',
		Month: 'Month',
		Year: 'Year',
		'Fill in an end date after today, or leave it empty.':
			'Fill in an end date after today, or leave it empty.',
		'Choose at least one kind of case.': 'Choose at least one kind of case.',
		'The invitation could not be sent. Try again later.':
			'The invitation could not be sent. Try again later.',
		'Mandates through DigiD Machtigen': 'Mandates through DigiD Machtigen',
		'Did you authorise someone through DigiD Machtigen? You do not see that mandate here. You arrange and view it on digid.nl.':
			'Did you authorise someone through DigiD Machtigen? You do not see that mandate here. You arrange and view it on digid.nl.',
		'What do I need to arrange': 'What do I need to arrange',
		'View all tasks ({count})': 'View all tasks ({count})',
		'What can I arrange': 'What can I arrange',
		'My {products}': 'My {products}',
		products: 'products',
		'Nothing for you at {theme} right now.':
			'Nothing for you at {theme} right now.',
		Valid: 'Valid',
		Expired: 'Expired',
		'Starts on {date}': 'Starts on {date}',
		'Valid until {date}': 'Valid until {date}',
		'Valid until': 'Valid until',
		'in effect since {date}': 'in effect since {date}',
		'View all {products}': 'View all {products}',
		'Back to {theme}': 'Back to {theme}',
		'Due {date}': 'Due {date}',
		'{count} in total': '{count} in total',
		'Your change is saved.': 'Your change is saved.',
		Save: 'Save',
		Themes: 'Themes',
		'My contacts': 'My contacts',
		'Invite someone': 'Invite someone',
		'People and organisations you work with. With a contact you can send messages and make a plan together.':
			'People and organisations you work with. With a contact you can send messages and make a plan together.',
		'Waiting for approval': 'Waiting for approval',
		'{name} wants to add you as a contact':
			'{name} wants to add you as a contact',
		'Invitation to {email}': 'Invitation to {email}',
		'Waiting for a reply': 'Waiting for a reply',
		'Someone only becomes your contact once you have both approved each other.':
			'Someone only becomes your contact once you have both approved each other.',
		'Requested on {date}': 'Requested on {date}',
		'Not accepted': 'Not accepted',
		'Sent on {date}': 'Sent on {date}',
		Accept: 'Accept',
		Decline: 'Decline',
		'Send again': 'Send again',
		Withdraw: 'Withdraw',
		'Your contacts': 'Your contacts',
		'Send message': 'Send message',
		'Message to {name}': 'Message to {name}',
		'Your message': 'Your message',
		'You find the conversation under Messages.':
			'You find the conversation under Messages.',
		'Your message has been sent. You find the conversation under Messages.':
			'Your message has been sent. You find the conversation under Messages.',
		'Your message could not be sent. Try again.':
			'Your message could not be sent. Try again.',
		'Write a message first.': 'Write a message first.',
		All: 'All',
		Guide: 'Guide',
		Contact: 'Contact',
		Organisation: 'Organisation',
		'You have no contacts yet.': 'You have no contacts yet.',
		'What does a contact see of you?': 'What does a contact see of you?',
		'A contact sees your name and the messages you send them. A contact never sees your cases.':
			'A contact sees your name and the messages you send them. A contact never sees your cases.',
		'The invitation is sent.': 'The invitation is sent.',
		'E-mail address': 'E-mail address',
		'Message (optional)': 'Message (optional)',
		'What happens after you send it?': 'What happens after you send it?',
		'Invite someone to become your contact, for example a family member or someone who helps you. We send an e-mail with a personal link.':
			'Invite someone to become your contact, for example a family member or someone who helps you. We send an e-mail with a personal link.',
		'Of the person you want to invite.': 'Of the person you want to invite.',
		'This message is in the e-mail, below your name.':
			'This message is in the e-mail, below your name.',
		'The person gets an e-mail with a link. The link works for 14 days.':
			'The person gets an e-mail with a link. The link works for 14 days.',
		'With the link they create an account. The e-mail address is already filled in.':
			'With the link they create an account. The e-mail address is already filled in.',
		'Once the account is made you are contacts of each other. You do not have to approve anything else.':
			'Once the account is made you are contacts of each other. You do not have to approve anything else.',
		'Does this person already have an account? Then they get no invitation, but a request to approve you.':
			'Does this person already have an account? Then they get no invitation, but a request to approve you.',
		'The person receives your invitation.':
			'The person receives your invitation.',
		'If they have no account yet, they can create one with the link. It works for 14 days.':
			'If they have no account yet, they can create one with the link. It works for 14 days.',
		'You become contacts once they accept.':
			'You become contacts once they accept.',
		'Send invitation': 'Send invitation',
		'Fill in a valid e-mail address.': 'Fill in a valid e-mail address.',
		'You have already invited this person, or you are already connected.':
			'You have already invited this person, or you are already connected.',
		'You sent the most invitations for today. Try again tomorrow.':
			'You sent the most invitations for today. Try again tomorrow.',
		'Code from a letter': 'Code from a letter',
		'Did you get a letter with a code? Fill it in here. After that you see what is shared with you.':
			'Did you get a letter with a code? Fill it in here. After that you see what is shared with you.',
		Code: 'Code',
		'Use the code': 'Use the code',
		'The code is right. You now see what is shared with you.':
			'The code is right. You now see what is shared with you.',
		'This code is not right or no longer valid. Check the code, or ask for a new one.':
			'This code is not right or no longer valid. Check the code, or ask for a new one.',
		'Too many attempts. Try again in an hour.':
			'Too many attempts. Try again in an hour.',
		'You need a more secure way to sign in for this invitation.':
			'You need a more secure way to sign in for this invitation.',
		'Access to cases': 'Access to cases',
		'Acting for': 'Acting for',
		'Add a document': 'Add a document',
		'Add an e-mail address so we can tell you when something changes.':
			'Add an e-mail address so we can tell you when something changes.',
		'Add e-mail address': 'Add e-mail address',
		'Add phone number': 'Add phone number',
		Address: 'Address',
		'Ask for access': 'Ask for access',
		'Ask for access to the cases of a company or person you act for. The organisation answers your request.':
			'Ask for access to the cases of a company or person you act for. The organisation answers your request.',
		'Asked on {date}': 'Asked on {date}',
		'Branch number {number}': 'Branch number {number}',
		Branches: 'Branches',
		'By e-mail': 'By e-mail',
		'By phone': 'By phone',
		'By post': 'By post',
		Cancel: 'Cancel',
		Close: 'Close',
		'Check the address and try again.': 'Check the address and try again.',
		'Choose another preferred address first.':
			'Choose another preferred address first.',
		'Closed ({count})': 'Closed ({count})',
		'Confirm this address first.': 'Confirm this address first.',
		'Date of birth': 'Date of birth',
		Decision: 'Decision',
		Documents: 'Documents',
		'E-mail addresses': 'E-mail addresses',
		'Five addresses are waiting for confirmation. Confirm or remove one first.':
			'Five addresses are waiting for confirmation. Confirm or remove one first.',
		'For {party}': 'For {party}',
		'Give a reason for your request.': 'Give a reason for your request.',
		'Go to My account': 'Go to My account',
		Granted: 'Granted',
		'How should we contact you?': 'How should we contact you?',
		'If you withdraw, we stop handling your request. You cannot undo this.':
			'If you withdraw, we stop handling your request. You cannot undo this.',
		'Keep my request': 'Keep my request',
		'KvK number': 'KvK number',
		'Legal form': 'Legal form',
		'Loading…': 'Loading…',
		'Main branch': 'Main branch',
		'Make preferred': 'Make preferred',
		'My account': 'My account',
		'My cases': 'My cases',
		'Due by': 'Due by',
		'My details': 'My details',
		'Change details': 'Change details',
		'Download everything': 'Download everything',
		'Asking for your data…': 'Asking for your data…',
		'We are making one zip of your data. Within the hour you get an e-mail with a link to download it.':
			'We are making one zip of your data. Within the hour you get an e-mail with a link to download it.',
		'You asked for your data less than an hour ago. The link is in your e-mail.':
			'You asked for your data less than an hour ago. The link is in your e-mail.',
		'We have no e-mail address to send the link to. Add one first.':
			'We have no e-mail address to send the link to. Add one first.',
		'Your data could not be requested. Try again later.':
			'Your data could not be requested. Try again later.',
		'Your data is being downloaded…': 'Your data is being downloaded…',
		'Your data has been downloaded.': 'Your data has been downloaded.',
		'This download link no longer works. Ask for your data again.':
			'This download link no longer works. Ask for your data again.',
		'Messages and notifications': 'Messages and notifications',
		Messages: 'Messages',
		'E-mail about a new message is on.': 'E-mail about a new message is on.',
		'E-mail about a new message is off.': 'E-mail about a new message is off.',
		'E-mail about a change on a case is on.':
			'E-mail about a change on a case is on.',
		'E-mail about a change on a case is off.':
			'E-mail about a change on a case is off.',
		'News is on.': 'News is on.',
		'News is off.': 'News is off.',
		'You change this under Messages.': 'You change this under Messages.',
		Name: 'Name',
		'New e-mail address': 'New e-mail address',
		'New phone number': 'New phone number',
		'No cases yet.': 'No cases yet.',
		'No closed cases.': 'No closed cases.',
		'No registered details were found for you.':
			'No registered details were found for you.',
		'Not now': 'Not now',
		'Only through the portal': 'Only through the portal',
		'Open ({count})': 'Open ({count})',
		'Phone numbers': 'Phone numbers',
		Preferred: 'Preferred',
		'Reason: {reason}': 'Reason: {reason}',
		Refused: 'Refused',
		Remove: 'Remove',
		'Remove my account': 'Remove my account',
		'Report an error in these details': 'Report an error in these details',
		'Save my change': 'Save my change',
		'Save name': 'Save name',
		'Say whose cases you need access to.': 'Say whose cases you need access to.',
		'Select a case.': 'Select a case.',
		'Send the link again': 'Send the link again',
		'Sent by you': 'Sent by you',
		'Something wrong at this address?': 'Something wrong at this address?',
		'That did not work. Try again later.': 'That did not work. Try again later.',
		'The KvK lists no branches for this company.':
			'The KvK lists no branches for this company.',
		'The address is removed.': 'The address is removed.',
		'The change could not be saved. Please try again.':
			'The change could not be saved. Please try again.',
		'The document could not be added. Please try again.':
			'The document could not be added. Please try again.',
		'The document could not be opened. Try again later.':
			'The document could not be opened. Try again later.',
		'The number of residents at this address is not available.':
			'The number of residents at this address is not available.',
		'The phone number is added.': 'The phone number is added.',
		'The portal cannot show registered details for this way of signing in.':
			'The portal cannot show registered details for this way of signing in.',
		'There are no documents on this case yet.':
			'There are no documents on this case yet.',
		'There is no portal account for this sign-in.':
			'There is no portal account for this sign-in.',
		'These are the details the Chamber of Commerce (KvK) holds about your company.':
			'These are the details the Chamber of Commerce (KvK) holds about your company.',
		'These are the details the Personal Records Database (BRP) holds about you.':
			'These are the details the Personal Records Database (BRP) holds about you.',
		'This address is already on your account.':
			'This address is already on your account.',
		'This answer cannot be changed from the portal.':
			'This answer cannot be changed from the portal.',
		'This case is not yours.': 'This case is not yours.',
		'This link is no longer valid.': 'This link is no longer valid.',
		'This organisation has too many cases to list here. Choose a narrower mandate.':
			'This organisation has too many cases to list here. Choose a narrower mandate.',
		'Trade name': 'Trade name',
		'Waiting for an answer': 'Waiting for an answer',
		'Waiting for confirmation': 'Waiting for confirmation',
		'We sent a link to {address}. Follow it to confirm the address.':
			'We sent a link to {address}. Follow it to confirm the address.',
		'Whose cases do you need access to?': 'Whose cases do you need access to?',
		'Why are you withdrawing? (optional)': 'Why are you withdrawing? (optional)',
		'Why do you need access?': 'Why do you need access?',
		'Withdraw request': 'Withdraw request',
		'Withdraw this request': 'Withdraw this request',
		'Withdraw this request?': 'Withdraw this request?',
		'Withdrawn on {date}.': 'Withdrawn on {date}.',
		'We still need documents from you. Send them before {due}, and we will decide by {legal}.':
			'We still need documents from you. Send them before {due}, and we will decide by {legal}.',
		'We still need documents from you. Send them before {due}.':
			'We still need documents from you. Send them before {due}.',
		'We still need documents from you.': 'We still need documents from you.',
		'Your tasks could not be loaded.': 'Your tasks could not be loaded.',
		'Expected decision': 'Expected decision',
		'Ready by': 'Ready by',
		'See the result': 'See the result',
		'Please answer before {date}': 'Please answer before {date}',
		'We have your answer. The handler is looking at it.':
			'We have your answer. The handler is looking at it.',
		'Send answer': 'Send answer',
		'Your reply': 'Your reply',
		'Add documents': 'Add documents',
		'Your answer could not be sent. Please try again.':
			'Your answer could not be sent. Please try again.',
		'This question has already been dealt with.':
			'This question has already been dealt with.',
		'Next step: {step}': 'Next step: {step}',
		"The deadline of {date} passed {days} days ago. We have not made a decision yet. You may ask us for an explanation.": "The deadline of {date} passed {days} days ago. We have not made a decision yet. You may ask us for an explanation.",
		"The deadline of my case {reference} passed on {date}. Can you explain why there is no decision yet and when I can expect it?": "The deadline of my case {reference} passed on {date}. Can you explain why there is no decision yet and when I can expect it?",
		"Time left until the deadline of {date}: {days} days.": "Time left until the deadline of {date}: {days} days.",
		"Ask for an explanation": "Ask for an explanation",
		Outcome: 'Outcome',
		'Yes, remove my account': 'Yes, remove my account',
		'You have no e-mail address on your account.':
			'You have no e-mail address on your account.',
		'You have no phone number on your account.':
			'You have no phone number on your account.',
		'You have not asked for access yet.': 'You have not asked for access yet.',
		'Your account cannot be shown right now.':
			'Your account cannot be shown right now.',
		'Your cases could not be loaded. Try again later.':
			'Your cases could not be loaded. Try again later.',
		'Your change has been saved.': 'Your change has been saved.',
		'Your choice is saved.': 'Your choice is saved.',
		'Your e-mail address is confirmed.': 'Your e-mail address is confirmed.',
		'Your name is saved.': 'Your name is saved.',
		'Your portal account is removed. Your cases stay with the organisation.':
			'Your portal account is removed. Your cases stay with the organisation.',
		'Your preferred address is changed.': 'Your preferred address is changed.',
		'Your reason: {reason}': 'Your reason: {reason}',
		'Your registered details cannot be shown right now.':
			'Your registered details cannot be shown right now.',
		'Your request could not be sent. Try again later.':
			'Your request could not be sent. Try again later.',
		'Your request has been sent.': 'Your request has been sent.',
		'Your request has been withdrawn.': 'Your request has been withdrawn.',
		'Your requests': 'Your requests',
		'{count} people are registered at this address.':
			'{count} people are registered at this address.',
		'1 person is registered at this address.':
			'1 person is registered at this address.',
		'{name} has been added to your case.': '{name} has been added to your case.',
	},
}
