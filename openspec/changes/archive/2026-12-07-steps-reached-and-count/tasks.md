# Tasks

- [x] T1 blockLayout.js and PortalBlockLayout.php keep `reached` (true only) and `count`/`counts` on a steps block only
- [x] T2 stepsShown / stepsCount; StepsBlock draws the reached steps and the count line beside its heading
- [x] T3 register 0.194.0, portal 0.84.0: blockLayout `reached`, `count`, `counts`
- [x] T4 mijn-kvk: case page steps block `reached: true`, count "{done} van {total} stappen klaar"
- [x] T5 tests: block-layout.spec.mjs, PortalBlockLayoutTest, PortaliqRegisterConfigTest
- [x] T6 measure kvk-PtStatus (lane KPS): live NC 34 + PG 16, kvk set, HR-2026-0412 as Fenna at 1440 against design-system efa639b: four reached steps drawn (3 done, 1 current), count line at the heading's right edge (876, board 876), 7 below the heading top as on the board; it read 13/400 in the body ink (#343434), board 14/300 #757575, fixed in StepsBlock.vue
