# Changelog

## 1.0.3 - 2026-12-26

- Progress Toward Goal, the gradebook percentage and the learner dashboard bar
  now measure the whole set: the set's average mastery as a percentage of the
  activity goal, capped at 100. Before, each card was capped at the goal first,
  so one unlearned card kept the percentage below 100 even when the set average
  was above the goal. A one-card set scores as before. Grades are recalculated
  the next time they are pushed to the gradebook.
- The grade item now has a grade to pass of 100, so "Passing grade" completion
  means the set reached its goal. The activity form carries the pass grade so
  Moodle accepts "Passing grade" completion, and the completion class now lists
  the standard grade conditions so the activity page loads with it enabled.

## 1.0.2 - 2026-12-24

- New Bulk import page, linked from the repository, for users with the manage
  global repository capability, so no server access is needed.
- It can build unit sets from lesson sets that already exist, using a unit map
  CSV with the columns unit_name and set_name. Cards are added in lesson order
  and stay the same global cards. Units that already have cards are skipped.
- It can also import a zip of Cerego CSV exports, with an optional
  `_manifest.csv` and `_unit_map.csv`. A preview is shown first, then the import
  runs in the background through cron, and progress shows on the page. macOS
  zip leftovers are ignored.
- The bulk importer now ignores files whose names start with a dot.

## 1.0.1 - 2026-12-22

- Copying a course, importing activities, or duplicating an Adaptive Review
  activity on the same site now keeps the activity pointed at its original
  repository set, so students' lifelong card mastery follows the cards into the
  copy instead of starting over on new card identities.
- Backups now record the source set. Restores from another site, from older
  backups without a recorded set, or of a removed or archived set still create
  an isolated imported set, and text is never used to match unrelated cards.
- When a restore shares an existing set it does not create cards or media and
  does not restore mastery rows, because mastery is already global on the site.
- Stopped offering the three legacy completion rules (minimum cards answered
  correctly, mastered cards, all cards mastered) on new activities. They came
  from the retired Leitner box design and test the stored mastery level, so each
  one needs a mastery that is rarely reachable within a semester. An activity
  that already uses one keeps it, and nothing is silently removed.
- Corrected the wording of those rules to describe what they test (mastery 1.0
  or higher, mastery 5.0 or higher) and removed the Box and Expert language.
- Add `cli/import_cerego_sets.php` to import a folder of Cerego CSV exports into lesson sets and,
  optionally, unit sets, with a dry-run report before anything is written.
- Fix the CSV preview raising an "Undefined array key quizmode" error for Cerego files when Moodle
  debugging is on. Cerego files carry no quiz mode, so the preview now falls back to Optional.
- Import Cerego example sentences that have no recording, or no translation. Previously the importer
  rejected the whole file when any sentence lacked a translation or audio link. A sentence now only
  needs its text.
- Show such sentences to learners without an audio player, and keep them when a set is duplicated.
- A translation or recording with no sentence text is still reported as an error.

## 1.0.0 - 2026-12-15

- Promoted the tested release candidate to the first stable release.
- Confirmed Cerego CSV migration, per-card and learner quiz controls, and
  Progress Toward Goal gradebook reporting on the MySQL staging site.

## 1.0.0-rc9 - 2026-12-11

- Let learners disable every available quiz, including imported spelling checks.
- Let instructors enable or disable the quiz on each card without forcing it on learners.
- Report Progress Toward Goal as a percentage grade in the Moodle gradebook.

## 1.0.0-rc8 - 2026-12-04

- Let instructors set each card's available quiz to Required, Optional, or Disabled.
- Let learners turn optional quizzes off while preserving instructor-required quizzes.
- Preserve quiz policy through CSV import/export, set duplication, and existing-card upgrades.

## 1.0.0-rc7 - 2026-11-29

- Keep every card as a normal self-review first, then present an imported quiz only after the learner selects `I Know It`.
- Use imported distractors for multiple-choice quizzes without automatically turning vocabulary cards into spelling questions.

## 1.0.0-rc6 - 2026-11-29

- Preserve all meaningful Cerego CSV fields, including item types, side-specific questions, labels, transliterations, and every distractor.
- Copy text and image distractors into Moodle and retain their original Cerego side and order.
- Present imported distractors as automatic multiple-choice reviews and vocabulary cards without distractors as typed-term reviews.
- Keep the approved mastery schedule unchanged while recording correct answers as `I Know It` and incorrect answers as `Not Yet`.
- Preserve imported quiz metadata and distractor media through set duplication and activity backup/restore.

## 1.0.0-rc5 - 2026-11-29

- Import complete Cerego set exports containing association, passage, question-and-answer, region, sequence, and vocabulary items.
- Group sequence steps, multiple correct answers, and numbered image regions into reviewable cards while preserving source order.
- Import question and answer images alongside pronunciation and example-sentence audio into authenticated Moodle file storage.
- Render structured answers, images, audio, translations, and examples in the learner review interface.
- Add regression coverage based on all three supplied Cerego export formats.

## 1.0.0-rc4 - 2026-11-29

- Import Cerego vocabulary CSV exports with pronunciation and example-sentence audio.
- Copy imported Cerego audio into authenticated Moodle file storage so signed source links may expire safely.
- Display pronunciation audio on card fronts and translated audio examples on card backs.
- Preserve card media when sets are duplicated and when activities are backed up and restored.

Alle nennenswerten Änderungen an diesem Projekt werden in dieser Datei dokumentiert.

## [1.0.0-rc3] - 2026-11-22 (CSV Card Import)

### Added
- Added a validated CSV uploader for global repository sets with a confirmation preview.
- Added case-insensitive `Question` and `Answer` columns plus optional `Hint` and `Category` columns.
- Reuses exact active repository matches and reports created, reused, and skipped card counts.
- Added ordered CSV export in the same format accepted by the importer.

## [1.0.0-rc2] - 2026-11-07 (Staging Acceptance Fix)

### Fixed
- Kept the selected repository set when cancelling a card edit from an activity-scoped repository URL.
- Added browser regression coverage for the activity context and selected-set query parameters.

## [1.0.0-rc1] - 2026-10-21 (MVP Release Candidate)

### Changed
- Promoted the global repository and `mastery-v1` implementation to its first MVP release candidate.
- Completed the four-job Moodle 5.0, 5.2, and 5.3 compatibility matrix across PHP 8.2–8.4 and PostgreSQL 16–17.
- Added cross-version Mustache lint support for Moodle's legacy and `public/` plugin layouts.
- Added repository-template example data for standards-compliant HTML validation.
- Hardened hosted browser tests for Moodle 5.3's slower Tiny editor initialization on shared runners.

## [0.9.0-prototype] - 2026-10-20 (Moodle Lifecycle Coverage)

### Added
- Added privacy coverage that separates global lifelong mastery from activity-specific review history.
- Added real backup/restore integration coverage for shared cards, participating users, archived content, sessions, and attempts.
- Added browser scenarios for repository-set reuse and a student's complete new-card review session.
- Added permission and archival-history regression coverage.
- Added administrator setup and dedicated repository-author role documentation.
- Added an evidence-based MVP release audit with explicit local pass results and remaining CI gates.

