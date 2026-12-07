# Tasks
- [x] T1 css/site-theme.css: step title type, marker gap and line in the record-cards query
- [x] T2 Verify: stylelint on the file; headless chromium mock with the token on and off (off unchanged)
- [x] T4 css/site-theme.css: head button minimum height in the record-cards query (mock: off 48, on 44)
- [x] T3 Measure kvk-PtStatus (step row 16/500): live NC 34 + PG 16, kvk set, HR-2026-0412 as Fenna at 1440 against design-system efa639b: titles 16/500 #343434 in every state, marker 32 at x 163, title and date at x 211 (gap 16), line 2px rgb(30 107 52) centred under a done marker, all as the board. Differences found and fixed (T5, T6): date 29 under the marker's top at 15/400 #757575 (board 32, 15/300/22.5 #343434); columns 768/384 with a 12 gap (board 762.7/381.3, gap 20)
- [x] T5 css/site-theme.css: the date in a record card's step 32 under the marker's top, 300 at 1.5 in the text colour (tokens `--nldesign-website-record-step-date-font-weight` / `-line-height`); measured live: y 592.3 (marker 560.3), 15/300/22.5 rgb(52 52 52)
- [x] T6 css/site-theme.css: the columns' gap repeated on the record-cards columns rule (the designed header's 12px rule was more specific); measured live: 762.7 / 381.3, gap 20, card 138-900.7 as the board
