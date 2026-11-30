# Changelog

All notable changes to this project are documented in this file.
The format follows [Keep a Changelog](https://keepachangelog.com/en/1.1.0/).

## [Unreleased]

### Added

- Publisher manifest for the REGINALD registry at `/.well-known/mx-cogs.json`,
  built from public pages with a provenance record, per site.
- Site set `cms-provenance/provenance-reginald` with the settings
  `provenance.reginald.namespace`, `publisherName` and `contact`.
- Commands `provenance:reginald:register` and `provenance:reginald:status`;
  the API token comes from `REGINALD_API_TOKEN`.

### Security

- The manifest middleware now runs explicitly before backend and frontend
  authentication and the preview simulator. Before, it ran after both
  authentication middlewares by chance of the dependency order; a change in
  that order could have let a preview with `ADMCMD_simTime` put scheduled pages
  into the manifest cached for everyone.
- Text from the registry (error messages, listing URL, status) is printed
  without control characters and with console formatter tags escaped, so a
  registry answer cannot send terminal escape sequences.
- Sites whose base names no host (for example `/`) get no manifest; the
  request's Host header no longer decides the publisher domain and the URLs.