### Changed
- Activity-level privacy deletion now preserves global mastery while system-level erasure removes it and anonymizes repository authorship.
- Cleared the Moodle Code Checker error baseline through mechanical formatting, Moodle-style naming, and API documentation.
- User-data backups include mastery only for students who participated in the backed-up activity.
- Restores preserve archived card state and correctly remap mastery, session, and attempt relationships into an isolated restored set.
- Tutorial-card HTML now satisfies the review service contract and opens correctly in a new activity.
- Completed and verified Step 6 of the global repository MVP roadmap.

## [0.8.0-prototype] - 2026-10-18 (Authoritative Student Experience)

### Added
- Added a server-owned student summary for Due Today, New, Recently Learned, and All Cards.
- Added Set Mastery, activity-specific mastery goals, per-card goal progress, and cards-at-goal reporting.
- Added automated coverage for shared-set summaries and read-only card browsing.

### Changed
- The dashboard now displays authoritative global card state instead of calculating progress from rounded browser data.
- New cards remain visible as a count while due reviews temporarily lock the New queue.
- All Cards remains browse-only and cannot create mastery, session, or attempt evidence.
- Updated student language to the approved `I Know It` / `Not Yet` mastery model.

## [0.7.0-prototype] - 2026-10-17 (Mastery-v1 Scheduler Milestone)

### Added
- Added deterministic coverage for the approved 29-day perfect-retrieval path from a new card to 3.0 mastery.
- Added explicit protection proving that immediate same-session remediation cannot earn mastery.
- Added coverage proving that three-decimal stored mastery is displayed to students at one decimal.

### Changed
- Marked Step 4 of the global repository MVP roadmap complete after auditing every scheduler exit criterion.

## [0.6.1-prototype] - 2026-10-16 (Repository Navigation)

### Changed
- Kept the originating Adaptive Review activity navigation visible in the global repository.
- Added an explicit return button from the repository to the originating activity.

## [0.6.0-prototype] - 2026-10-16 (Instructor Repository Integration)

### Added
- Added an activity-form chooser for reusing active repository sets.
- Added global set and card management for authorized repository authors.
- Added set search, creation, metadata editing, independent duplication, ordering, and archival restoration.
- Added card search, creation, shared editing warnings, reuse, ordering, removal, archival, and restoration.
- Added regression coverage for activity set reuse and repository authoring operations.

### Changed
- New activities create tutorial cards only when the instructor chooses to create a new set.
- Removing a card from a set preserves the global card and its lifelong mastery history.
- Rewrote tutorial cards to use mastery, retrieval, and two-response language instead of legacy deck terminology.

## [Unreleased] - Global Repository MVP Test Foundation

### Added
- Added the global repository MVP roadmap and migration acceptance contract.
- Added an automated legacy-data fixture covering activities, duplicate card text, mastery, sessions, and attempts.
- Documented the isolated local PHPUnit workflow.
- Added global cards, reusable sets, ordered set membership, archival state, and repository authorship metadata.
- Added an activity-specific Set Mastery goal and global repository management capability.
- Added a migration rehearsal that preserves card, mastery, session, and attempt identities.
- Added shared-card coverage proving that mastery follows the student-card pair across activities.
- Added the `mastery-v1` scheduler with mastery-based intervals of 1, 3, 7, 15, 21, 30, 60, 90, 150, and 270 days.
- Added proportional early-review and recovery-review gains, capped at `+0.5` per successful review.
- Added deterministic scheduler coverage for boundaries, early and late review, recovery, repeated failure, and the 5.9 cap.

### Changed
- Raised the declared minimum to Moodle 5.0, matching the project's supported platform.
- Updated CI coverage to Moodle 5.0, 5.2, and 5.3 with supported PHP and PostgreSQL versions.
- Migrated activity-owned cards into one repository set per existing activity without merging duplicate text.
- Renamed mastery and attempt references from `itemid` to stable global `cardid` references.
- Updated student review, completion, management, privacy, and backup/restore paths for repository-backed cards.
- Restores create an isolated imported set rather than matching unrelated content by text.
- Incorrect responses preserve mastery and progressively shorten only the active recovery interval.
- Increased stored mastery precision to three decimal places while retaining one-decimal display values.
- A card reaching 1.0 mastery after its second successful review now moves to a three-day interval.
- Adopted the semester-paced half-point schedule through 5.9 mastery, including the 60-day 4.0 interval.

## [0.5.1-prototype] - 2026-10-16 (Uncapped New-Card Access)

### Changed
- Removed the daily new-card cap. All unstarted cards are available once due reviews are complete.
- Retained server-enforced due-review priority and unrestricted browse-only access.

## [0.5.0-prototype] - 2026-10-16 (New-Card Pacing MVP)

### Added
- Added server-enforced pacing of up to five new cards per activity and student day.
- Added due-review priority while keeping the complete set available in browse-only mode.
- Added dashboard guidance explaining the daily allowance and due-review priority.
- Added automated coverage for queue limits, browse access, and direct-request bypass attempts.

## [0.2.0-prototype] - 2026-08-18 (Persistent Review History Foundation)

### Added
- Server-owned review sessions for Due, New, and early-practice flows.
- Append-only attempt history that records first attempts and same-session remediation.
- Mastery eligibility, scheduling snapshots, and algorithm-version evidence for every attempt.
- Moodle privacy export/deletion and backup/restore coverage for review history.

### Changed
- Replaced the legacy Red/Yellow/Green service contract with `I Know It` / `Not Yet` responses.
- Early practice and same-session repeats are recorded without changing mastery or scheduling.
- `Not Yet` preserves accumulated mastery and creates only a temporary one-day recovery schedule.
- Disabled the unapproved prototype mastery-gain scheduler. `history-v1` records zero mastery gain until the real formula is approved.
- Reset Learning Progress clears current summary state while retaining review history for audit.

### Migration
- Added `adaptivereview_sessions` and `adaptivereview_attempts` tables.
- Cleared mastery summary rows generated by the invalid prototype algorithm. Course, activity, and card content is preserved.

---

## [1.5.12] - 2026-03-31 (Fix: js_call_amd 1024-Zeichen-Limit)

### Behoben
- **Moodle-Warnung "Too much data passed as arguments to js_call_amd":** Der AMD-Aufruf für `mod_leitbox/manage` wurde von `$PAGE->requires->js_call_amd()` in einen `{{#js}}`-Block im Mustache-Template verschoben. Die Prompt-Templates überschritten Moodles eingebautes 1024-Zeichen-Limit für direkte AMD-Argumente. Im Mustache-Template gilt dieses Limit nicht. Die Daten werden via `json_encode()` in `$templatedata['jsconfig']` bereitgestellt und mit `{{{jsconfig}}}` (triple-stash, kein HTML-Escaping) in den `require()`-Aufruf injiziert.
- Betroffene Dateien: `manage.php`, `templates/manage.mustache`

---

## [1.5.11] - 2026-03-31 (Finale Review-Compliance: PARAM_RAW, Kommentare, CI/CD)

