# Mutation testing

The unit tests and the code have one author, so a green suite says little by itself. This check asks the other
question: **when the code is wrong, does a test fail?**

Pest changes one detail of the code at a time (a *mutant*: `>` becomes `>=`, a call is removed, a `return` comes too
early) and runs the tests that execute that line. A mutant no test notices *survived*: the suite would let that wrong
answer through. The **score** is the share of mutants that were noticed. Code that no test runs counts against it.

## Run it

```bash
composer mutate                                                     # everything, about 45 seconds on 8 threads
tests/mutation/run.sh --path=core/src/Schema/Fields.php --min=0     # one class, while you write its tests
tests/mutation/run.sh --id=0d5e6da712b64a4b                         # one mutant again, by the id printed with it
```

It needs PHP with a coverage driver (pcov). Where PHP has none, the script starts itself again in a PHP 8.4 container
(`Dockerfile`, built on first use on top of the lab's WordPress image). The container gets a copy of the repo, no
network and no privileges: a mutant is this plugin with a fault put in, and one of them can write or delete files. CI
installs pcov itself (job *Mutation tests*) and needs no container.

Mutated:

- `core/src`: what is read from the elements, and the structured data made from it.
- `wordpress/src/Plugin.php`: **whose values may reach the head**. Text of protected pages once ended up in their meta
  tags (fixed in 0.6.1 and 0.7.1), so this is the file where a test that notices nothing costs most.
- `wordpress/src/Updates.php`: the update notice.

The other adapters are tested against the CMSs' own code by PHPStan and on real sites (`tests/e2e/`), not here. A new
path goes into `paths` in `settings` **and** into `<source>` in `phpunit.xml.dist`; without the second, every mutant in
it counts as not covered.

## The number

`min` in `settings` (beside `run.sh`) is the lowest score a run may have; below it the command fails. It only moves up:
raise it when the score has risen by a whole percent.

| Run | Mutants | Noticed | Survived | Not covered | Score |
|---|---|---|---|---|---|
| 2026-12-31, core and update notice, before new tests | 1685 | 1358 | 224 | 103 | 80.59 % |
| 2026-12-31, core and update notice, with the new tests | 1685 | 1514 | 76 | 95 | 89.85 % |
| 2026-12-31, the same with `Plugin.php` (what `composer mutate` runs) | 2145 | 1673 | 140 | 332 | 78.00 % |

The last line is lower on purpose. `Plugin.php` also holds the hooks of Yoast SEO and Rank Math, which only a site with
those plugins can prove (`tests/e2e/`). Leaving the file out would give a nicer number and guard nothing where the leak
was. Without `HeadOfARestrictedPageTest.php` the score is 71.75 % and the command fails.

## When the score falls

A change came in without a test that would notice it going wrong.

1. Read the list above the score: every survivor has its file and line, the change that was made, and an id.
2. For each one in the code you changed, write the test that fails with that change. Compare whole results
   (`assertSame`): a look at one field lets output through that is wrong beside it.
3. A mutant that no input can tell from the code is *equivalent*. Add it to the list below, with the reason.
4. Never lower `min` to get a push through. If the score fell because code was removed, say so in the commit.

## Survivors that stay

**Not covered, 332.** 95 are on lines PHP does not execute, constants: the lists of schema types, of days, of
availability values (93) and the size limit of the update file (2). Pest reports a mutant there as not covered whatever
the tests do. 237 are in `Plugin.php`: the hooks of Yoast SEO and Rank Math, the start of the plugin, and the notice on
an outdated YOOtheme Pro.

**Survived, 140.** Read on 2026-12-31:

| Where | Mutants | Why no test notices them |
|---|---|---|
| `Plugin.php`, the calls of `debug()` and its switch | 30 | The debug line, off unless `SEO_BRIDGE_DEBUG` is set |
| `Plugin.php`, the address of a page without a permalink, the order of hooks, defaults and casts | 34 | Seen on real sites, not here. None of them decides whether a page may be read |
| `Guard.php`, `Updates.php` | 12 | Shared files with shared tests (the same in every Yoolab plugin; they change at the source, not here) |
| Defaults: `'' → text`, `0 → -1`, `(string)` around a value that is text already | 39 | The default is only compared with one word, or refused by the next pattern, or the value cannot be `null` there |
| `OpeningHours::days()` | 10 | Upper and lower case are set twice, and the count to seven only stops a loop that always finds its day |
| `PrimaryImage.php`, `TypedNodes.php`, `JoomlaHead.php` and four more: `array_values`, `array_unique`, `array_filter`, a question asked twice | 15 | The list is only searched afterwards, so its keys, doubles and other values change nothing |

## Traps

- **Never pass `--processes`.** Pest hands it to the run of every mutant, PHPUnit refuses the unknown option, and a run
  that fails counts as a mutant noticed: 100 % of the covered code, meaning nothing. `--parallel` alone uses the CPUs
  the process may use.
- **Every test file must run alone.** `--parallel` gives each file its own process; a class or function defined in
  another test file is not there. Helpers shared by test files are in `tests/Support/`.
- **`composer mutate` has no time limit** (Composer stops other scripts after 300 seconds).
- Ids change with the path of the repo and with every edit of the file: they are good for one sitting.
