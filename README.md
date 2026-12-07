# تركيبة / Tarkeeba

A public community for perfume makers: oils and the supplier offers of them, real experiments with the numbers people actually used, results recorded over time, and side-by-side comparisons. Arabic first with full RTL, English on the same site, each page written in its own language. Reading is open to everyone; publishing, rating and reviewing need an account.

## What it records

Nothing a real person tried is turned away because a form had no box for it.

- **Oil and offer.** An oil is the material; an offer is one supplier's version of it. Anything rated is an offer, never a bare oil. The oil's score is a roll-up across offers and says how many ratings produced it.
- **Formula.** The recipe idea: title, owner, section, the oil or accord it is built around, summary, method.
- **Batch.** One real mixing session of a formula, with a version label the author chooses. Holds the components, the conditions and the provenance.
- **Components.** Unlimited rows with a role (oil, alcohol, water, additive, fixative, solvent, other), an optional link to a specific offer, an amount, and a unit. Units are data in the `units` table (g, mg, kg, ml, l, drop, part, %, plus any unit an admin adds). Mass and volume convert through a per-component density when one is given; otherwise the number stays exactly as written. The site also computes each component's share of the batch for comparison and filtering, and shows the author's own wording beside it.
- **Conditions.** Bottle size, batch size, alcohol type and stated strength, water, mixed-on date, rest days, storage place, temperature, light exposure.
- **Observations.** Dated results on a batch: longevity, projection, sillage, colour, cloudiness, sediment, stains, skin reaction, would-repeat, verdict. A formula is a curve, not one verdict.
- **Experiments.** A named group of batches that differ in one thing, rendered as a comparison table.
- **Free structured fields.** Named key/value pairs with an optional unit on any batch or observation, filterable, and promotable to a real field with a label and unit from the admin screen. No migration needed when a new variable appears.
- **Sources.** URL, platform, region, published date on any batch. Seeded accounts and seeded content are flagged everywhere so examples are never mistaken for member contributions.

Ratings: one per account per batch or offer, editable rather than repeatable, and scores are computed from real ratings only, always with their count.

Edits: quantities stay editable, and every save stores the previous numbers in a visible revision history on the batch page.

Duplicates: an admin can merge two oils or two offers; batches, components and ratings move to the surviving record, and duplicate ratings from the same person are collapsed to the higher one.

## Stack

Laravel 13 on PHP 8.4, Postgres in production (SQLite locally), server-rendered Blade with a small vanilla JS layer, no build step. Docker image with nginx + php-fpm style entrypoint for free hosting.

## Local

```bash
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate:fresh --seed
php artisan serve
```

Tests:

```bash
php artisan test
```

## Deploy

The image reads `DB_URL` (Postgres connection string), `APP_URL`, `APP_LOCALE`, `ADMIN_*` from the environment, runs migrations, seeds only when the database is empty, and serves on `$PORT`. See `docker/entrypoint.sh`.