### Behoben
- **Issue #4 – PARAM_RAW (Nachfix external.php):** In `classes/external.php` wurden `question`, `answer` und `hint` von `PARAM_RAW` auf `PARAM_CLEANHTML` umgestellt, `category` auf `PARAM_TEXT`. Der vorherige Fix in v1.5.6 hatte nur `manage.php` erfasst; die externe Web-Service-Schnittstelle wurde nachgezogen.
- **Issue #7 – Non-English Comments (Nachfix):** Verbleibende deutsche Kommentare in `classes/external.php` (3 Stellen) und `classes/completion/custom_completion.php` (5 Stellen) wurden ins Englische übersetzt. Der vorherige Fix in v1.5.6 hatte nur `lib.php` erfasst.
- **Issue #8 – thirdpartylibs.xml (Nachfix):** Axios 1.6.x (MIT) in `thirdpartylibs.xml` eingetragen. Axios wird als Runtime-Dependency in `dist/assets/index.js` gebündelt und war daher dokumentationspflichtig.

### Hinzugefügt
- **Issue #1 – GitHub Actions CI/CD:** `.github/workflows/ci.yml` mit `moodlehq/moodle-plugin-ci` erstellt. Testet automatisch auf Moodle 4.1, 4.4 und 4.5 mit PHP 8.1, 8.2 und 8.3 (PostgreSQL). Prüfschritte: PHPLint, CodeChecker, PHPDoc, Validate, Mustache Lint, JS Lint, PHPUnit, Behat.

---

## [1.5.10] - 2026-03-18 (Backup-Dateinamen: Moodle Discovery Fix)

### Behoben
- **Backup-Dateinamen:** Backup/Restore-Task-Dateien wurden von `.php` zu `.class.php` umbenannt, um Moodles automatische Klassen-Erkennung zu aktivieren.
  - `backup/moodle2/backup_leitbox_activity_task.php` → `backup_leitbox_activity_task.class.php`
  - `backup/moodle2/restore_leitbox_activity_task.php` → `restore_leitbox_activity_task.class.php`
- **Fehler behoben:** Kurse konnten nicht gesichert werden (Fehler: "Class 'backup_leitbox_activity_task' not found").
  - Moodles Backup-Discovery-Mechanismus sucht nach `.class.php` Dateien für Activity Task Klassen.
  - Diese Konvention ist Teil des Moodle Backup-API Standards.

---

## [1.5.9] - 2026-03-18 (Backup File Naming Intermediate)

### Behoben
- Vorbereitende Version für Backup-Fix

---

## [1.5.8] - 2026-03-11 (Delete-Dialog Fix)

### Behoben
- **Lösch-Bestätigungsdialog flackerte:** `Notification.confirm` (Moodle asynchrones Modal) wurde durch `window.confirm()` ersetzt. Das native Browser-Dialogfenster ist synchron und blockierend — es bleibt geöffnet bis der Nutzer explizit bestätigt oder abbricht, unabhängig vom Moodle-Modal-Stack. Die Abhängigkeit auf `core/notification` im AMD-Modul wurde entfernt.

---

## [1.5.7] - 2026-03-11 (Post-Test Bugfixes & Expert Review)

### Behoben
- **AMD Build-Datei fehlte:** `amd/build/manage.min.js` wurde neu erstellt. Moodle Production-Mode serviert ausschließlich Dateien aus `amd/build/` — ohne diese Datei lud das AMD-Modul `mod_leitbox/manage` lautlos nicht, wodurch weder der AI-Prompt-Selector noch die Lösch-Bestätigungsdialoge funktionierten.
- **AMD Defensive Guard:** In `amd/src/manage.js` wurde ein Null-Guard für `params` und `params.prompts` hinzugefügt. Verhindert `TypeError` falls das AMD-Modul ohne korrekte Parameter aufgerufen wird.
- **AMD Sofort-Initialisierung:** Der Prompt-`<pre>`-Block synchronisiert sich nun beim Laden der Seite sofort mit der aktuell ausgewählten Option im Dropdown.
- **Mustache Boolean-Typ:** In `manage.php` wurde `'selected' => 1` (Integer) auf `'selected' => true` (nativer PHP-Boolean) für den Mustache-Section-Wert geändert. Entspricht Moodle Coding Standards und besteht `moodle-plugin-ci mustachelint`.

### Geprüft (kein Handlungsbedarf)
- Vollständiger Moodle-Experten-Review aller in v1.5.6 geänderten Dateien durchgeführt. Alle Implementierungen (Event-System, PARAM-Typen, Output-API, Backup-Struktur, Mustache-Template, CI-Workflow) wurden als korrekt bestätigt.

---

## [1.5.6] - 2026-03-11 (Moodle Plugin Directory: Compliance Fixes)

### Behoben
- **Issue #9 – Hard-coded language strings:** Alle direkt eingebetteten, benutzersichtbaren Strings in `manage.php` und `view.php` wurden entfernt und durch `get_string()`-Aufrufe ersetzt. Fehlende String-Keys (`import_placeholder`, `frontendnotfound`) wurden in `lang/en/leitbox.php` und `lang/de/leitbox.php` ergänzt.
- **Issue #8 – thirdpartylibs.xml fehlend:** Neue Datei `thirdpartylibs.xml` im Plugin-Root erstellt. Dokumentiert Vue.js 3.5.29 (MIT-Lizenz), das als kompiliertes Bundle in `dist/assets/` gebündelt ist.
- **Issue #7 – Non-English comments:** Alle deutschen Code-Kommentare in `lib.php` und `classes/completion/custom_completion.php` ins Englische übersetzt. Inhalt und Bedeutung unverändert.
- **Issue #6 – Templates, Output API, AMD JavaScript Modules:** `manage.php` vollständig auf Moodle Output-API umgestellt. HTML wurde in ein neues Mustache-Template ausgelagert (`templates/manage.mustache`). Interaktionen (Lösch-Bestätigungen, Bulk-Select, Prompt-Selektor) wurden in ein neues AMD-Modul ausgelagert (`amd/src/manage.js`). Alle Funktionen wurden 1:1 erhalten.
- **Issue #5 – Missing Required Events:** Neue Event-Klasse `classes/event/course_module_viewed.php` erstellt. `view.php` feuert das Event nun korrekt bei jedem Aktivitätsaufruf. Die Aktivität wird damit in Moodles Aktivitätslog korrekt erfasst.
- **Issue #4 – PARAM_RAW Security Risk:** In `manage.php` wurden die Parameter `question`, `answer` und `hint` von `PARAM_RAW` auf `PARAM_CLEANHTML` umgestellt. Der `importdata`-Parameter behält `PARAM_RAW`, da er rohen, vom Import-Parser verarbeiteten Text enthält.
- **Issue #3 – Backup/Restore:** Alle 4 Backup-Dateien wurden überprüft und sind korrekt implementiert. `FEATURE_BACKUP_MOODLE2` ist in `leitbox_supports()` gesetzt. Kein Handlungsbedarf.
- **Issue #2 – Incorrect repository name:** Repository auf GitHub umbenannt: `leitbox` → `moodle-mod_leitbox`. Entspricht dem empfohlenen Moodle-Namensschema `moodle-{plugintype}_{pluginname}`.
- **Issue #1 – GitHub Actions CI/CD:** Neuer Workflow `.github/workflows/ci.yml` mit `moodlehq/moodle-plugin-ci` für automatisierte Tests auf Moodle 4.1–4.5 und PHP 8.1–8.3 erstellt.

