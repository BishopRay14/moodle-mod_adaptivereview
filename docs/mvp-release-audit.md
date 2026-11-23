# MVP Release Audit

Audit date: 2026-11-22

## Candidate scope

This audit covers the global repository, reusable sets, lifelong
student-card mastery, the `mastery-v1` scheduler, authoritative student
dashboard, privacy behavior, activity backup and restore, and validated CSV
import and export for repository sets.

## Passing gates

| Gate | Result |
| --- | --- |
| PHP syntax | Passed for every plugin PHP file |
| Moodle Code Checker | Passed with zero errors; advisory warnings remain |
| Plugin structure validation | Passed |
| Upgrade savepoint validation | Passed; 8 upgrade blocks match and are ordered |
| PHPDoc checker | Completed without an error exit |
| PHP Mess Detector | Completed without errors; advisory complexity findings remain |
| Front-end production build | Passed with no tracked bundle changes |
| PHPUnit | Passed: 41 tests, 273 assertions |
| Browser scenarios | Passed: 4 scenarios, 76 steps |
| Hosted compatibility matrix | Pending for RC3; RC2 passed Moodle 5.0, 5.2, and 5.3; PHP 8.2–8.4; PostgreSQL 16–17 |
| Hosted Mustache lint | Passed on Moodle's legacy and `public/` plugin layouts |
| Legacy migration rehearsal | Passed: 1 test, 20 assertions |
| Local Moodle upgrade | Passed for release-candidate version `2026112200` |
| Development data preservation | Confirmed: the test student's two cards remained at 0.5 mastery after upgrade |
| Live browser smoke test | Passed: activity, repository, and return navigation loaded without console errors |

The migration rehearsal converts an isolated database fixture back to the
legacy activity-owned schema, runs the complete upgrade, and verifies that
activity, card, mastery, session, and attempt identities and counts survive.

## Release status

The local RC3 gates are passing. The CSV management work remains isolated from pull
request #8 until that tested repository and scheduler release is merged into
`bm-main`. RC3 uses release metadata `1.0.0-rc3` and plugin version
`2026112200`.

## Non-blocking observations

- PHP Mess Detector reports advisory complexity and method-length findings in
  several established service, upgrade, privacy, and test methods.
- Moodle Code Checker reports warning-level cleanup opportunities for language
  string ordering, test coverage annotations, legacy guard statements, comment
  punctuation, and long lines. Its configured CI command exits successfully
  with zero coding-standard errors.
- The front-end build reports an old `caniuse-lite` database and a missing
  Moodle-root TypeScript alias file; neither prevents the production build.
- Production deployment should still follow the institution's normal database
  and Moodle-data backup policy before upgrade.
