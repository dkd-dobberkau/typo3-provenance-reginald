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