### Hinzugefügt
- `thirdpartylibs.xml` (neu)
- `classes/event/course_module_viewed.php` (neu)
- `templates/manage.mustache` (neu)
- `amd/src/manage.js` (neu)
- `.github/workflows/ci.yml` (neu)

---

## [1.5.5] - 2026-03-01 (Mehrsprachige Demo-Karten)

### Behoben
- **Demo-Karten Sprache:** Demo-Karten werden nun immer in der aktiven Moodle-Sprache des Nutzers angezeigt, unabhängig davon in welcher Sprache die Aktivität erstellt wurde.
  - `lib.php`: Demo-Karten werden mit sprach-neutralen Marker-Keys gespeichert (`##demo_q1##` statt übersetztem Text).
  - `classes/external.php`: Beim Abruf der Karten werden Marker-Keys automatisch in die aktuelle Nutzersprache aufgelöst (`get_string()`).

---

## [1.5.4] - 2026-03-01 (dist-Ordner in git aufgenommen)

### Hinzugefügt
- **`.gitattributes`:** Eintrag für `dist/` hinzugefügt, um sicherzustellen, dass der Ordner im Repository verfolgt wird.
- **`dist/`:** Der `dist`-Ordner, der die kompilierten Frontend-Assets enthält, wurde dem Git-Repository hinzugefügt. Dies vereinfacht die Installation und das Deployment, da die Assets nicht mehr manuell kompiliert werden müssen.

---

## [1.5.3] - 2026-03-01 (Branding: Custom SVG Icon)

### Geändert
- **`pix/icon.svg`:** Platzhalter-Icon ("L") durch das offizielle LeitBox-Markenicon ersetzt.

---

## [1.5.2] - 2026-03-01 (Moodle Marketplace: Zeilenenden & Icon)

### Behoben
- **Zeilenenden (CRLF → LF):** `.gitattributes` Datei hinzugefügt, die für alle PHP-, XML-, CSS-, JS- und Markdown-Dateien zwingend LF-Zeilenenden (`\n`) vorschreibt. Ohne diese Korrektur konnte der Moodle Marketplace-Validator `version.php`, `lib.php` und die Sprachdateien nicht korrekt parsen, weil er Linux-Tools verwendet.
- **Alle Textdateien renormalisiert:** `git add --renormalize` hat alle bestehenden CRLF-Dateien im Repository in LF konvertiert.

### Hinzugefügt
- **`pix/icon.svg`:** SVG-Icon für den Moodle Marketplace ergänzt. Der Marketplace bevorzugt Vektor-Icons gegenüber PNG.

---

## [1.5.1] - 2026-03-01 (Moodle Marketplace Fix)

### Hinzugefügt
- **`index.php`:** Pflichtdatei für alle Moodle Activity Modules hinzugefügt. Listet alle LeitBox-Instanzen eines Kurses auf und ist für die Moodle Marketplace-Validierung zwingend erforderlich.

---

## [1.5.0] - 2026-03-01 (Erste öffentliche Veröffentlichung – Moodle Marketplace)

### Geändert
- **Version:** Sprung von 1.4.33 auf 1.5.0 für die erste offizielle Einreichung im Moodle Plugin-Verzeichnis (Moodle Marketplace).
- **Activity Completion:** Vollständig überarbeitetes und stabilisiertes Completion-System für Moodle 4.x:
  - Nur aktive Completion-Regeln werden in `customdata` geschrieben (deaktivierte Regeln blockieren den Abschluss nicht mehr).
  - Deaktivierte Regeln geben `COMPLETION_COMPLETE` zurück (keine blockierenden Fehler).
  - `update_state` wird mit `COMPLETION_UNKNOWN` aufgerufen (zwingt Moodle zur Neuberechnung in beide Richtungen).
  - `get_cm()` erhält immer die korrekte Course Module ID (kein Exception-Bug mehr).
  - Hilfe-Icons (?) in der Completion-Einstellungsseite sind konsistent linksbündig ausgerichtet.
- **Sprache:** Alle Strings in DE und EN auf inklusive, didaktische Sprache aktualisiert ("Lernende" statt "Schüler/in").
- **Completion-Logik:** `completion_min_cards` zählt nun Karten mit `box_number >= 1` (mindestens einmal grün bewertet) – nicht mehr alle Interaktionen.

---

## [1.4.33] - 2026-03-01 (Sprachbereinigung & Completion-Audit)

### Geändert
- **Sprache (DE):** `modulename_help` – "Schülern" durch "Lernenden" ersetzt (konsistente, inklusive Sprache).
- **Sprache (DE/EN):** Verwaiste `completion_min_correct` Strings aus beiden Sprachdateien entfernt. Die Regel `completion_min_cards` deckt diesen Use-Case bereits vollständig ab (SQL: `box_number >= 1`).

### Überprüft (keine Änderung notwendig)
- `completion_all_mastered_desc/help` (DE): "Schüler/in" → "Lernende" war bereits in 1.4.30 korrekt gesetzt.
- `completion_min_mastered_help` (DE/EN): Kartenanzahl-Warnung war bereits in 1.4.30 korrekt gesetzt.

---

## [1.4.32] - 2026-03-01 (Completion-Formular: Hilfe-Icon-Position)

### Behoben
- **mod_form.php:** Die dritte Completion-Regel (`completion_all_mastered`) wurde von einem einzelnen `addElement('checkbox')` auf das `addGroup`-Pattern umgestellt (identisch zu den Regeln 1 und 2). Moodle platziert den Hilfe-Button (?) bei Gruppen standardmäßig links – beim einzelnen Checkbox-Element erschien er rechts, was das Layout inkonsistent machte.

---

## [1.4.31] - 2026-03-01 (Completion-Formular: Hilfe-Icons CSS)

### Geändert
- **styles.css:** CSS-Override für Completion-Hilfe-Icons erweitert. Selektoren für `[id*="fgroup_id_completion"]` und `[id*="fitem_id_completion"]` ergänzt, damit sowohl Gruppen- als auch Einzelelement-Hilfe-Icons linksbündig ausgerichtet werden.

---

## [1.4.30] - 2026-03-01 (Completion-Strings & Sprachqualität)

### Geändert
- **Sprache (DE):** `completion_all_mastered_desc/help` – "Schüler/in" durch "Lernende" ersetzt.
- **Sprache (DE):** `completion_min_mastered_help` – Warnung ergänzt, dass der Schwellwert die Gesamtkartenanzahl nicht überschreiten darf (sonst unerreichbar).
- **Sprache (EN):** Analoge Anpassungen in `completion_all_mastered_desc/help` und `completion_min_mastered_help`.
- **styles.css:** CSS-Eintrag für linksbündige Ausrichtung der Completion-Hilfe-Icons hinzugefügt.
- **Sprache (DE/EN):** `completion_min_correct` Strings ergänzt (wurden in 1.4.33 wieder entfernt, da redundant).

---

## [1.4.29] - 2026-03-01 (Completion-Logik: Korrekte Karten neu definiert)

