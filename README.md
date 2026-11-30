# Content Provenance: REGINALD

Publishes the pages of a TYPO3 site that carry a
[Content Provenance](https://cms-provenance.org) record as a publisher manifest
for the [REGINALD](https://reginald.allabout.network/) registry, at
`/.well-known/mx-cogs.json`, and registers the site with the registry from the
command line.

Sub-extension of [`provenance`](https://github.com/dkd-dobberkau/typo3-provenance).
The core extension stays free of any MX or REGINALD dependency.

> **Status: draft, TYPO3 14 only.** Not released, not for production.

## Why the manifest links back to provenance records

REGINALD resolves COG names to URLs on the publisher's site. Its own
attestations are not in use yet (0 of 98 entries were signed on 2026-11-30).
The manifest therefore carries two members REGINALD's own plugins do not emit:

- `content_provenance`: the site's audit endpoint
  (`/.well-known/content-provenance`), where signed records are listed;
- `document_uri` per COG: the `@id` of the page's provenance record.

A consumer can follow either to the site-held signature instead of trusting the
registry.

## Requirements

- TYPO3 14, PHP 8.2 or later
- `cms-provenance/provenance` 0.1

## Setup

1. `composer require cms-provenance/provenance-reginald` (once released)
2. Add the site set **Content Provenance: REGINALD publisher manifest**
   (`cms-provenance/provenance-reginald`) to the site.
3. Set the site settings in category *Content Provenance → REGINALD publisher manifest*:

| Setting | Meaning |
| --- | --- |
| `provenance.reginald.namespace` | Your registry namespace: `a-z`, `0-9`, words joined by single dashes. Empty or invalid: no manifest, the path is left to TYPO3 (404). |

The site base must be an absolute URL (`https://example.org/`). With a base such as `/`, the request's Host header would name the publisher, so no manifest is served.
| `provenance.reginald.publisherName` | Organisation name. Default: site identifier. |
| `provenance.reginald.contact` | **Published** contact address. Default: empty, omitted. |

The manifest lists public standard pages in the default language (as the core
extension defines "public") that carry a visible provenance record. Left out:
pages marked "no_index" (EXT:seo) and pages of other sites nested in the tree.

COG names come from the page slug (`/about/team` → `about-team`). When two
slugs flatten to the same name, the page with the lowest uid keeps it and the
others get their uid appended (`a-b-c-8`). Changing a slug changes the name.

The manifest is cached for an hour in the `hash` cache and flushed when a
listed page or the root page is edited; start and end times take effect within
the hour.

## Manifest format

REGINALD documents no schema; the schema URL its plugins cite returns 404. The
members follow the official WordPress plugin "MX Cogify"
(`includes/class-reginald-client.php`). Differences:

- no `content_hash`: the meaningful hash is the signed `contentHash` of the
  provenance record, which the audit endpoint lists;
- `content_provenance` and `document_uri` as above.

## Open questions to the registry operator

Asked before building the registration command; answers go here.

1. Does the registry keep unknown manifest members or drop them?
2. Is the manifest format above current?

## Registering with the registry

Registration needs a paid REGINALD subscription (`POST /api/v1/subscribe`,
Stripe checkout), which issues an API token (`reg_` + 64 hex characters).
The token is read from the environment only:

```bash
export REGINALD_API_TOKEN=reg_…
vendor/bin/typo3 provenance:reginald:register main   # checks the manifest is reachable, then registers
vendor/bin/typo3 provenance:reginald:status
```

The token is never stored, logged or printed; error messages redact it.

The registration request follows the official WordPress plugin. Nobody has
run it against the live registry yet, so treat the API contract as unverified.

## llms.txt

Out of scope. A read-only security review on 2026-11-30 ranked
[`web-vision/ai-llms-txt`](https://packagist.org/packages/web-vision/ai-llms-txt)
first for TYPO3 14: frontend restrictions, `no_index` respected, cache key
includes frontend groups. Watch out: its Markdown output renders content
elements from every `colPos`, including columns the backend layout does not
show.

## Development

```bash
composer install
composer test
```
