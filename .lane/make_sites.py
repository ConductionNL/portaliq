"""Writes lib/Settings/sites/mijn-conduction.json and mijn-commonground.json."""
import json

# Contributions and sections these portals do not use. A contribution not named in
# residentMenu.groups keeps its place in the site's own groups, so it is left out here.
LEAVE_OUT = [
    "cases", "tasks", "access",
    "decidiq:citizenReactions", "decidiq:citizenVotes", "decidiq:citizenBudgetProposals",
    "decidiq:citizenNotifications", "decidiq:citizenSubscriptions", "decidiq:publicCalendar",
    "decidiq:publicBroadcasts", "decidiq:motionsOpenForAdvice",
    "opencatalogi:dossiers", "opencatalogi:zoekopdrachten",
    "pipelinq:requests", "pipelinq:complaints", "pipelinq:questions", "pipelinq:myQuestions",
    "pipelinq:ownRequests", "pipelinq:ownComplaints", "pipelinq:customerLoyalty",
    "pipelinq:customerBookings", "pipelinq:quotes", "pipelinq:leads",
    "zaakafhandelapp:citizenZaken", "zaakafhandelapp:citizenTaken", "zaakafhandelapp:citizenBerichten",
    "shillinq:invoices", "shillinq:projectInvoices", "shillinq:quotes", "shillinq:salesOrders",
    "shillinq:contracts", "shillinq:paymentRequests", "shillinq:requestPayments",
    "shillinq:subscriptions",
    "planninq:clientProjects", "planninq:clientAppointments",
]


def w(wid, key, x, y, width, height, props):
    return {"id": wid, "widgetKey": key, "gridX": x, "gridY": y, "gridWidth": width,
            "gridHeight": height, "props": props}


def page(route, locale, title, summary, widgets, bands=True):
    body = {"type": "grid", "widgets": widgets}
    if bands:
        body = {"type": "grid", "bands": [{"from": 0, "to": 4, "tone": "primary-light"}], "widgets": widgets}
    return {"route": route, "title": title, "summary": summary, "status": "published",
            "locale": locale, "body": body}


def menu(locale, title, position, items):
    return {"locale": locale, "title": title, "position": position,
            "items": [{"order": i + 1, "name": n, "link": l} for i, (n, l) in enumerate(items)]}


# ---------------------------------------------------------------- mijn-conduction
def conduction_start(locale):
    t = {
        "nl": {
            "title": "Mijn Conduction",
            "summary": "Het portaal voor klanten van Conduction: je omgeving, je tickets en je afspraken op één plek.",
            "lead": "Je omgeving, je tickets en je afspraken op één plek.",
            "text": "Het portaal voor klanten van Conduction. Zie wat er draait, vraag hulp en volg elke afspraak.",
            "points": [
                "Zie wat er draait: apps, versies, updates en uptime van je omgeving.",
                "Vraag hulp: een ticket met een afspraak over de reactietijd, altijd zichtbaar.",
                "Alles op papier: contract, SLA, verwerkersovereenkomst en facturen in één map.",
            ],
            "trust": "ISO 27001. Gehost in Nederland.",
            "card": "Inloggen",
            "intro": "Gebruik het account van je organisatie of je e-mailadres. Na het inloggen vragen we een code uit je authenticator.",
            "button": "Inloggen",
            "note": "Nog geen account? Vraag de beheerder van je organisatie om een uitnodiging, of mail ons.",
            "noteLink": "Mail info@conduction.nl",
        },
        "en": {
            "title": "Mijn Conduction",
            "summary": "The portal for Conduction's clients: your environment, your tickets and your agreements in one place.",
            "lead": "Your environment, your tickets and your agreements in one place.",
            "text": "The portal for Conduction's clients. See what runs, ask for help and follow every agreement.",
            "points": [
                "See what runs: apps, versions, updates and uptime of your environment.",
                "Ask for help: a ticket with an agreed response time, always in view.",
                "Everything on paper: contract, SLA, processing agreement and invoices in one folder.",
            ],
            "trust": "ISO 27001. Hosted in the Netherlands.",
            "card": "Log in",
            "intro": "Use your organisation's account or your e-mail address. After you log in we ask for a code from your authenticator.",
            "button": "Log in",
            "note": "No account yet? Ask your organisation's administrator for an invitation, or mail us.",
            "noteLink": "Mail info@conduction.nl",
        },
    }[locale]
    return page("/", locale, t["title"], t["summary"], [
        w("mc-start-01-heading", "nlHeading", 0, 0, 7, 1, {"text": t["title"], "level": 1}),
        w("mc-start-02-lead", "nlParagraph", 0, 1, 7, 1, {"text": t["lead"] + " " + t["text"], "lead": True}),
        w("mc-start-03-points", "nlList", 0, 2, 7, 1, {"display": "checks", "items": t["points"]}),
        w("mc-start-04-trust", "nlParagraph", 0, 3, 7, 1, {"text": t["trust"]}),
        w("mc-start-05-signin", "nlSignIn", 7, 0, 5, 4, {
            "heading": t["card"], "display": "card", "tone": "outline", "intro": t["intro"],
            "buttonLabel": t["button"], "note": t["note"],
            "noteLink": {"label": t["noteLink"], "href": "mailto:info@conduction.nl"},
        }),
    ])