### Geändert
- **Activity Completion (Logik):** SQL-Query in `classes/completion/custom_completion.php` für die Regel `completion_min_cards` überarbeitet. Zählt nun ausschließlich Karten mit `box_number >= 1` (mindestens einmal grün bewertet), anstatt alle Karten mit einem Progress-Eintrag. Karten die nur rot/gelb bewertet wurden zählen nicht mehr.
- **Sprache (DE):** `completion_min_cards` Strings auf "Mindestanzahl richtig beantworteter Karten" aktualisiert.
- **Sprache (EN):** `completion_min_cards` Strings auf "Minimum cards answered correctly" aktualisiert.

---

## [1.4.28] - 2026-03-01 (Completion-Strings: Englisch)

### Geändert
- **Sprache (EN):** `completion_min_cards` Strings auf "Minimum practice rounds" aktualisiert (Zwischenstand, in 1.4.29 weiter präzisiert).
- **Sprache (EN):** `completion_all_mastered_desc/help` und `completion_min_mastered_desc/help` auf pluralinklusive Formulierungen ("Students must...") umgestellt.

---

## [1.4.27] - 2026-03-01 (Moodle 4.x Completion String Fix)

### Geändert
- **Activity Completion (UX):** Anpassung der Sprach-Strings in `lang/de/leitbox.php`. Da die Regel für die minimale Anzahl nun korrekter- und gerechterweise *Evaluierungen* zählt anstatt *Karten* (dieselbe Karte mehrfach auf "Rot" zu klicken zählt als zusätzlicher Lerndurchgang), lautet die Einstellung nun didaktisch korrekt "Mindestanzahl Lerndurchgänge" statt "Minimale Anzahl zu übender Karten".

---

## [1.4.26] - 2026-03-01 (Moodle 4.x Completion State Reset)

### Behoben
- **Activity Completion (Fix):** Korrigiert den Completion-Trigger in `classes/external.php`. Es wird nun zwingend `COMPLETION_UNKNOWN` statt `COMPLETION_COMPLETE` an `update_state` gesendet. Dadurch wertet Moodle die Progress-Bedingungen nach jeder Antwort live vollständig neu aus, anstatt fälschlicherweise immer "Erledigt" zu erzwingen. Damit funktioniert auch der Downgrade der Completion (z.B. nach einem Reset) wieder fehlerfrei.

---

## [1.4.25] - 2026-03-01 (Moodle 4.x Completion ID Fix)

### Behoben
- **Activity Completion (Bugfix):** Behebt eine Exception in `classes/external.php`, die den Fortschritts-Speichervorgang abgebrochen hat. Der Methoden-Aufruf `$modinfo->get_cm()` erwartet die *Course Module ID*, es wurde jedoch fälschlicherweise die Leitbox *Instance ID* übergeben. Der Code bezieht die korrekte CM-ID nun vorab über `get_coursemodule_from_instance`. 

---

## [1.4.24] - 2026-03-01 (Moodle 4.x Completion Logic Cleanup)

### Optimiert
- **Activity Completion (Cleanup):** Refactoring von `custom_completion.php`. Die `get_state()` Funktion nutzt nun exklusiv das `customdata` Array, welches in `lib.php` befüllt wird. Redundante Datenbankabfragen auf die `leitbox`-Tabelle wurden entfernt, was die Ausführungsgeschwindigkeit der Completion Evaluierung drastisch verbessert. Deaktivierte Regeln werden nun blitzschnell und direkt als `INCOMPLETE` gewertet.

---

## [1.4.23] - 2026-03-01 (Moodle 4.x Completion State Fix)

### Behoben
- **Activity Completion (Critical):** Fixes a Moodle 4 completion state update race condition where custom rules were lost during answering/resetting cards:
  - `lib.php`: Ersetzt `leitbox_cm_info_static` durch die offiziell vorgesehene Moodle-Schnittstelle `leitbox_get_coursemodule_info`, um `cached_cm_info` korrekt mit dem `customdata` Array für Completion abzufüllen.
  - `classes/external.php`: Ersetzt veraltete `get_coursemodule_from_instance` Aufrufe durch `get_fast_modinfo`, damit `update_state` mit korrekten `cm_info` Objektklassen versorgt wird anstatt mit leeren Standard-Objekten.

---

## [1.4.22] - 2026-03-01 (Ultimate Moodle 4.x Completion Fixes)

### Behoben
- **Activity Completion (Bugfix):** Die Moodle 4.x Kompatibilität wurde grundlegend überarbeitet und stabilisiert:
  - `lib.php`: Fügt den fehlenden `leitbox_cm_info_static` Callback hinzu. Dieser ist essenziell in Moodle 4, damit Moodle weiß, welche Custom Rules aktuell für eine Instanz aktiviert sind.
  - `custom_completion.php`: Die Evaluierung greift nun verlässlich auf das von `leitbox_cm_info_static` gefüllte `$cm->customdata` Array zu (anstatt blind die Datenbank abzufragen). Unkonfigurierte Regeln werden nun immer ignoriert.
  - `mod_form.php`: Komplettes Re-Write der formularseitigen Rule-Verarbeitung (Preprocessing und Postprocessing) für eine fehlerfreie Speicherung aktivierter/deaktivierter Checkboxen via `$this->get_suffix()`.

---

## [1.4.21] - 2026-03-01 (Moodle 4.x Completion Logic Fixes)

### Behoben
- **Activity Completion (Bugfix):** Deaktivierte Abschlussbedingungen geben jetzt in Moodle 4.x korrekterweise `COMPLETION_INCOMPLETE` anstatt `COMPLETION_COMPLETE` zurück. Dadurch wird verhindert, dass eine neu erstellte Leitbox sofort als "Erledigt" markiert wird, weil deaktivierte Regeln im Hintergrund immer als "Erfüllt" gezählt wurden.
- **Toter Code:** Die alte, für Moodle 3.x geschriebene Funktion `leitbox_get_completion_state()` wurde restlos aus `lib.php` entfernt, da Moodle 4 diese ignorierte oder zu fehlerhaften Nebeneffekten führte.
- **Sicherheits-Check in view.php:** Bei der Markierung "Aktivität angezeigt" wird nun ordentlich vorher mit `is_enabled()` abgeprüft. Dadurch wirft Moodle keinen stillen Fehler mehr im Log.

---

## [1.4.20] - 2026-03-01 (Moodle 4.3+ Checkbox State Fix)

### Behoben
- **Activity Completion (Bugfix):** Es wurde nun eine exakte Replikation der nativen `mod_quiz`-Logik für Moodle 4.3+ Abschlussbedingungen eingebaut. Moodle vergibt bei Sammelbearbeitungen (Bulk Edit) im Hintergrund Suffixe an Formularfelder, was dazu führte, dass die Checkboxen der Abschlussbedingungen ihre Werte beim Speichern und Laden (data_preprocessing / data_postprocessing) verloren haben. Die Checkboxen setzen jetzt den vorausgehenden Zahlenwert (z.B. 10 Karten) korrekt zurück, wenn sie deaktiviert werden, und ihr Haken bleibt verlässlich gespeichert!

---

## [1.4.19] - 2026-03-01 (Moodle 4 Form UI Completion Fix)

