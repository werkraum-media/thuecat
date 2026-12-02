# EXT:thuecat — Repository Guidelines

Conventions for coding agents working in this package.

This package supports **TYPO3 v14.3** (`^14.3`) on PHP 8.4 and 8.5.

## Coding style

- Non-final classes expose `protected`, never `private`. Never write a private helper method, not
  even in a `final` class or a test: a private helper is how three copies of the same logic happen.
  A generic helper goes onto the abstract as `protected`; check whether it already exists there.
  An existing private helper is a defect to report, never a pattern. Thin delegating wrappers are fine.
- A variant of a method keeps the sibling's stem and names what differs
  (`jsonLDFromUrl()` → `jsonLDFromUrlIgnoringCache()`).
- Extbase types a model property from its same-named getter. A getter returning a list from a
  stored string is named apart (`get<Field>Members()`), or the property silently stays empty. The
  `@var string` docblocks on older models hold the type; `RemoveUselessVarTagRector` stays skipped
  for `Classes/Domain/Model`.
- Rector's rules, written that way from the start:
  - A `final` class whose properties are all `readonly` is a `final readonly` class with `private` properties.
  - An object that may be `null` is checked with `instanceof`, not `=== null`. A ternary on it tests the positive
    `instanceof` first.
  - A block statement (`if`, `foreach`, …) is followed by an empty line before the next statement.
  - Tests assert with `$this->assert*()`, never `self::assert*()`.
- Comments state **why**, or how to use something. The code already shows what it does. No prose,
  no narration of history or corrections.
- Every thrown exception carries a unique integer code — the unix timestamp of the moment it was
  written (`date +%s`). Never copy one.
- Exceptions extend `RuntimeException`, never `\Exception` or a narrower SPL class.
- A `::class` reference needs a matching `use`. Without one it passes `php -l` and silently
  resolves to the global namespace; config and array files are the riskiest place for this.
- No `@`-operator, and no `assert()` outside tests.
- Scalar parameters use `Connection::PARAM_*`, never `\PDO::PARAM_*`. Lists use
  `ArrayParameterType::*`; DBAL 4 removed `Connection::PARAM_*_ARRAY`.

## Fluid

- Templates use the `.fluid.html` extension; new ones follow suit.
- There is no `f:in` ViewHelper. Use `f:for`, or precompute in the controller.

## Database and TCA

- Never guess a column name. `l18n_parent` and `l10n_parent` differ per table, and a wrong name
  matches nothing **silently**. Read the schema through `TcaSchemaFactory`.
- `QueryBuilder` and `DataHandler` are stateful. Build a fresh instance per use; never inject,
  store, return one from a helper, or reuse one in a loop. `expr()` and `createNamedParameter()`
  must come from the same instance.
- `Connection::select()` filters deleted rows. In tests use `getQueryBuilderForTable()` with
  `removeAll()->add(new DeletedRestriction())` — never bare `removeAll()`, and never read absence
  as proof of a hard delete.
- Before changing a `showitem`, check `overrideChildTca` and `columnsOverrides` for that table. An
  override replaces the `showitem` as a whole and silently keeps the old field list.
- Only `*Repository` classes query the database. A query met in another class while editing it is
  a candidate for extraction; point it out.
- A new import log entry type needs four registrations: TCA `type` item, TCA `types`, XLF label,
  Extbase `subclasses` + `recordType`. `ImportLogEntry` is abstract, so a missing `recordType` row
  cannot hydrate, and a missing `types` entry hides `message`/`context`. The module then shows it
  only through a named accessor on `Domain/Model/Backend/ImportLog.php`.
- A new table that is a ThueCat record kind raises the question whether it joins
  `SiteScopedSelectFields::SCOPED_TABLES`. Ask; leaving a table out fails open (its selects offer
  every site) and can still be right. No test derives the list.
- A new table's TCA leaves `iconfile` out until the client delivers the icon. Never invent an SVG.
- `ExtensionConfiguration::get()` writes globals: a missing path triggers a sync from
  `ext_conf_template.txt`, so a declared key is never truly absent.

## Import

- Design from payloads, not from the ontology: ThueCat sends undeclared properties and omits
  declared ones. Count each field across every sample before adding a column; a field with no
  payload evidence is not built.
- An import configuration imports one record kind. A setting that varies by kind is one field,
  never one per kind.
- A property producing relations is its own capability: own bucket, anchor, storage pid, dedup map
  and relation field, collected on `ResolverContext` and flushed once. It never routes through the
  `@type` category path (`_categories`, `applyCategoryMapper()`).
