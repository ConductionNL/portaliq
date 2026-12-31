# Contract page beside board conduction/PtContractSign

Rendered on 30 December 2026 on a sandbox Nextcloud 35 with OpenRegister, pipelinq, portaliq and thematiq from `main`. The example site was installed with `occ portaliq:example-site:install mijn-conduction`. The customer signed in through the dev login as a client of the organisation `conduction`. The contract row is routed, as in `tests/e2e/mijn-conduction-contract-sign.spec.ts`, because the sandbox carries no client data. The row was given the fields the "In het kort" block maps (`startDate`, `endDate`, `responseTimeHours`, `availability`, `valuePerInterval`, `paymentTermDays`) and a `pageCount`.

| File | What |
| --- | --- |
| `board-1440.png`, `board-390.png` | Boards PtContractSign and PtContractSignPhone (design-system main) |
| `render-nl-1440.png`, `render-en-1440.png` | The contract page at 1440 px, Dutch and English |
| `render-nl-390.png`, `render-en-390.png` | The same at 390 px |
| `render-nl-1440-after-onderteken.png`, `render-nl-390-after-onderteken.png` | After choosing "Onderteken": the confirmation and the name field |

## What matches

- The "Ondertekenen" card shows, with the line naming the organisation the customer signs for ("Je tekent namens ..., daartoe gemachtigd als beheerder van het portaal").
- "Onderteken" opens the confirmation "Ik heb dit document gelezen en ik onderteken het" and "Je naam", with the hint from the board.
- "Liever niet tekenen?" with "Weiger met deze reden".
- "Het contract" with the page count and "Download pdf", and "Wie tekent" with each signer's state, in the aside.
- Every word above is English on the English page.

## What differs from the board

1. The card sits in the main column inside "In het kort". On the board "In het kort" and "Ondertekenen" are aside cards, and the main column shows "Het document".
2. The form is behind the "Onderteken" button and confirms with "Verder". On the board the checkbox, the name and "Onderteken" are open on the card, and the refusal reason is a text field above "Weiger met deze reden".
3. The head shows the contract status ("Lopend"). The board shows "Wacht op je handtekening" and an intro line naming who prepared the contract and the date to sign by.
4. "In het kort" lists start and end as two rows with raw numbers ("4", "99,8", "400"). The board shows one "Looptijd" row and worded values ("99,8% per maand", "€ 1.250 per maand", "14 dagen").
5. "Wie tekent" shows names as small capitals beside their state. The board shows initials in a hexagon, the date of a signature and "Jij" for the signed-in customer.
6. On the English page the heading "Documenten" stays Dutch (pipelinq's contract papers block has no English label).

The "De documenten konden niet worden geladen" box comes from the routed test row, which has no papers.