### Behoben
- **Activity Completion (Bugfix):** Es wurde ein kritischer Fehler im Einstellungsformular in Moodle 4.0+ behoben. Weil die neuen numerischen Moodle-Regeln intern in einer `Checkbox-Gruppe` zusammengefasst waren, hat die Formular-Validierung fälschlicherweise beim Speichern "Keine Regeln aktiviert" an die Backend-Datenbank von Moodle gemeldet, selbst wenn ein Wert wie "10 Karten" eingetippt wurde. Die verwirrenden Checkboxen für numerische Werte wurden komplett entfernt. Ab sofort reicht es, native Moodle-Logik anzuwenden: Tippt man eine Zahl (`>0`) ein, ist die Regel automatisch aktiv! Ist das Feld leer oder `0`, ist die Regel deaktiviert.

---

## [1.4.18] - 2026-03-01 (Moodle 4+ Completion Tracking Fix)

### Behoben
- **Activity Completion (Bugfix):** Es wurde ein kritischer Fehler in der Kommunikation mit der Moodle 4+ Completion API behoben. Da die neuen `custom_completion` Standard-Klassen für Moodle 4 fehlten, interpretierte der Moodle-Core die Zwischenstände von LeitBox als "Ohne Regeln abgeschlossen" und markierte die Aktivität oft fälschlicherweise nach der ersten gelernten Karte als "Erledigt". Die Architektur wurde nun nativ an Moodle 4 (Klasse `mod_leitbox\completion\custom_completion`) angepasst und die Fallback-Berechnungen strikt abgedichtet.

---

## [1.4.17] - 2026-03-01 (Completion Data Preprocessing Fix)

### Behoben
- **Activity Completion (Bugfix):** Ein Fehler wurde behoben, durch den benutzerdefinierte Abschlussbedingungen (z.B. "Mindestens 6 Karten üben") beim Bearbeiten der Aktivität im Moodle-Formular nicht korrekt geladen und beim erneuten Speichern der Aktivität ungewollt auf `0` (deaktiviert) zurückgesetzt wurden. Dies führte dazu, dass die Aktivität bereits nach der ersten Karte fälschlicherweise als "Erledigt" markiert wurde. Die fehlende `data_preprocessing`-Methode wurde in der `mod_form.php` nachgepflegt.

---

## [1.4.16] - 2026-03-01 (Support Email Integration)

### Hinzugefügt
- **Kontakt & Support:** Die offizielle Support-E-Mail-Adresse (`leitbox.moodle@gmail.com`) wurde in die grundlegenden Projektdokumente (README, Marketing-Materialien, Code-Header) integriert, um eine zentrale Anlaufstelle für Anfragen und Bug-Reports zu etablieren.

---

## [1.4.15] - 2026-03-01 (Wording Refinement English Translation)

### Geändert
- **Sprachdateien (Englisch):** Die methodische und historische Richtigstellung im 'Wie funktioniert das?' Modal wurde nun auch für die internationale Version in `lang/en/leitbox.php` akkurat ins Englische übersetzt und übernommen.

---

## [1.4.14] - 2026-03-01 (Wording Refinement)

### Geändert
- **Modal "Wie funktioniert das?":** Der Einleitungstext, welcher das Lernstapel-System erklärt, wurde umgeschrieben. Die Methodik wird nun historisch korrekt Sebastian Leitner (1972) zugeschrieben, anstatt rein den allgemeinen Begriff "Spaced Repetition System" zu verwenden. Dies betrifft sowohl die PHP-Sprachdateien als auch die Hardcoded-Fallbacks im Vue-Frontend.

---

## [1.4.13] - 2026-03-01 (Language String Cleanup & UX Polish)

### Behoben
- **Sprachdateien (Deutsch & Englisch):** Es wurden identische (doppelte) veraltete Übersetzungs-Strings für das Session-Feedback und den "Karte gelöscht" Hinweistext im Kopf der jeweiligen Dateien `lang/de/leitbox.php` und `lang/en/leitbox.php` identifiziert und sicher entfernt. Der Quellcode ist nun sauber und verwendet ausschließlich die aktuellen Übersetzungen.

### Hinzugefügt
- **Admin-Interface:** In den Aktivitäts-Einstellungen (`mod_form.php`) für Moodle-Trainer wurden die drei offiziellen **Hilfe-Buttons** (Fragezeichen-Icons) neben den Abschlussbedingungen "Minimale Anzahl zu übender Karten", "Minimale Anzahl gelernter Karten" und "Alle Karten lückenlos bis Status Experte lernen" reaktiviert. Die erklärenden Tooltips waren in den Sprachdateien bereits vorhanden, aber in der Nutzeroberfläche zuvor nicht angebunden.

---

## [1.4.12] - 2026-03-01 (Robust Demo Deletion & Unit Tests)

### Geändert
- **Demo-Karten Bereinigung:** Die Logik zum automatischen Löschen der initialen Demo-Karten in `manage.php` wurde deutlich robuster programmiert. Anstatt blind die ersten 5 Karten zu betrachten, wertet das System nun per striktem Datenbank-Befehl aus, ob bereits eigene (Nicht-Demo) Karten angelegt wurden, bevor die Bereinigung zugelassen wird.

### Hinzugefügt
- **Unit Tests:** In `tests/external_test.php` wurden neue automatisierte PHPUnit-Tests hinzugefügt, um die Fehlerbehandlung bei ungültigen Box-Nummer-Abfragen (API Bounds Check) sowie die korrekte `DISTINCT`-Identifikation von einzigartigen Karten-Lernvorgängen innerhalb der Abschlussverfolgung mathematisch zu beweisen.

---

## [1.4.11] - 2026-03-01 (Code Review & Cleanup)

### Behoben
- **Backup API:** Ein ungültiger (`annotate_ids`) Aufruf mit totem Code in `backup_leitbox_stepslib.php` wurde entfernt, da das Plugin keine direkten User-IDs in der Haupt-Tabelle speichert.
- **Exception Handling:** Die veraltete Moodle 3.x Funktion `print_error()` in `manage.php` wurde durch die korrekte `throw new \moodle_exception()` ersetzt.
- **Demo-Karten Erkennung:** Das Erkennen von automatisch generierten Demo-Karten basierte auf fragilen String-Vergleichen (Text-basiert), die bei Übersetzungen gebrochen wären. Die Demo-Karten erhalten nun bei Installation intern den Datenbank-Category-Flag `demo` und werden darüber manipulationssicher identifiziert und gelöscht.
- **API Validierung:** In `external.php` wurde bei `get_cards_by_box` eine strenge Validierung für die Box-Nummer eingeführt (`$box < 0 || $box > 5`), die nun mit einem fatalen Fehler abbricht, wenn manipulierte REST-Anfragen gesendet werden.
- **Upgrade Pfade:** Anachronistische Versionsnummern (2024...) in der `db/upgrade.php` wurden bereinigt und an das Release-Jahr 2026 angepasst.

---

## [1.4.10] - 2026-03-01 (Moodle Forms API Checkbox Fix)

### Behoben
- **Abschlussbedingung Formular (Speicher-Bug):** Ein kritischer Fehler in `mod_form.php` wurde behoben. Die Checkbox für "Alle Karten gemeistert" war fälschlicherweise in einer Moodle Formular-Gruppe (`addGroup()`) gekapselt. Dies verursachte beim Speichern ein verschachteltes Array (`$data['completion_all_mastered_group']['completion_all_mastered']`), weshalb Moodle den Wert auf der obersten Ebene nicht fand und immer `0` (deaktiviert) in die Datenbank speicherte. Die Checkbox ist nun ein vollwertiges `addElement` auf Hauptebene. Das Feld wird nun korrekt aus den Einstellungen im Backend gespeichert.

