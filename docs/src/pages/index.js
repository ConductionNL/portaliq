/**
 * Portaliq landing page.
 *
 * Composes the brand <DetailHero> + <WidgetShelf> from
 * @conduction/docusaurus-preset/components, mirroring the OpenRegister
 * landing page at openregister.conduction.nl (docs/src/pages/index.js).
 *
 * Written as .js (not .mdx) because the docs site has the docs plugin
 * pointed at `path: './'`, and an MDX file in src/pages/ trips the
 * MDX-ESM parser even with the docs plugin's `src/**` exclude. Authoring
 * the page in JSX keeps the same component composition.
 */

import React from 'react';
import Layout from '@theme/Layout';
import {
  DetailHero,
  WidgetShelf,
} from '@conduction/docusaurus-preset/components';

/* The app icon, the same Material Design Icons path as img/app.svg. */
const PORTALIQ_ICON = (
  <svg viewBox="0 0 24 24" fill="currentColor">
    <path d="M19 3H5c-1.1 0-2 .9-2 2v14c0 1.1.9 2 2 2h14c1.1 0 2-.9 2-2V5c0-1.1-.9-2-2-2zm-5 14H7v-2h7v2zm3-4H7v-2h10v2zm0-4H7V7h10v2z" />
  </svg>
);

const TAGLINE = (
  <>
    The external portal on Nextcloud. Your clients, residents and suppliers
    sign in once, then see and act on their own cases, messages and details
    from every app you run. The data comes through OpenRegister; your staff
    keep working inside Nextcloud.
  </>
);

/* --- Mock widget panels ----------------------------------------------
   Token-only abstractions of three portal surfaces: a person's cases,
   a public page as data, and the per-portal settings. */

function CasesPanel() {
  const rows = [
    { tone: 'var(--c-cobalt-300)', w: '70%' },
    { tone: 'var(--c-lavender-300)', w: '55%' },
    { tone: 'var(--c-mint-500)', w: '40%' },
  ];
  return (
    <div style={{ display: 'flex', flexDirection: 'column', gap: 6 }}>
      {rows.map((row, i) => (
        <div key={i} style={{ display: 'flex', alignItems: 'center', gap: 8 }}>
          <span
            style={{
              width: 14,
              height: 16,
              clipPath: 'var(--hex-pointy-top)',
              background: row.tone,
              flexShrink: 0,
            }}
          />
          <div
            style={{
              flex: 1,
              height: 6,
              background: 'var(--c-cobalt-50)',
              borderRadius: 1,
              overflow: 'hidden',
            }}
          >
            <div
              style={{
                height: '100%',
                width: row.w,
                background: 'var(--c-cobalt-300)',
                borderRadius: 1,
              }}
            />
          </div>
        </div>
      ))}
    </div>
  );
}

function PagePanel() {
  const lines = ['{', '  "route": "/",', '  "blocks": [ … ],', '  "forms": [ … ]', '}'];
  return (
    <div
      style={{
        fontFamily: 'var(--conduction-typography-font-family-code)',
        fontSize: 10,
        lineHeight: 1.6,
        color: 'var(--c-cobalt-700)',
        display: 'flex',
        flexDirection: 'column',
        gap: 2,
      }}
    >
      {lines.map((line, i) => (
        <div key={i}>{line}</div>
      ))}
    </div>
  );
}

function SettingsPanel() {
  const rows = [
    { tone: 'var(--c-mint-500)', on: true },
    { tone: 'var(--c-cobalt-300)', on: true },
    { tone: 'var(--c-cobalt-100)', on: false },
    { tone: 'var(--c-cobalt-100)', on: false },
  ];
  return (
    <div style={{ display: 'flex', flexDirection: 'column', gap: 8 }}>
      {rows.map((row, i) => (
        <div key={i} style={{ display: 'flex', alignItems: 'center', gap: 8 }}>
          <div
            style={{
              flex: 1,
              height: 4,
              width: '60%',
              background: 'var(--c-cobalt-200)',
              borderRadius: 1,
            }}
          />
          <div
            style={{
              width: 22,
              height: 12,
              borderRadius: 6,
              background: row.on ? row.tone : 'var(--c-cobalt-50)',
              position: 'relative',
              flexShrink: 0,
            }}
          >
            <span
              style={{
                position: 'absolute',
                top: 2,
                left: row.on ? 12 : 2,
                width: 8,
                height: 8,
                borderRadius: '50%',
                background: '#fff',
              }}
            />
          </div>
        </div>
      ))}
    </div>
  );
}

const WIDGETS = [
  {
    title: 'Their own affairs, from every app',
    desc: 'A signed-in person sees their cases, messages and registered details from every app that contributes to the portal, and replies, uploads, pays or signs from there.',
    panel: <CasesPanel />,
  },
  {
    title: 'Public pages you build yourself',
    desc: 'Subject pages, a publication page and forms with conditional questions, file fields and payments, built in the page editor and shown on the NL Design System site.',
    panel: <PagePanel />,
  },
  {
    title: 'A portal per organisation',
    desc: 'Each portal has its own house style, pages, domain and sign-in: DigiD, eHerkenning or eIDAS through integriq, or accounts you issue. One Nextcloud can run several.',
    panel: <SettingsPanel />,
  },
];

export default function Home() {
  return (
    <Layout
      title="Portaliq, the external portal on Nextcloud"
      description="Portaliq gives your clients, residents and suppliers one portal on Nextcloud to see and act on their own records from every app, read through OpenRegister."
    >
      <main className="marketing-page">
        <DetailHero
          background="cobalt"
          status={{ label: 'Beta', color: 'var(--c-orange-knvb)' }}
          version="v0.3"
          locales="NL · EN"
          title="Portaliq"
          tagline={TAGLINE}
          primaryCta={{
            label: 'Read the docs',
            href: '/docs/intro',
            tone: 'orange',
          }}
          secondaryCta={{ label: 'View on GitHub', href: 'https://github.com/ConductionNL/portaliq' }}
          iconColor="var(--c-orange-knvb)"
          icon={PORTALIQ_ICON}
        />

        <WidgetShelf
          eyebrow="What a portal gives you"
          title="One front door for clients and suppliers."
          lede="Start with the user guide to see a portal through a resident's eyes, the admin guide to set one up, or the operations pages for each feature."
          widgets={WIDGETS}
        />
      </main>
    </Layout>
  );
}
