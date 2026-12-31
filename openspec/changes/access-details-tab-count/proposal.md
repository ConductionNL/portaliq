# Access details tab shows how many handovers wait

The environment tabs of mijn-commonground list "Toegangsgegevens" without a count. Board commonground/PtCredentials shows the number of handovers that still wait for the client.

Each environment page head now reads keepiq's `credentialHandovers` and counts the open ones (status sent or shown) as `openHandovers`, the same count mijn-conduction uses. The three heads keep identical tabs.

Refs ConductionNL/portaliq#5380
