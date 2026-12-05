# FileViewer

<img src="fileviewer/logo.png" alt="FileViewer logo" width="64" align="right">

**A lightweight, self-hosted, read-only file browser for PHP web servers.**

FileViewer provides a compact directory listing with file-type icons, search, filters, sorting, previews and shareable download links. It is designed for public download directories and shared hosting, without a database or external dependencies.

**Version 2.1.0 · PHP 8.1+ · No database required**

## Screenshots

### Desktop — English, dark mode

![FileViewer dark theme with folders, file icons and action buttons](docs/images/desktop-dark.png)

<details>
<summary>Desktop — Dutch, light mode</summary>

![FileViewer in Dutch with the light theme](docs/images/desktop-light.png)

</details>

<details>
<summary>Mobile — Simplified Chinese, dark mode</summary>

<img src="docs/images/mobile-dark.png" width="390" alt="FileViewer in Simplified Chinese on a mobile viewport">

</details>

The screenshots use fictional demo files. Those files are excluded from both ZIP archives.

## Features

- 507 unique mapped file extensions, 43 file categories and 45 local file-type icons. Unknown types receive a generic icon; sensitive types remain blocked even when recognised.
- English, Dutch, Spanish, German, French and Simplified Chinese interface. English is the default.
- Breadcrumb navigation and current-folder search, type filtering and natural sorting by name, type, size or modification date.
- Server-side pagination: 50, 100 or 200 entries per page.
- Compact responsive layout, automatic light/dark theme, sticky table headers.
- Icon-only actions: open folder, preview supported media, copy download URL and download.
- Clipboard feedback and manual-copy fallback if browser permissions prevent copying.
- Selected raster image, audio and video previews after MIME validation; actual playback depends on browser codecs.
- Downloads streamed in 256 KiB chunks with single HTTP byte-range support.
- Browser tab title automatically uses the validated domain name.
- Simple homepage visit counter without application-level IP logging or tracking cookies. It counts visits, not unique visitors; your hosting provider may retain separate access logs.
- No database, Composer, cron, CDN, or external runtime API required.

## Requirements

| Component | Requirement |
| --- | --- |
| PHP | 8.1 or later; use a currently supported release |
| Web server | Apache 2.4 with `mod_rewrite` and suitable `AllowOverride`, or compatible LiteSpeed configuration |
| PHP fileinfo | Optional; required for inline MIME-checked previews |
| HTTPS | Recommended, particularly for clipboard access |
| PHP architecture | 64-bit recommended for files larger than 2 GiB |

v2.1.0 was locally tested with Apache 2.4.71 and PHP 8.4.28. LiteSpeed/DirectAdmin and PHP 8.5 are not production-tested. Nginx needs equivalent explicit access restrictions; it does not read `.htaccess`.

## Installation

1. Download `FileViewer-2.1.0-release.zip` from the repository's Releases section once published, or use the contents of the [`fileviewer/`](fileviewer/) directory in this repository.
2. Extract and upload the application files to a dedicated public-download directory or subdomain. Include the hidden `.htaccess` file. Do **not** deploy the whole repository: documentation and screenshots are for GitHub only.
3. Put only files that are intended to be public in the configured content root. By default this is the directory containing `index.php`.
4. Open the URL in your browser. The counter is created automatically if PHP has sufficient write permissions; otherwise create `count_file.txt` containing `0` and grant PHP write access to that file. Do not use permission mode `777`.
5. Enable HTTPS in the hosting control panel and perform the security checks below before making the site public.

No installer or database setup is necessary. For an update, back up your installation, overwrite application files including `.htaccess`, and preserve your existing `count_file.txt`. Remove obsolete `stats.php`, `data.php` and old `ip.txt` (or retain it securely outside the web root only if required). The release does not contain a counter file.

## Interface language

Use the language selector in the header and press the arrow to apply your choice. The current folder, filters, sorting and page are carried over. The language is stored in the URL, so you can bookmark a localized view (for example, `index.php?lang=nl`). A URL without a recognized language opens in English regardless of the browser preference. The copied download link contains only the file path parameter.

Language codes are `en`, `nl`, `es`, `de`, `fr` and `zh-Hans` (Simplified Chinese). Translations cover interface labels, file-type filters, application errors and clipboard messages. File names and extensions are shown as stored.

## Configuration

| Setting | Location | Default / purpose |
| --- | --- | --- |
| Content root | `fileviewer/index.php` — `FV_ROOT` | `__DIR__`; an allowed readable directory outside the web root is also possible |
| File type mappings | `fileviewer/fv-assets/types.php` | Edit extension-to-icon mappings |
| Exclusions | `FV_RESERVED` and `FV_BLOCKED` in `index.php` | Reserved and sensitive names/extensions |
| Interface translations | `fileviewer/fv-assets/translations.php` | English and five additional languages |
| Theme and layout | `fileviewer/fv-assets/style.css` | System light/dark preference |
| Visit counter | `count_file.txt` in the deployed app | Created on demand; locked during writes |

## Security and deployment checklist

FileViewer is a **public, read-only file browser, not an authentication system or private storage solution**. Never place secrets, private backups, untrusted uploads or unrelated websites in the published tree. Use hosting-level authentication for private deployments, covering all endpoints and assets.

The application validates requested paths, rejects symbolic links and hidden or reserved names, escapes HTML, restricts preview MIME types, and sets security headers including a restrictive CSP. `.htaccess` denies direct requests to files other than explicitly allowed application resources. The application blocklist is a supplementary safeguard, not a guarantee of confidentiality. File contents are not scanned for sensitive information or malware.

Before publishing, verify that:

- Direct requests to `count_file.txt`, `.htaccess`, sensitive files and ordinary content URLs return an access-denied or not-found response, not their contents.
- Requests via `index.php?download=example.zip` for intended public files work, while traversal attempts and symlinks are refused.
- CSS, JavaScript and icons load, and the copy button works over HTTPS.
- Your server honors `.htaccess` or equivalent server rules. If direct access restrictions fail, do not publish the installation.

See the [detailed Dutch deployment and test notes](fileviewer/README-FileViewer.txt) for additional information. No independent penetration test has been performed.

## Performance

FileViewer scans only the current directory and sorts matching entries before pagination. It does not recursively scan the entire file tree or require an index database. Very large directories still require a scan and sort on each request. Large downloads occupy a PHP worker; hosting limits and simultaneous downloads can affect performance.

## Release notes

See [CHANGELOG.md](CHANGELOG.md) for v2.1.0 and earlier changes and the [v2.1.0 release notes](docs/RELEASE-v2.1.0.md) for installation details.

## License and asset rights

No license was supplied with the original project archive. No new license is declared by this packaging step. The included logo and legacy PNG icons are carried over from the supplied source; their provenance and redistribution permissions have not been independently established. The repository owner should verify the rights to these assets and choose an appropriate license before public distribution. A publicly visible repository alone does not grant permission to reuse its contents.

<img src="https://img.shields.io/github/downloads/wootje/fileviewerforwebhosting/total.svg"></img>
