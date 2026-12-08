# raider-io-sdk

A PHP 8.5 SDK for the Raider.IO API, published on Packagist as `fusani/raider-io`. [README.md](README.md) covers
usage, and [CONTRIBUTING.md](CONTRIBUTING.md) covers the development setup and the release process: read them
rather than copying them here.

## Before pushing

- Run `composer lint`, `composer analyse` and `composer test`. CI runs the same three, and nothing else.
- `composer test:live` (the `Live` suite in `tests/live`) calls the real Raider.IO API. It isn't part of CI, so run it
  by hand when a change touches a request or the fields it asks for.

## Changes and versions

- Add a line under `## [Unreleased]` in CHANGELOG.md for anything a user of the package would notice. Write each
  paragraph and list item on one line: GitHub Releases show every newline as a line break.
- Each new public method, service or optional parameter is a minor version. CONTRIBUTING.md lists what's major.
- A new endpoint needs a method, unit tests (mocked, no network), a live test and a row in the README.

## Releases

- Follow the steps in CONTRIBUTING.md. Tags are annotated (`git tag -a X.Y.Z -m X.Y.Z`), have no `v` prefix and go
  on a commit already on `development`: the release workflow rejects lightweight tags and tags off `development`.

## Gotchas

- New branches have no upstream, so push them with `git push -u origin <branch>`, not a bare `git push`.
- New issues reach the project boards through the shared workflow in Fusani-Applications/workflows.
  `.github/workflows/add-issues-to-boards.yml` only calls it, so fixes go there, not here.