mijn_conduction = {
    "$comment": "The client portal of Conduction at mijn.conduction.nl, after the boards conduction/PtHeader, PtFooter, PtSignIn, PtHome, PtTickets, PtDocuments, PtMessages and PtTeam (design-system main ed177448). Runs beside mijn-commonground on one instance (cloud.conduction.nl): see docs/operations/two-client-portals-on-one-instance.md. Read by ExampleSiteInstaller for `occ portaliq:example-site:install mijn-conduction`. The host is not claimed here: an operator adds and verifies mijn.conduction.nl on the portal. Tickets are pipelinq clientRequests, contracts pipelinq clientContracts, invoices shillinq salesInvoices, messages the portal inbox. The pages Omgeving and Team of the header, and the request for an app, wait for the changes client-environment-status, client-organisation-users and client-plan-order; until then the menu shows only what is built.",
    "id": "mijn-conduction",
    "name": "Mijn Conduction",
    "description": "The client portal of Conduction: a client sees their tickets, documents, invoices and messages, in the conduction-new house style.",
    "portal": {
        "slug": "mijn-conduction",
        "title": "Mijn Conduction",
        "organisation": "conduction",
        "bindsDefaultOrganisation": True,
        "status": "published",
        "kind": "site",
        "theme": "conduction-new",
        "domains": [],
        "locales": ["nl", "en"],
        "authentication": {
            "modes": ["public", "nextcloud"],
            "minTrust": "low",
            "modeLabels": {
                "nextcloud": {
                    "title": "Met je e-mailadres",
                    "text": "Voor klanten die een account kregen van Conduction of van de beheerder in hun organisatie.",
                    "button": "Inloggen",
                    "icon": "none",
                    "form": "password",
                    "userLabel": "E-mailadres",
                    "userPlaceholder": "naam@organisatie.nl",
                    "passwordLabel": "Wachtwoord",
                    "lostPasswordLabel": "Vergeten?",
                }
            },
            "signInPage": {
                "title": "Inloggen op Mijn Conduction",
                "intro": "Gebruik het account van je organisatie of je e-mailadres.",
            },
            "translations": {
                "en": {
                    "modeLabels": {
                        "nextcloud": {
                            "title": "With your e-mail address",
                            "text": "For clients who got an account from Conduction or from the administrator in their organisation.",
                            "button": "Log in",
                            "userLabel": "E-mail address",
                            "userPlaceholder": "name@organisation.nl",
                            "passwordLabel": "Password",
                            "lostPasswordLabel": "Forgot it?",
                        }
                    },
                    "signInPage": {
                        "title": "Log in to Mijn Conduction",
                        "intro": "Use your organisation's account or your e-mail address.",
                    },
                }
            },
        },
        "accountLabel": "Mijn Conduction",
        "help": {
            "intro": "Hulp nodig?",
            "phone": "085 303 6840",
            "hours": "Support op werkdagen van 8.30 tot 17.30 uur. Storingen dag en nacht.",
            "email": "info@conduction.nl",
        },
        "residentMenu": {
            "inHeader": True,
            "groups": [
                {"title": "Overzicht", "titles": {"en": "Overview"}, "items": ["overview"]},
                {"title": "Tickets", "titles": {"en": "Tickets"}, "items": ["pipelinq:clientRequests"]},
                {"title": "Documenten", "titles": {"en": "Documents"}, "items": ["pipelinq:clientContracts", "shillinq:salesInvoices"]},
                {"title": "Berichten", "titles": {"en": "Messages"}, "items": ["inbox"]},
                {"title": "Account en team", "titles": {"en": "Account and team"}, "items": ["details", "account"]},
            ],
            "labels": {
                "pipelinq:clientRequests": {"nl": "Tickets", "en": "Tickets"},
                "pipelinq:clientContracts": {"nl": "Contracten", "en": "Contracts"},
                "shillinq:salesInvoices": {"nl": "Facturen", "en": "Invoices"},
            },
            "leaveOut": LEAVE_OUT + ["pipelinq:clientComplaints", "pipelinq:clientContactmoments"],
        },
        "footer": {
            "description": "Vraag over je omgeving, je tickets of je contract? Bel of mail ons, we helpen je graag.",
            "colophon": "Conduction B.V.",
            "cta": {"label": "Naar support", "href": "https://www.conduction.nl/support/"},
            "contact": {
                "title": "Contact",
                "lines": [
                    {"text": "085 303 6840", "href": "tel:+31853036840"},
                    {"text": "info@conduction.nl", "href": "mailto:info@conduction.nl"},
                    {"text": "Support op werkdagen van 8.30 tot 17.30 uur"},
                    {"text": "Storingen dag en nacht"},
                ],
            },
            "translations": {
                "en": {
                    "description": "A question about your environment, your tickets or your contract? Call or mail us, we are happy to help.",
                    "cta": {"label": "To support"},
                    "contact": {
                        "title": "Contact",
                        "lines": [
                            {"text": "085 303 6840", "href": "tel:+31853036840"},
                            {"text": "info@conduction.nl", "href": "mailto:info@conduction.nl"},
                            {"text": "Support on working days from 8.30 to 17.30"},
                            {"text": "Outages day and night"},
                        ],
                    },
                }
            },
        },
    },
    "forms": [],
    "menus": [
        menu("nl", "Hulp en voorwaarden", 1, [
            ("Support", "https://www.conduction.nl/support/"),
            ("Documentatie", "https://docs.conduction.nl/"),
            ("Privacy", "https://www.conduction.nl/privacy/"),
            ("Voorwaarden", "https://www.conduction.nl/terms/"),
        ]),
        menu("en", "Help and terms", 1, [
            ("Support", "https://www.conduction.nl/support/"),
            ("Documentation", "https://docs.conduction.nl/"),
            ("Privacy", "https://www.conduction.nl/privacy/"),
            ("Terms", "https://www.conduction.nl/terms/"),
        ]),
    ],
    "pages": [conduction_start("nl"), conduction_start("en")],
    "news": [],
    "glossary": [],
}