---

## [1.4.9] - 2026-03-01 (Completion SQL DISTINCT Fix)

### Geändert
- **Abschlussbedingung SQL (Fix für alle Bedingungen):** Alle 3 Completion-SQL-Abfragen verwenden jetzt `DISTINCT` um Mehrfachzählungen bei wiederholten Karten-Interaktionen zu verhindern. Bei der Bedingung "Alle Karten gemeistert" (Bedingung 3) wurde zudem der Aufruf von `count_records_sql` durch `get_field_sql` ersetzt, um eine fehlerhafte SQL-Übersetzung der Moodle-Core Engine beim Einsatz von `DISTINCT` abzufangen.

---

## [1.4.8] - 2026-03-01 (SQL Semantic Refinement)

### Geändert
- **Abschlussbedingung "Minimale Anzahl zu übender Karten":** Die zugrunde liegende SQL-Abfrage verwendet nun explizit `COUNT(DISTINCT cardid)` anstelle von `COUNT(id)`. Dies erhöht die semantische Klarheit massiv und garantiert, dass immer streng nach einzigartigen gelernten Karten (und nicht nach der Anzahl der Klicks) abgerechnet wird, falls zukünftige Updates die Struktur der Progress-Tabelle erweitern sollten.

---

## [1.4.7] - 2026-03-01 (Completion Default Logic Overhaul)

### Behoben
- **Vorzeitiger Abschluss (Basislogik):** Die interne Logik der Moodle-Abschlussverfolgung in `lib.php` (`leitbox_get_completion_state`) wurde von Grund auf korrigiert. Bisher ging das System optimistisch von `$completed = true` aus und suchte nur nach Fehlern. Dies führte bei neu angelegten Aktivitäten dazu, dass Bedingungen sofort "erfüllt" wurden, bevor der Schüler überhaupt startete. Die Funktion verlangt nun explizite, messbare Erfolge (Echte Datenbankeinträge) pro aktivierter Regel.

---

## [1.4.6] - 2026-03-01 (Completion Logic & Trigger Hotfix)

### Behoben
- **Vorzeitiger Abschluss (API Event):** Die in `1.4.1` eingeführte Live-Aktualisierung überschrieb Moodles Berechnungs-Logik ungeprüft mit `COMPLETION_COMPLETE`, weshalb bei der allerersten beantworteten Karte sofort alle Regeln als erfüllt galten. Das Skript ruft Moodles Evaluierungsnetzwerk nun formal mit dem Flag `COMPLETION_UNKNOWN` auf, wodurch die echten Backend-Regeln wieder das Zepter übernehmen.
- **Logikfehler "Mindestkarten":** Die Bedingung "Mindestanzahl an Karten" zählte bisher versehentlich alle Karteikarten-Klicks (also auch, wenn man drei Mal dieselbe Karte gelernt hat). Der SQL-Query zählt nun korrekterweise strikt die Anzahl an einzigartigen (einzelnen) Karteikarten, mit denen der User interagiert hat.

---

## [1.4.5] - 2026-03-01 (Syntax Error Hotfix)

### Behoben
- **Server Error (PHP Parse Error):** Behebt einen fatalen Syntaxfehler (fehlende Array-Klammer `];`) in der `view.php`, der aus einem fehlerhaften automatischen Merge des Completion-Tracker-Updates resultierte und zum HTTP 500 Fehler führte.

---

## [1.4.4] - 2026-03-01 (Moodle API Registration Fix)

### Behoben
- **Server Error (`coding_exception`):** Der verbleibende HTTP 500 Fehler trat bei der Neuanlage von LeitBox-Aktivitäten mit aktiven Abschlussbedingungen auf. Dies war eine sehr strikte Moodle-Regel: Ein Plugin, das Abschlussregeln definiert (`FEATURE_COMPLETION_HAS_RULES = true`), erfordert zwangsweise die Callback-Funktion `pluginname_get_custom_completion_rules()`. Diese fehlte im Moodle-Core des Plugins und wurde nun in `lib.php` nachgerüstet. Moodle stürzt beim Anlegen jetzt nicht mehr ab.

---

## [1.4.3] - 2026-03-01 (Moodle Core Database Hotfix)

### Behoben
- **Server Error (`dml_read_exception`):** Der verbleibende HTTP 500 Fehler wurde behoben. Die Ursache lag in einer systemfremden SQL-Abfrage (`SELECT ... ohne FROM`) innerhalb der `lib.php`, an der die strenge Moodle 4.x Datenbank-API bei der Abschluss-Prüfung abstürzte. Die Abfrage wurde in native Moodle-Funktionen (`count_records`) umgeschrieben.

---

## [1.4.2] - 2026-03-01 (HTTP 500 Hotfix)

### Behoben
- **Server Error (`view.php`):** Behebt einen kritischen HTTP 500 Fehler, der auftrat, weil die Moodle `completionlib.php` Bibliothek vor dem Aufruf des Trackers nicht explizit in die Laufzeit geladen wurde.

---

## [1.4.1] - 2026-03-01 (Completion Hotfix)

### Behoben
- **Abschlussverfolgung (Echtzeit):** Die Aktivität triggerte Moodles Abschluss-API (`update_state`) nicht korrekt live im AJAX-Backend. Die Abschlussprüfung wird nun nach jeder Karte sofort ausgelöst.
- **Abschlussverfolgung (Anzeige):** Aufruf von `$completion->set_module_viewed($cm)` zur `view.php` hinzugefügt, sodass "Aktivität muss aufgerufen werden" ebenfalls zuverlässig erfüllt wird.

---

## [1.4.0] - 2026-03-01 (Rebranding & Custom Completion Update)

### Geändert
- **Komplette Umbenennung:** Der Plugin-Name wurde aufgrund von Namenskonflikten projektweit von "Recall" in "LeitBox" umgewandelt (Dateien, Variablen, Pfade, Language-Strings).
- **Logos & Branding:** Einbau der neuen, zu 100% freigestellten transparenten PNG-Logos (`logo.png`, `icon.png`).

### Hinzugefügt
- **Neue Moodle-Abschlussbedingung ("Alle Karten gelernt"):** Lehrer können nun erzwingen, dass eine LeitBox-Aktivität erst dann den grünen Haken erhält, wenn der Schüler ausnahmslos *alle* Lernkarten erfolgreich in die Experten-Box (Box 5) befördert hat. Die Datenbank und Backupfunktionen wurden hierfür erweitert.

---

## [1.3.1] - 2026-02-28 (Performance & Reliability Update)

### Geändert
- **Performance (Dashboard Load):** Die `getBoxCounts` Funktion triggert nicht länger 6 parallele API-Aufrufe mit dem gesamten Kartendatenstrom. Ein neuer dedizierter, aggregierter REST-Endpunkt `mod_leitbox_get_box_counts` summiert die Karten serverseitig in Millisekunden und überträgt nur noch die 6 Zahlenwerte. Dies reduziert den Netzwerk-Payload bei 200 Karten um ca. 98%.