- Keywords are not categories. They share `sys_category` and nothing else: categories come from
  the `@type` chain, keywords from `schema:keywords`; separate code path, anchor and field. Count and
  report them apart.
- A shared relation target (category, term, town, …) is found or created through a map on
  `ResolverContext`, never a local one, so two roots of one job stage it once.
- A new relation is not done without its removal: the same change says what happens when upstream
  drops one value and all values, removes relations (not targets), and reaps nothing for an owner
  whose fetch failed. Deferring removal is a written decision in the change.

## Testing

### Functional test bases

Every functional test extends one of these bases, never core's `FunctionalTestCase` directly.

| Base | Extends | Provides |
|---|---|---|
| `AbstractFunctionalTestCase` | core | the extensions thuecat needs to boot, the codappix data set trait, record read helpers (`countRows`, `fetchUidByRemoteId`, `fetchRowByRemoteId`, …), `fetchImportConfiguration`, DataHandler runners (`processDataMap`, `processCmdMap`) |
| `AbstractBackendTestCase` | functional | backend user, `LANG`, the `Fixtures/Import/Sites` site configurations |
| `AbstractImportTestCase` | backend | Guzzle faker, file access and media stubs, vocabulary seed, error log writer, empty-log assertion, fetch and import helpers |
| `AbstractFrontendTestCase` | functional | the `Fixtures/Frontend/Sites` site configurations, data set, root page TypoScript, request helpers |
| `AbstractCachingTestCase` | frontend | a storing `pages` cache backend, DataHandler save and delete helpers |
| `AbstractSyncChannelImportTestCase` | import | the `syncChannel` fixture with a fixed window, list and record URLs, channel staging |
| `AbstractImportConfigurationTestCase` | functional | extension configuration backup, site settings writer |
| `AbstractRemovalTestCase` | backend | job queueing and starting, a root's removal, the queued messages, the job record, a reference index row, a record's deleted flag |

- Extend the narrowest base whose setup and helpers the test uses. A test that runs no import
  does not extend the import base.
- A need shared by several test classes belongs in a base; a need of one class stays in that class.
- `$coreExtensionsToLoad`, `$testExtensionsToLoad`, `$pathsToLinkInTestInstance` and
  `$configurationToUseInTestInstance` are properties, never assigned in `setUp()`. Each base
  publishes its lists as constants. To add to one, redeclare the property and spread the constant
  of the base the class extends:

  ```php
  protected array $coreExtensionsToLoad = [...AbstractImportConfigurationTestCase::CORE_EXTENSIONS, 'scheduler'];
  ```
- `werkraummedia/events` is loaded by the functional base. TYPO3 does not enforce the dependency,
  so a list that drops it does not fail on that account.

### Conventions

- Tests render **this package's own stub templates**. Never load another package's template
  overrides into a test; add whatever output the assertion needs to the stub instead.
- Test doubles extend production classes, so a signature change fatals the suite at bootstrap.
  Grep `extends <ClassName>` under `Tests/` before changing a constructor or method signature.
- Prefer declarative CSV fixtures for new suites; existing suites standardise on the codappix
  trait and stay as they are for consistency.
- Expected dates come from the data, never from "now", and use a named zone rather than a fixed
  offset so DST cannot flip the suite.
- An assertion can record a bug as expected output. Check the fixture's source before suspecting
  the code.
- Run an unskipped test before analysing it. Empirical failure beats reading the diff.
- Read the base's `setUp()` and properties before extending or overriding anything.
- Unit tests extend PHPUnit's `TestCase` directly; no abstract unit base. Never split out a class
  holding a single test; drop a unit test whose behaviour a functional test already covers.
- A helper used more than twice goes onto the narrowest base as `protected`; used once or twice it
  is inlined. Grep `function <name>` under `Tests/` first: a same-named method in a subclass fatals
  the paratest bootstrap. Each task group ends with a duplication review of its tests.
- A test value playing a structural role (unmapped, unknown, invalid) can never become real: use the
  `test:` scheme (`test:UnmappedByConstruction`), never a live CURIE.
- Count default-language rows when asking whether a record was created (`fetchUidByRemoteId()`);
  fixture sites have several languages, and `sys_file_reference` holds one set per language.
- A re-import test seeds the prior rows and imports once; a second `importConfiguration()` is served
  from the fetch cache and proves nothing. A value changing between runs uses
  `importConfigurationBypassingCache()` with a second payload. A failing root fetch is retried three
  times; a reference fetch is not.
- Don't test core behaviour. A fixture that bypasses DataHandler carries the value DataHandler
  would have written.
