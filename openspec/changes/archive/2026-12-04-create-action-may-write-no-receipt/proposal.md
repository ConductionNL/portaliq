# create-action-may-write-no-receipt

## Why

Every successful portal create writes a WMEBV receipt ("Bevestiging van ontvangst, referentie
WMEBV-...") in the subject's inbox and a proof-log record. That is right for a submission to a
government body. It is wrong for a pupil booking a mentor-talk time on the school portal: the
formal receipt lands in her Berichten, says "u", and board vaartveld/Berichten draws no such row
(helper-portaliq-1, 4 Dec 01:01Z, seen live).

## What changes

- A `type: create` action may declare `receipt: false`; a successful create of it writes no
  receipt message and no proof-log record. Absent or any other value keeps the receipt.
- Generic: the key names what it does; the contributing app decides per action.
- learniq declares it on the pupil's booking action (separate learniq PR).
