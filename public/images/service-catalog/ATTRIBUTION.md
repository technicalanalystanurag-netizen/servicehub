# Service Catalog Image Attribution Register

This folder contains the locally hosted artwork used by the Digital Cafe service
catalog (`/services`) and the homepage service strip. No third-party image is
hotlinked: every file below is served from this application.

## Current assets

All nine files are **original vector illustrations created for this project**
(SVG, 900x675, no external photography, no EasyFormApply or other competitor
assets). They are project-owned artwork released under the same license as this
repository. No attribution is legally required, but provenance is recorded here
for auditability.

| File | Purpose | Origin | License | Added |
| --- | --- | --- | --- | --- |
| `identity.svg` | Identity & Documents category + fallback | Original project illustration | Project license | 2026-12-13 |
| `certificates.svg` | Government Certificates category + fallback | Original project illustration | Project license | 2026-12-13 |
| `schemes.svg` | Government Schemes category + fallback | Original project illustration | Project license | 2026-12-13 |
| `education.svg` | Education & Exams category + fallback | Original project illustration | Project license | 2026-12-13 |
| `employment.svg` | Employment & Jobs category + fallback | Original project illustration | Project license | 2026-12-13 |
| `digital-desk.svg` | Digital & Cyber Cafe category + fallback | Original project illustration | Project license | 2026-12-13 |
| `travel.svg` | Travel & Ticketing (inactive category) | Original project illustration | Project license | 2026-12-13 |
| `utilities.svg` | Utility Bills & Recharge (inactive category) | Original project illustration | Project license | 2026-12-13 |
| `business.svg` | Business & Tax (inactive category) | Original project illustration | Project license | 2026-12-13 |

Mapping is defined in `config/images.php` (`services.*`, `category_fallbacks.*`,
`categories.*`, `hero.slides`).

## Policy for adding licensed photography

If a real photograph replaces or supplements an illustration:

1. Use only Unsplash, Pexels, Wikimedia Commons, or another source whose license
   permits commercial use and modification.
2. Download the file into this folder. Never hotlink a remote URL.
3. Rename it descriptively, e.g. `pan-card-desk.jpg`.
4. Add a row below **before** referencing it in `config/images.php`.

| File | Source page URL | Author | License | Downloaded |
| --- | --- | --- | --- | --- |
| _none yet_ | | | | |

Do not add an image whose license or author cannot be documented. Do not use
screenshots of government portals, identity documents belonging to real people,
or assets copied from competitor sites.
