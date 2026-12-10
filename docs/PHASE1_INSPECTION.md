# Phase 1 — Inspection report (2026-10-12)

## Project directory
`/Applications/XAMPP/xamppfiles/htdocs/Sullemani_escursioni`
- `info/logo.jpeg` — 1280×698 JPEG, logo on a near-white background (no transparent/SVG version)
- `info/ZANZIBAR TOURS & EXCURSIONS.pdf` — 14 pages, English, 18 tour packages (read in full)
- `info/About Sullemani_escursioni Zanzibar.pdf` — 1 page: name, "Experience: 12 years", studied at Zanzibar Institute of Tourism Development (ZIToD)
- No existing Laravel app, no database dump, no photographs. Originals in `info/` left untouched.

## Brand palette (sampled from the logo)
| Role | Hex | Source |
|---|---|---|
| Primary — teal | `#2D737A` | giraffe, palm, sailboat line work |
| Primary dark — deep teal | `#1C5D63` | darker strokes |
| Accent — terracotta | `#AE6433` | the open hands |
| Text — charcoal | `#2E2E2D` | wordmark |
| Neutral — warm stone | `#BFCAC9` / off-white `#F5F9F8` | circle outline / background |

## Tour packages in the PDF
| # | Title (source) | Group | Options |
|---|---|---|---|
| 1 | Mnemba Island – Without Lunch | Sea | — |
| 2 | Mnemba Island – With Lunch | Sea | — |
| 3 | Nyange & Prison Island – With Lunch | Sea & culture | — |
| 4 | Nyange & Stone Town – With Lunch | Sea & culture | — |
| 5 | Nakupenda & Prison Island – With Lunch | Sea & culture | — |
| 6 | Nakupenda & Stone Town – With Lunch | Sea & culture | — |
| 7 | South Zanzibar – Jozani, Salam/Garden Cave, Mtende, The Rock | South Zanzibar | 7A with lunch / 7B without |
| 8 | Jozani Forest & Spice Experience – Without Lunch | Nature/culture | — |
| 9 | Jozani Forest & Local Village – Without Lunch | Nature/culture | — |
| 10 | Village Tour by Quad – Without Lunch | Adventure | — |
| 11 | Pungume Island – Full Day with Seafood Lunch | Sea | — |
| 12 | Safari Blue – With Lunch | Sea | — |
| 13 | Mikumi Safari | Tanzania safari | 13.1 day trip / 13.2 2D-1N by train / 13.3 3D-2N |
| 14 | Serengeti Safari – 3 Days (Tarangire & Ngorongoro) | Northern Tanzania | — |
| 15 | Serengeti Safari – 5 Days / 4 Nights (Tarangire, Ngorongoro, Serengeti) | Northern Tanzania | — |
| 16 | Serengeti Only – 5 Days / 4 Nights | Northern Tanzania | — |
| 17 | Selous / Nyerere – Day Trip | Southern Tanzania | — |
| 18 | Selous / Nyerere – 3 Days / 2 Nights | Southern Tanzania | — |

Proposed modelling: 1+2 could become one tour "Mnemba" with two options (with/without lunch), like tour 7 already is. To be decided by the owner — the seeder will keep them as 18 separate packages unless told otherwise.

## Content gaps and conflicts (flag for review)
1. **No prices anywhere** → every tour starts as "Prezzo su richiesta".
2. **No times, durations in hours, pickup points or meeting points** for the Zanzibar day tours → itineraries will be a sequence of stops, not timed; nothing invented.
3. Almost every inclusion is marked **"[to be confirmed]"** (boat, guide, transfers, snorkeling gear, entrance fees, meals, accommodation). Only these are stated firmly: lunch (2,3,4,5,6,7A,12), seafood lunch (11), 4 nights accommodation (15,16), 2 nights accommodation (18). Unconfirmed items will be stored with a `needs_review` flag and hidden from the public page until approved.
4. **Tour 14 conflict:** titled "Serengeti Safari – 3 Days" but the itinerary covers only Tarangire (day 1) and Ngorongoro (day 2) — no Serengeti. Needs a correct title.
5. Tour 14 day 3 is just "Safari and departure" — location unspecified.
6. Tour 13.2 "by train" — departure station and route not given.
7. Tour 7 "Salam Cave / Garden Cave" — unclear whether both or either.
8. **No company contact data**: phone, WhatsApp number, email, address, social links, legal entity — all missing. Not invented; must come from the owner.
9. **No photographs**: the PDF only contains four 160×160 icons. Real tour photos are needed (or licensed stock).
10. About PDF has only 3 facts (12 years' experience, ZIToD training). "Chi siamo" will need more input (founder's name/story, Italian-speaking guide? languages spoken, licences).

## Environment
| Item | Status |
|---|---|
| macOS XAMPP PHP / MySQL / Composer versions | **Not visible to Claude** — Claude's shell on this computer is a sandboxed Linux VM that only sees this folder, not `/Applications/XAMPP/xamppfiles/bin`. Run the commands below and paste the output. |
| Cloud build workspace | PHP 8.3.6 (pdo_mysql, pdo_sqlite, gd, intl, zip, mbstring), Composer, Node 22 |
| Package registry access | **repo.packagist.org is blocked (HTTP 403) by the organisation's network policy** from both Claude environments; npm registry works; GitHub works. |
| Design reference bluelotus.co.tz | Blocked from the shell; can be viewed through the browser instead. |

Commands to run on the Mac (Terminal):
```
/Applications/XAMPP/xamppfiles/bin/php -v
/Applications/XAMPP/xamppfiles/bin/php -m
/Applications/XAMPP/xamppfiles/bin/mysql --version
composer --version ; node -v ; npm -v
```
Laravel 12 needs PHP ≥ 8.2 with ctype, curl, dom, fileinfo, filter, mbstring, openssl, pdo_mysql, session, tokenizer, xml. XAMPP 8.2.x / 8.3.x qualifies; XAMPP 8.1 or older does not.

## Planned stack (pending the version check)
Laravel 12 · Blade + Tailwind CSS 4 + Alpine.js via Vite · MariaDB (XAMPP) · Laravel Breeze-style session auth for /admin · custom roles/permissions (Super Admin uniqueness enforced by a unique partial index + model guard) · barryvdh/laravel-dompdf for confirmations · Laravel Mail (SMTP from .env) with database queue + retry · spatie/laravel-sitemap or a native sitemap controller · PHPUnit feature tests on SQLite.
