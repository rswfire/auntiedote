# Auntiedote

A small, deliberately boring photo-overlay-and-share tool. She bulk-uploads
photos; Auntiedote burns contact info + a QR code + heading/caption text onto
each one, renders correctly-sized versions per social platform, and hands back
finished images with a caption ready to post.

Built for one non-technical user (Andy) plus the owner. Hosted on the owner's
own infrastructure. **Images only, no video.**

## Governing principle

The app is **boring, linear, and lands in the same place every time.** On
sign-in you always arrive at the same screen — the daily flow. Nothing is
configured on the daily path: every knob is pre-baked into **styles** you
select and **platforms** you toggle. Creation (brands, styles) lives in a
separate Settings area, visited rarely. The daily flow only ever *selects*
from what already exists.

## Stack

- Laravel 12, PHP 8.3, PostgreSQL
- Blade + Tailwind (v4) + Livewire 4 + Alpine
- Laravel Fortify — session login wall, **no public registration** (two seeded
  users: owner + Andy)
- Intervention Image v3 (Imagick preferred, GD fallback) for compositing
- endroid/qr-code for QR generation
- Hetzner S3-compatible object storage (shared `rswfire` bucket)
- ULIDs for domain identifiers

## Local setup

```bash
# 1. Create the local database (Postgres)
createdb auntiedote

# 2. Install deps
composer install
npm install

# 3. Env — .env is preconfigured for local Postgres + the shared Hetzner
#    bucket. Confirm APP_KEY exists (php artisan key:generate if not).

# 4. Migrate + seed the two users, seed platforms, and example styles
php artisan migrate:fresh --seed

# 5. Run
npm run dev          # Vite
php artisan serve    # or use the nginx vhost below
php artisan queue:work   # render pipeline
```

Add to your hosts file: `127.0.0.1  auntiedote.rswfire.local`, and use
`deploy/nginx/auntiedote.local.conf`.

**Seeded users.** The two accounts (owner + Andy) are created from
environment variables — no credentials live in source. Set these in `.env`
before seeding:

```
SEED_OWNER_EMAIL=...
SEED_ANDY_EMAIL=...
SEED_PASSWORD=...
```

If `SEED_PASSWORD` is unset, the seeder generates a random one and prints it
once. Change passwords after first sign-in.

## Deploy

`deploy.sh` mirrors Autonomy's: `git reset --hard`, `npm ci && npm run build`,
`composer install`, `php artisan migrate --force`, restart the queue worker.

- nginx: `deploy/nginx/auntiedote.prod.conf` (issue TLS with certbot for
  `auntiedote.rswfire.com`).
- queue worker: `deploy/auntiedote-worker.service` — install as a systemd
  **user** unit (`~/.config/systemd/user/`), `systemctl --user enable --now
  auntiedote-worker`.

## S3 layout (Hetzner, disk `hetzner`, all private)

Everything lives under `clients/auntiedote/`:

```
clients/auntiedote/intake/{batch}/             raw uploads awaiting processing
clients/auntiedote/renders/{batch}/{platform}/ finished platform-sized outputs
clients/auntiedote/brands/{brand}/             brand logo + generated QR
clients/auntiedote/styles/{style}/             fixed-background images for styles
```

**Nothing is public-read.** Downloads and the Web Share file fetch are served
through authenticated app routes (stream or short-lived signed URLs), never
public URLs.

## Sharing model

No social APIs, OAuth, auto-posting, public share pages, or link-share URLs.
Delivery is file-based and works on every device.

- **Universal floor (every device):** Download the correctly-sized image, Copy
  the caption (image caption + brand's optional post footer), and Open
  Instagram / Open Facebook. On a computer you download and drag the file into
  the platform's web composer; the sites support desktop photo/carousel posting.
- **Progressive enhancement (feature-detected, mostly Android):** where
  `navigator.canShare({ files })` is true, a **Share** button fetches the render
  and calls `navigator.share({ files, text })`, opening the OS share sheet with
  the image attached. Absent that API, the button is simply omitted.

Why file-based instead of the Instagram publishing API: that API needs a
Business/Creator account, a Meta app, app review, and 60-day tokens refreshed
forever — a permanent maintenance burden that silently breaks in production.
The file-based floor plus Web Share needs none of that, keeps everything
private, and works on both her phone and a computer.

## Privacy

Everything stays behind the login wall and private in S3. The only manual step
left to the user is the final upload-and-paste into Instagram/Facebook.