# ---------------------------------------------------------------- mijn-commonground
CG = "https://commonground.nu"


def commonground_start(locale):
    t = {
        "nl": {
            "title": "Mijn commonground.nu",
            "summary": "Het portaal van je DAWO-omgeving: je gebruikers, je apps, je updates, je tickets en je contract op één plek.",
            "lead": "Het portaal van je DAWO-omgeving. Eén plek voor je gebruikers, je apps, je updates, je tickets en je contract.",
            "points": [
                "Zie in één oogopslag of alles werkt.",
                "Nodig collega's uit en beheer groepen.",
                "Zet apps aan, volg updates, open een ticket.",
            ],
            "powered": "powered by Conduction",
            "card": "Inloggen",
            "intro": "Je logt in met het account van je organisatie. Werkt dat niet, dan kun je verder met je e-mailadres. Je account is beveiligd met een tweede stap.",
            "button": "Inloggen",
            "note": "Nog geen omgeving? Vraag er een aan.",
            "noteLink": "Omgeving aanvragen",
        },
        "en": {
            "title": "Mijn commonground.nu",
            "summary": "The portal of your DAWO environment: your users, your apps, your updates, your tickets and your contract in one place.",
            "lead": "The portal of your DAWO environment. One place for your users, your apps, your updates, your tickets and your contract.",
            "points": [
                "See at a glance whether everything works.",
                "Invite colleagues and manage groups.",
                "Turn apps on, follow updates, open a ticket.",
            ],
            "powered": "powered by Conduction",
            "card": "Log in",
            "intro": "You log in with your organisation's account. If that does not work, you can go on with your e-mail address. Your account is protected by a second step.",
            "button": "Log in",
            "note": "No environment yet? Ask for one.",
            "noteLink": "Ask for an environment",
        },
    }[locale]
    return page("/", locale, t["title"], t["summary"], [
        w("mcg-start-01-heading", "nlHeading", 0, 0, 7, 1, {"text": t["title"], "level": 1}),
        w("mcg-start-02-lead", "nlParagraph", 0, 1, 7, 1, {"text": t["lead"], "lead": True}),
        w("mcg-start-03-points", "nlList", 0, 2, 7, 1, {"display": "checks", "items": t["points"]}),
        w("mcg-start-04-powered", "nlParagraph", 0, 3, 7, 1, {"text": t["powered"]}),
        w("mcg-start-05-signin", "nlSignIn", 7, 0, 5, 4, {
            "heading": t["card"], "display": "card", "tone": "outline", "intro": t["intro"],
            "buttonLabel": t["button"], "note": t["note"],
            "noteLink": {"label": t["noteLink"], "href": CG + "/aanvragen"},
        }),
    ])


