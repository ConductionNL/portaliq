# Design

`filledHead` splits the intro on sentence ends and drops a sentence whose placeholder is empty. The description
is placed as its own last sentence: put before "Je hoort uiterlijk {deadline} van ons." it would glue onto that
sentence (the placeholder has no full stop of its own) and take the deadline down with it on a case whose status
has no public description (the mutation packages have none yet).