- A broken shared fixture gets an isolated fix for that test; no fixture sweeps.
- `_setProperty()` on models is fine on 14.3; v15 removes it (#95823).
- Expect an exception message with `expectExceptionMessageIsOrContains()`, never `expectExceptionMessage()`; Rector
  rewrites the latter and fails CI.

### Coverage and mutation score

- New and changed code reaches **100% coverage and 100% MSI**, counted over the unit and functional
  suites together, with **no skipped mutants**. A score without coverage says nothing, so uncovered
  lines count as escaped.
- Report both numbers for the new code when a change is done.
- `Build/Scripts/infection.sh` runs Infection on `infection.json5` over the coverage of all suites in
  `.coverage/` (`coverage-xml/`, `junit.xml`); produce that with one PHPUnit run of every suite first.
  Without `--full` it is the gate: only lines changed against `origin/main` (`INFECTION_BASE`),
  uncovered code counted, 100% MSI, a 600 s per-mutant timeout, and any skipped mutant fails it. A
  skip means the covering tests outran the timeout; it is not a pass.
- `--full` mutates everything with the configured timeout and no threshold. Over the whole package
  (no further options) it ends with `Build/Scripts/check-quality-baseline.php`, which fails when line
  coverage or MSI fall below the baseline or the number of uncovered lines rises above it.
- Coverage, the gate and the full run are run locally, never in CI: the CI runner is too small to deliver
  reliable results for them.
- A change is not closed before a full run over the whole package has passed. In a planned change it
  is one of the last tasks of the QA group. Only the maintainer can waive it, and only on explicit
  request; never skip it unasked.
- `ProtectedVisibility` is off: non-final classes expose `protected` by design.
- The whole package is held at its recorded baseline (`Build/quality-baseline.json`): no change may lower the total
  line coverage or the total MSI, or add uncovered lines. Legacy code below 100% is tolerated, never imitated. Update
  the baseline when a change improves a value.
- Skipped mutants come from slow tests, not from missing ones. Infection skips by the run time of the whole
  covering test class. Make the tests faster; never raise the timeout or add tests only to get under it.

### Frontend tests in a non-default language

Three things must be right at once; missing one fails in a way that points at the wrong layer.

1. **Request by slug URL.** `InternalRequest::withLanguageId()` sets the v8 `L` parameter, which
   site routing ignores — the page shell renders translated while records stay default-language.
   Use `pageRequest($pageId, $languageId)` / `detailRequest(..., $pageId, $languageId)` on
   `AbstractFrontendTestCase`, which build the URL from the site's language base plus the page
   slug. Always pass the **default-language page uid**; the language aspect resolves the overlay.
2. **Translate the whole chain in the fixture**: the requested page, the storage folder holding the
   records, the storage folder holding `sys_category` rows, the categories, the records, and the
   content element. A partial chain is worse than none — a page-only translation makes the content
   element disappear. Use `l10n_parent` (pages) / `l18n_parent` (tt_content, our tables) only;
   `l10n_source` and `l10n_diffsource` are provenance and change no resolution. Translated content
   rows sit on the **default-language page uid**; only `pages` gets a row of its own.
3. **Fetch single records with `findByUid()`.** Core already configures it for this case. A
   uid-matching query cannot return a translated record: the language constraint demands the row's
   own language, so the default-language row fails the language test and its translation fails the
   uid test. Never work around this with `setRespectSysLanguage(false)` in our repositories.

Assertions: translated labels differ. The empty-state message is "Keine Daten vorhanden." in
German and "No data to show." in English — asserting the German string in an English request
passes on an empty page.

## Quality assurance page

`Documentation/Developers/QualityAssurance.rst` mirrors the QA setup and must stay true. A change to
a tool, its configuration, a `Build/` script, the CI workflow or a baseline's handling updates the
page in the same change. The Deptrac section mirrors `deptrac.yaml`: a layer, a collector's reach or
a rule that changes there changes in the table and the guarantees below it too. The Deptrac
baseline only shrinks.

## Frontend caching

Excluding a parameter from cHash also drops it from the page cache identifier: only safe for a
non-cacheable (USER_INT) action. Search and filter forms POST and redirect to GET, and keep their
parameters in the cHash so each result set gets its own page cache entry. A test extension that
registers an action differently from `ext_localconf.php` proves nothing about production caching.

## Static analysis

The PHPStan baseline is generated, never hand-edited: use the `--generate-baseline` command.
`$GLOBALS` errors get baselined; version-dependent ignores belong in `phpstan.neon`, where
regeneration cannot drop them.