mijn_commonground = {
    "$comment": "The client portal of commonground.nu at mijn.commonground.nu, after the boards commonground/PtHeader, PtFooter, PtSignIn, PtStart, PtTickets and PtInvoices (design-system main ed177448). Runs beside mijn-conduction on one instance (cloud.conduction.nl): see docs/operations/two-client-portals-on-one-instance.md. Read by ExampleSiteInstaller for `occ portaliq:example-site:install mijn-commonground`. The host is not claimed here: an operator adds and verifies mijn.commonground.nu on the portal. The surface names no operator or hosting partner; its mark is powered by Conduction. The main menu links to the public commonground.nu site, which is built separately; its paths are the contract with that site. The pages Omgeving en apps, Gebruikers en groepen and Bestellen of uitbreiden of the header wait for the changes client-environment-status, client-organisation-users and client-plan-order; until then the menu shows only what is built. The theme set commonground lands with thematiq; until it does the portal renders unthemed and logs the missing theme.",
    "id": "mijn-commonground",
    "name": "Mijn commonground.nu",
    "description": "The client portal of commonground.nu: a client sees their tickets, invoices and contract, in the commonground house style.",
    "portal": {
        "slug": "mijn-commonground",
        "title": "Mijn commonground.nu",
        "organisation": "conduction",
        "bindsDefaultOrganisation": True,
        "status": "published",
        "kind": "site",
        "theme": "commonground",
        "domains": [],
        "locales": ["nl", "en"],
        "authentication": {
            "modes": ["public", "nextcloud"],
            "minTrust": "low",
            "modeLabels": {
                "nextcloud": {
                    "title": "Met je e-mailadres",
                    "text": "Werkt inloggen met je organisatie niet? Log dan in met je e-mailadres en wachtwoord.",
                    "button": "Inloggen",
                    "icon": "none",
                    "form": "password",
                    "userLabel": "E-mailadres",
                    "userPlaceholder": "naam@gemeente.nl",
                    "passwordLabel": "Wachtwoord",
                    "lostPasswordLabel": "Wachtwoord vergeten?",
                }
            },
            "signInPage": {
                "title": "Inloggen op Mijn commonground.nu",
                "intro": "Je logt in met het account van je organisatie. Werkt dat niet, dan kun je verder met je e-mailadres.",
            },
            "translations": {
                "en": {
                    "modeLabels": {
                        "nextcloud": {
                            "title": "With your e-mail address",
                            "text": "Does logging in with your organisation not work? Then log in with your e-mail address and password.",
                            "button": "Log in",
                            "userLabel": "E-mail address",
                            "userPlaceholder": "name@municipality.nl",
                            "passwordLabel": "Password",
                            "lostPasswordLabel": "Forgot your password?",
                        }
                    },
                    "signInPage": {
                        "title": "Log in to Mijn commonground.nu",
                        "intro": "You log in with your organisation's account. If that does not work, you can go on with your e-mail address.",
                    },
                }
            },
        },
        "accountLabel": "Mijn omgeving",
        "accountLabels": {"en": "My environment"},
        "help": {
            "intro": "Hulp nodig?",
            "hours": "Werkdagen van 8.00 tot 18.00 uur. Storingen meld je dag en nacht met een ticket.",
            "email": "support@commonground.nu",
        },
        "residentMenu": {
            "inHeader": True,
            "groups": [
                {"title": "Overzicht", "titles": {"en": "Overview"}, "items": ["overview"]},
                {"title": "Tickets", "titles": {"en": "Tickets"}, "items": ["pipelinq:clientRequests"]},
                {"title": "Facturen en contract", "titles": {"en": "Invoices and contract"}, "items": ["shillinq:salesInvoices", "pipelinq:clientContracts"]},
            ],
            "labels": {
                "pipelinq:clientRequests": {"nl": "Tickets", "en": "Tickets"},
                "pipelinq:clientContracts": {"nl": "Contract", "en": "Contract"},
                "shillinq:salesInvoices": {"nl": "Facturen", "en": "Invoices"},
            },
            "leaveOut": LEAVE_OUT + ["pipelinq:clientComplaints", "pipelinq:clientContactmoments"],
        },
        "footer": {
            "description": "Vraag over je omgeving, je gebruikers of je contract? Mail ons, we helpen je graag.",
            "colophon": "Common Ground is het programma van de Vereniging van Nederlandse Gemeenten. commonground.nu wordt aangeboden door Conduction B.V. powered by Conduction",
            "cta": {"label": "Contact en openingstijden", "href": CG + "/contact"},
            "contact": {
                "title": "Contact",
                "lines": [
                    {"text": "support@commonground.nu", "href": "mailto:support@commonground.nu"},
                    {"text": "Werkdagen 8.00 tot 18.00 uur"},
                    {"text": "Storingen: 24 uur per dag"},
                ],
            },
            "translations": {
                "en": {
                    "description": "A question about your environment, your users or your contract? Mail us, we are happy to help.",
                    "colophon": "Common Ground is the programme of the Association of Netherlands Municipalities. commonground.nu is offered by Conduction B.V. powered by Conduction",
                    "cta": {"label": "Contact and opening hours"},
                    "contact": {
                        "title": "Contact",
                        "lines": [
                            {"text": "support@commonground.nu", "href": "mailto:support@commonground.nu"},
                            {"text": "Working days 8.00 to 18.00"},
                            {"text": "Outages: 24 hours a day"},
                        ],
                    },
                }
            },
        },
    },
    "forms": [],
    "menus": [
        menu("nl", "Hoofdmenu", 0, [
            ("Wat je krijgt", CG + "/wat-je-krijgt"),
            ("De apps", CG + "/apps"),
            ("Pakketten", CG + "/pakketten"),
            ("Hoe het werkt", CG + "/hoe-het-werkt"),
            ("Vertrouwen", CG + "/vertrouwen"),
        ]),
        menu("nl", "Snel naar", 1, [
            ("Omgeving bestellen", CG + "/pakketten"),
            ("Facturen", "/mijn/shillinq/salesInvoices"),
            ("De apps van DAWO", CG + "/apps"),
        ]),
        menu("nl", "Over deze website", 1, [
            ("Toegankelijkheid", "/toegankelijkheid"),
            ("Privacy", "https://www.conduction.nl/privacy/"),
            ("Open source", "https://github.com/ConductionNL"),
        ]),
        menu("en", "Main menu", 0, [
            ("What you get", CG + "/wat-je-krijgt"),
            ("The apps", CG + "/apps"),
            ("Packages", CG + "/pakketten"),
            ("How it works", CG + "/hoe-het-werkt"),
            ("Trust", CG + "/vertrouwen"),
        ]),
        menu("en", "Go to", 1, [
            ("Order an environment", CG + "/pakketten"),
            ("Invoices", "/mijn/shillinq/salesInvoices"),
            ("The apps of DAWO", CG + "/apps"),
        ]),
        menu("en", "About this website", 1, [
            ("Accessibility", "/toegankelijkheid"),
            ("Privacy", "https://www.conduction.nl/privacy/"),
            ("Open source", "https://github.com/ConductionNL"),
        ]),
    ],
    "pages": [commonground_start("nl"), commonground_start("en")],
    "news": [],
    "glossary": [],
}

for site in (mijn_conduction, mijn_commonground):
    with open(f"lib/Settings/sites/{site['id']}.json", "w", encoding="utf-8") as fh:
        fh.write(json.dumps(site, ensure_ascii=False, indent="\t") + "\n")
print("written")
