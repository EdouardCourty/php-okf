# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## What this is

A PHP library that parses and writes the **Open Knowledge Format (OKF)** — a Markdown-with-YAML-frontmatter format (spec: `GoogleCloudPlatform/knowledge-catalog`, `okf/SPEC.md`, v0.1 draft) for documenting knowledge as a directory tree of `.md` files ("concepts"), with optional `index.md` (directory listing) and `log.md` (update history) reserved files at any directory level.

Package: `ecourty/okf`, PHP >=8.3, PSR-4 root `Ecourty\Okf\` → `src/`, `Ecourty\Okf\Tests\` → `tests/`. No Symfony framework dependency — this is a plain library, not a bundle. Only runtime dependency is `symfony/yaml`.

## Commands

```bash
composer install

composer test              # full suite (Unit + Integration)
composer test-unit         # tests/Unit only
composer test-integration  # tests/Integration only
vendor/bin/phpunit --filter testMethodName   # run a single test

composer phpstan           # PHPStan, level max, analyzes src/ and tests/
composer cs-fix            # PHP-CS-Fixer, auto-fix
composer cs-check          # PHP-CS-Fixer, dry-run/diff
composer qa                # phpstan -> cs-check -> test, run this before considering work done
```

`cs-fix`/`cs-check` are invoked with a literal `.` path argument, which overrides the finder in `.php-cs-fixer.php` — so they also touch `examples/`, not just `src/`/`tests/`. Keep files there style-clean too.

`examples/01-read-and-modify.php` is a runnable end-to-end script (read → list → modify → write) useful for manually sanity-checking behavior; run with `php examples/01-read-and-modify.php`.

## Architecture

Layers, each with a single responsibility, wired together only through constructor injection with sensible defaults (every collaborator is `?Type $x = new Default()`-style optional, so any layer can be swapped/mocked without a DI container):

- **`Model/`** — immutable value objects (`final readonly class`): `Bundle` (root aggregate), `ConceptDocument`, `Frontmatter`, `IndexDocument`, `LogDocument`. Only `Frontmatter` has `fromArray()`/`toArray()` (it maps 1:1 to a YAML mapping); `ConceptDocument`/`IndexDocument`/`LogDocument` are assembled directly by parser/writer code since their "wire format" is structured text, not an array. `IndexDocument`/`LogDocument` deliberately keep their body as a raw string rather than parsing sections/entries or dated items out of it — see the invariant below.
- **`Parser/`** — turns raw text/filesystem into the model. `FrontmatterParser` splits `---`-delimited YAML from Markdown body. `BundleParser` walks a `FilesystemInterface`, classifies each `.md` file as `index.md`/`log.md` (reserved, via `Filesystem\BundlePath` constants) or a concept, and either eagerly builds a full `Bundle` (`parse()`) or lazily yields concepts one at a time (`iterateConcepts()`, a `Generator`, skips reserved files, never builds the aggregate — for memory-lean iteration over large bundles).
- **`Writer/`** — the mirror image of `Parser/`, one writer class per model type, composed the same way, ending in `BundleWriter`.
- **`Validator/`** — `ConceptDocumentValidator` applies OKF conformance rules, explicitly, on demand. **The parser never validates.** Parsing a concept with a missing `type`/`title`/etc. never throws — only a `validate()`/`getViolations()` call does. `ValidationMode::Lenient` (default; only `type` required, per spec §9) vs `ValidationMode::Strict` (also requires `title`, `description`, `timestamp`).
- **`Filesystem/FilesystemInterface`** — the only I/O seam in the library (`exists`/`read`/`write`/`listFiles`). `LocalFilesystem` is the default real implementation. `BundleParser`/`BundleWriter` take it as an optional constructor argument, which is how they're tested without touching disk (see `tests/Support/InMemoryFilesystem.php`, an in-memory fake keyed by absolute path string). `Filesystem\BundlePath` is a separate static-only helper (path joining, reserved-filename constants, directory/concept-ID derivation) shared by `BundleParser` and `BundleWriter` so the two stay symmetric.
- **`Exception/`** — abstract `OkfException extends \RuntimeException` base; concrete subclasses (`FrontmatterParseException`, `InvalidDocumentException`, `ConceptNotFoundException`, `BundleNotFoundException`, `FilesystemException`) carry structured context as readonly properties (e.g. concept ID, violations list, path) rather than just a message.
- **`Okf`** — facade composing a `BundleParser` + `BundleWriter`. `read()`/`write()`/`iterateConcepts()` for the common path; `getParser()`/`getWriter()` escape hatches for lower-level access (e.g. writing a single concept via `$okf->getWriter()->writeConcept(...)`).

### Design invariants to preserve

- **Lenient-by-default, spec-permissive parsing AND writing.** Neither the Parser nor the Writer layer ever calls `ConceptDocumentValidator` — a concept missing `type` (or any other field) parses and writes back out without error; only an explicit `validate()`/`getViolations()` call flags it. This is deliberately symmetric (not just the parser): it lets you round-trip a bundle that's only partially conformant, e.g. fixing one concept without validation blocking the write of the others. It also matches the OKF Python reference implementation, where `OKFDocument.parse()`/`.serialize()` never call `.validate()` either — that's a separate method the caller opts into. Don't add implicit validation to `Parser/` or `Writer/`; new conformance checks belong in `Validator/`.
- **`index.md`/`log.md` bodies are intentionally NOT structurally parsed.** Their conventional structure (spec §6/§7 — sections of bullet links; date-headed bullet entries) is loose prose, not a grammar, and OKF's own sample bundles include zero real `log.md` instances to validate a parser against. An earlier structured version of this code (sections/entries, dated day/item objects) silently dropped any line that didn't match its bullet regex — intro prose, wrapped descriptions — which is exactly the kind of data loss the round-trip invariant below exists to prevent. Don't reintroduce structural parsing here unless the shape is genuinely trivial (e.g. plain line splitting) and provably lossless; prefer keeping `IndexDocument`/`LogDocument::getBody(): string` as-is.
- **Round-trip fidelity.** `Frontmatter` preserves unknown YAML keys, and known keys whose raw value fails typed coercion (e.g. `tags` given as a scalar instead of a list), in `$extra` and re-emits them on `toArray()`. Any change to `Frontmatter`/`FrontmatterParser`/`FrontmatterWriter` should keep the round-trip integration tests passing (see Testing below), including the unknown/wrongly-typed-key-preservation assertions. `FrontmatterWriter` normalizes `Yaml::dump()` output to always end in `\n` before appending the closing `---` — Symfony's dumper omits the trailing newline for an empty array (`{}`), which without normalization silently merges the closing delimiter onto the same line and made re-parsing throw.
- **Everything is immutable.** All model classes are `final readonly`. "Modifying" a concept means constructing a new `Frontmatter`/`ConceptDocument`, not adding setters (see `examples/01-read-and-modify.php` for the pattern).
- **`FilesystemInterface` is the only mockable seam.** Don't introduce other I/O (HTTP, DB, etc.) or bypass this interface for file access — it's what keeps `BundleParser`/`BundleWriter`/`Okf` unit-testable without a real filesystem. Path joining/reserved-filename logic belongs in `Filesystem\BundlePath`, not duplicated locally — a trailing-slash bug in a hand-rolled path join once broke every relative path in the library.
- **PHP 8.3 compatibility in new code.** Composer requires `php: >=8.3`. Avoid PHP 8.4+-only syntax such as `new Foo()->bar()` without parentheses, or `mb_trim`/`mb_ltrim`/`mb_rtrim` (that's also why `mb_str_functions` is disabled in `.php-cs-fixer.php`, unlike some sibling projects' configs).
- **All `Ecourty\Okf\*` classes are imported via `use`, never referenced by inline FQCN** (`new IndexDocument(...)`, not `new \Ecourty\Okf\Model\IndexDocument(...)`), including inside `@see` PHPDoc tags.

## Testing

`tests/Integration/` exercises the whole read/write path against real fixture bundles on disk under `tests/Fixtures/`, each targeting a distinct region of the spec rather than one generic "happy path":

- `minimal-bundle/` — the spec's own Appendix A example.
- `full-featured-bundle/` — every optional structural feature at once: root `index.md` declaring `okf_version`, a nested `index.md`, a `log.md`, concepts nested two directories deep, full vs. minimal frontmatter, unknown extra keys, a wrongly-typed known field (`tags` as a scalar), absolute and relative cross-links.
- `bare-bundle/` — no `index.md`/`log.md` anywhere, a concept with no frontmatter block at all, a concept with an empty frontmatter block.
- `nonconformant-bundle/` — a concept missing the required `type` field, to prove parsing never throws and `ConceptDocumentValidator` catches it in both modes.
- `real-world/` — the three bundles vendored verbatim from the OKF reference implementation itself (`crypto_bitcoin`, `ga4`, `stackoverflow`; see its `README.md` for provenance). `tests/Integration/RealWorldBundleTest.php` proves the library reads, validates cleanly against, and round-trips real output of the reference implementation, not just our own fixtures.

When adding a spec behavior, prefer extending or adding a fixture bundle + integration test over asserting purely against in-memory/constructed objects — several real bugs here (the `LocalFilesystem` trailing-slash bug, the `IndexDocumentParser` frontmatter-on-non-root-index bug, the empty-frontmatter `FrontmatterWriter` bug) were only reachable through an actual parse → write → re-parse cycle on disk.

Don't assert the exact byte output of `Yaml::dump()` in tests — its formatting of edge cases (e.g. an empty array dumps as `"{}"` or `"{  }"` depending on the resolved `symfony/yaml` version) differs across the versions installed for different PHP runtimes. The CI matrix (PHP 8.3/8.4/8.5) can resolve different `symfony/yaml` versions per job because `composer.json` allows a broad range (`^6.4 || ^7.0 || ^8.0`); a test pinned to one version's exact formatting broke only on 8.3 in CI while passing locally. Assert the round-trip behavior (parse what was written) instead.

## Commit Messages

[Conventional Commits](https://www.conventionalcommits.org/): `type(scope): description`, e.g. `fix(writer): normalize empty frontmatter trailing newline`. Common types: `feat`, `fix`, `docs`, `test`, `refactor`, `chore`. Scope is typically the touched layer/directory (`parser`, `writer`, `model`, `validator`, `filesystem`) in lowercase.
