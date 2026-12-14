# ext:seo_extended

Extension for tracking and editing the `seo_title` and `description` fields of pages.

## Installation

```bash
composer require gaya/seo_extended
```

## Description

Extension for tracking and editing the `seo_title` and `description` fields of pages. 
The module uses the page selected in the hierarchy as its starting point and displays only that page, its subpages, and their 
translations in the site's languages to which the user has access. 
Sibling pages and nested sites are excluded. 
Without a valid selection in the hierarchy, no pages are listed.

By default, the suggested lengths are 30 to 60 characters for the SEO title and 120 to 160 characters for the meta description, after
removing leading and trailing spaces.
These lengths do not measure width in pixels and do not guarantee search engine ranking.
The table flags any missing or out-of-range values; the form distinguishes between values that are too short and too long.

The table displays the status of each SEO field separately and follows the hierarchy order. By default, only standard pages
are listed; folder pages and other doktypes are excluded. Additional compatible page types can be listed by setting
`additionalSeoDoktypes` in the TYPO3 extension configuration to comma-separated doktype IDs (for example `1, 3`).
The standard page type remains included regardless of this setting. 
Individual or multiple editing uses the native TYPO3 form, limited to the two SEO fields and their permissions.
The module can display all SEO data or only pages marked for review; the filter is applied in the browser to the current page-tree selection.
The table pagination is client-side and follows TYPO3's record-list controls, shown above and below the table. 
Choose 10, 25, 50, or 100 rows per page (25 by default). 
The selection menu selects, deselects, or inverts all pages matching the active filter, including pages on other pagination pages.

## Configuration

The settings `seoTitleMinLength`, `seoTitleMaxLength`, and their description equivalents can be changed in the TYPO3
extension configuration under the SEO category. Each must be a positive integer and the minimum must not exceed the maximum;
invalid threshold values fall back to the defaults for their field. Set `additionalSeoDoktypes` to a comma-separated list
of doktype IDs to show compatible types in addition to standard pages. Invalid IDs are ignored, and folder pages remain excluded.
