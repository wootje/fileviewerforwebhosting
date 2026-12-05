# FileViewer 2.0.3

A compact, self-hosted PHP file browser with improved download and clipboard controls.

## What's new

- Consistent icon-only actions for opening folders, previewing media, copying file links and downloading files.
- Compact desktop action column and larger mobile touch targets.
- Clipboard confirmation and manual-copy fallback.
- Fixed the web server rule blocking the clipboard script.
- Versioned CSS and JavaScript URLs to refresh cached assets after updates.

## Installation / upgrade

Download `FileViewer-2.0.3-release.zip`, extract it into a dedicated public-download directory, and upload all application files including `.htaccess`. Back up first and preserve your existing `count_file.txt` when upgrading. PHP 8.1+ and Apache 2.4 or compatible LiteSpeed configuration are required. Follow the README security checklist before publishing. No database or cron job is required.

## Verification

SHA-256 of the installation ZIP:

`c1e69f3450923d4a8a27c578ff675db68ad9f7c25236c941aafd2123f787abb8`

The release preserves the existing v2.0.3 application unchanged. Local Apache/PHP 8.4.24 testing is documented in the included installation notes. Full live LiteSpeed/PHP 8.5 and browser clipboard testing have not been performed. The documentation images are offline renders using synthetic data.
