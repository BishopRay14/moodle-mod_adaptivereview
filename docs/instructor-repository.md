# Instructor Repository Workflow

## Activity setup

The Adaptive Review activity form offers two choices:

- Create a new set for the activity. This creates a repository set and the
  tutorial cards used by a new activity.
- Select an existing active set. The activity references that set directly and
  does not clone its cards.

The mastery goal remains an activity setting. Two activities may use the same
set with different goals.

## Repository access

The global repository requires the system capability
`mod/adaptivereview:manageglobalrepository`. Moodle administrators have all
capabilities. The Manager archetype receives this capability by default, and an
institution can grant it to a dedicated repository-author role at system
context.

Authorized authors can search, create, edit, order, duplicate, archive, and
restore sets and cards from **Adaptive Review Repository** in the activity
navigation.

## CSV import and export

An author can download the CSV template, upload as many as 500 cards at a
time, review every parsed row, and confirm the import only after validation
passes. `Question` and `Answer` are required; `Hint` and `Category` are
optional. Exact active repository matches are reused instead of creating a
second global card identity.

**Export set as CSV** downloads the selected set in its current card order.
The export uses the same four-column format accepted by the importer, so it can
serve as a portable backup or a starting point for an edited import.

## Shared editing

Editing a shared card changes it in every set that references the same card.
The interface displays the number of consuming sets before an edit is saved.

Duplicating a set creates new card identities as well as a new set identity.
This provides an independent variation whose future card edits do not affect
the source set.

Removing a card from a set does not delete or archive the global card. Archival
is a separate, reversible action, and mastery and attempt history are retained.

## Moodle lifecycle behavior

When an activity is copied or restored on the same site (course copy, import,
or Duplicate), the new activity keeps using the original set and its cards, so
students keep their lifelong mastery. A restore from another site, from an older
backup without a recorded set, or after the set was removed or archived creates
an isolated copy of the set and its cards instead. When user data is included,
the backup contains only participating students' sessions and attempts, plus
their mastery when an isolated copy is created. Archived cards remain archived
after restore.

Lifelong student-card mastery is global personal data. Deleting a student's
history from one activity removes that activity's sessions and attempts but
does not erase lifelong mastery used in other courses. A system-level privacy
erasure removes the student's global mastery and anonymizes repository
authorship while preserving shared instructional content.