### Behoben
- **Race-Condition bei Frontend-Übersetzungen:** Wenn Moodle beim Ladezyklus Strings blockierte oder nicht fand, zeigte die Ansicht leere Platzhalter wie `[[showhint]]`. Ein robustes Fallback-Dictionary (`FALLBACKS`) in `Card.vue` fängt dies nun verlässlich ab.
- **Backup & Restore Link-Dekodierung:** Fehlende `LEITBOXINDEX` Decode-Rules in `restore_leitbox_activity_task.php` ergänzt, sodass in Kursen platzierte Links auf Flashcard-Decks bei der Wiederherstellung korrekt aufgelöst statt als `$@LEITBOXVIEWBYID*...` roh im Text stehengelassen werden. Abwärtskompatibilität für alte `SMARTCARDS`-Backups bleibt bestehen.

---

## [1.2.0] - 2026-02-28 (Kartenverwaltung & KI-Prompt Update)

### Hinzugefügt
- **KI-Prompt-Vorlagenauswahl:** 6 verschiedene Prompt-Templates (Standard, Wahr/Falsch, Vokabeln, Lückentext, Jeopardy, Transfer & Alltagsbezug) per Dropdown auswählbar. Der gewählte Prompt wird live im Vorschaufenster angezeigt und kann direkt kopiert werden.
- **Massenauswahl & Bulk-Delete:** Checkbox-System mit „Alle auswählen"-Funktion zum gleichzeitigen Löschen mehrerer Karten.
- **Kartenexport (.txt):** Exportfunktion, die alle Karten im nativen `===CARD===`-Format als Textdatei herunterlädt (reimportfähig).
- **Didaktisches Kartenlimit:** Hartes Limit von 200 Karten pro Aktivität mit erklärendem Hinweis. Server-seitig für Einzelkarten und Massenimport erzwungen.
- **Session-Feedback-Übersetzungen:** Alle 10 Feedback-Texte (Meisterwerk, Starkes Ergebnis, etc.) sind jetzt vollständig in Deutsch und Englisch verfügbar.
- **Fortschrittsbalken-Übersetzung:** Der Fortschrittstext und sein barrierefreies aria-label sind jetzt korrekt internationalisiert.

### Geändert
- **Plugin-Name vereinfacht:** Von „LeitBox Aktivität" zu „LeitBox" – konsistent mit Moodle-Namenskonventionen (Forum, Glossar, etc.).
- **Reset-Button:** Visuelle Umgestaltung von rot zu neutralem Grau für ein harmonischeres Dashboard-Layout.
- **Header-Layout:** Logo/Titel links, Buttons rechts – bündige Ausrichtung mit dem Fortschrittsbalken darunter.
- **KI-Prompt-Text:** Herstellerunabhängig formuliert („nutze ihn mit einer beliebigen KI" statt spezifischer Markennamen).

### Behoben
- **PHP Warning bei Bulk-Delete ohne Auswahl:** `Undefined variable $valid_cards` behoben, wenn „Ausgewählte löschen" ohne Checkbox-Auswahl geklickt wurde.
- **Fehlender `cancel`-String:** Der „Abbrechen"-Button zeigte `[[cancel]]` statt des übersetzten Texts – Sprachstring wiederhergestellt.
- **Hardcodierte deutsche Strings im Frontend:** Zwei Fortschrittstexte im Vue-Frontend waren nicht übersetzbar – durch `getString()` ersetzt.

---

## [1.1.0] - 2026-02-28 (Feedback & Onboarding Update)

### Hinzugefügt
- **Abgestuftes Session-Feedback:** Dynamisches 4-Stufen-Feedback (Starkes Ergebnis, Solide Leistung, Auf dem richtigen Weg, Wiederholung empfohlen) nach Abschluss eines Stapels basierend auf dem Anteil korrekter Antworten.
- **Masterpiece-Feedback:** Ein spezielles "Meisterwerk"-Erfolgsfenster erscheint, wenn alle Karten des Systems in der Experten-Box liegen und fehlerfrei absolviert wurden.
- **Visuelle Statistiken:** Zeigt nach dem Absolvieren einen Fortschrittsbalken und Couter für "Gewusst" (Grün), "Nochmal" (Gelb) und "Schwer" (Rot) in der jeweiligen Durchgangs-Zusammenfassung an.

### Geändert
- **Gezielte Ersteindruck-Kontrolle:** Die "Willkommen bei LeitBox"-Demokarte wird nun serverseitig *immer* an die erste Stelle gezwungen, selbst wenn die "Karten mischen"-Option in Moodle aktiv ist.
- **Texte & Sprachpakete:** Sämtliche Demotexte sowie die Feedback-Meldungen wurden sachlicher und erwachsener formuliert ("alle" statt "die meisten"). Vue-Fallbacks hinzugefügt, um Cache-Fehler zu vermeiden.
- **Logo Update:** Das LeitBox-Logo in der Moodle-Aktivität verwendet nun die saubere, freigestellte PNG-Version.

---

## [1.0.0] - 2026-02-27 (Stable Marketplace Release)

### Hinzugefügt
- **Reset-Funktion (API & UI):** Neues Moodle Web-Service-Backend und ein User-Interface Icon (`🔄`), um den eigenen Lernfortschritt sicher (inkl. Warnungs-Pop-up) vor Prüfungen auf "Neu" zurückzusetzen.
- **Barrierefreiheit (WCAG 2.1 AA):** Komplette Überarbeitung des Vue-Frontends für volle Screenreader-Kompatibilität (`aria`-Attribute), Tastaturfokus und semantisches HTML.
- **Branding-Assets:** Integration der finalen Logos (`Symbol.png` und `logo.png` im Header) mit angepasster Icon-Platzierung für Moodle-Aktivitäten.
- **Umbrella Fallbacks:** Neues Fallback-String-System in Vue integriert, um Platzhalter `[[...]]` bei noch nicht geladenen Sprachpaketen zu verhindern.

### Geändert
- **Rebranding zu "LeitBox":** Kompletter Rename aller Dateien, Sprachpakete und Datenbanktabellen von `mod_smartcards` auf `mod_leitbox`.
- **Didaktik-Update & Benennung:** Motivierende Box-Namen ("Einsteiger", "Lernender", "Fortgeschritten", "Erfahren", "Experte") statt nackter Zahlen integriert.
- **Spaced Repetition Logik:** "Schwer/Nicht gewusst"-Karten fallen nun motivierend nur um 1 Box zurück, anstatt komplett auf Box 0 zurückzusetzen.
- **Visuelles Branding & UI:** Komplettes Redesign des Dashboards mit entspannenden Teal/Navy Pastellfarben, schwebenden Boxen und dezenten Fortschrittsbalken.
- **Maturity Level:** Moodle Plugin-Status offiziell auf `MATURITY_STABLE` gesetzt (`version.php` Bump auf `2026022707`).
- Frontend Bundle neu kompiliert (`npm run build`), optimiert für Production.

---

## [0.1.0] - Initial Implementation (Beta)
### Hinzugefügt
- Grundlegendes Moodle-Modul-Setup mit Datenbanktabellen.
- Vue.js / Tailwind CSS Frontend-Basis.
- Leitner-System-Logik (Standard).
- Text-Import-Handler für KI-generierte Karteikarten.
- Basis Moodle Backup/Restore & Privacy APIs implementiert.
