# Averpeak: landing page for averpeak.com

A one-page website for Siam Samin's outreach domain. Visitors from an outreach email land here, can confirm who is behind the domain, and are invited on to the main portfolio at **https://siamsamin.com/**.

Plain HTML, CSS and JavaScript. No build step, no frameworks, no third-party requests (system fonts only, no analytics, no forms).

## Folder structure

```
averpeak-site/
├── index.html                  The page (all text lives here)
├── 404.html                    "Page not found" page, in the same style
├── robots.txt                  Allows search engines, points to the sitemap
├── sitemap.xml                 One URL: https://averpeak.com/
├── README.md                   This file (not needed on the server)
└── assets/
    ├── css/
    │   └── styles.css          All styling, colours and animation
    ├── js/
    │   └── main.js             Scroll reveal, header, copy-email button
    └── img/
        ├── favicon.svg         Browser tab icon
        ├── apple-touch-icon.png  Home-screen icon (180 x 180)
        └── og-image.png        Link preview image (1200 x 630)
```

## Preview on your computer

- **Quickest:** double-click `index.html`. Everything except `404.html` works straight from the folder.
- **With a local server** (also lets you test `404.html`): open a terminal in this folder and run `python3 -m http.server 8080`, then visit http://localhost:8080

## Put it online

Upload the **contents** of this folder so that `index.html` sits at the root of the site for averpeak.com. `README.md` can stay behind.

- **cPanel / shared hosting:** upload everything into `public_html/`. If `404.html` doesn't show for missing pages, add `ErrorDocument 404 /404.html` to `.htaccess`.
- **Netlify / Cloudflare Pages / Vercel:** drag the folder in or connect a repository. No build command, publish directory is the folder itself. `404.html` is picked up automatically on Netlify and Cloudflare Pages.
- **GitHub Pages:** push the folder and enable Pages. `404.html` is picked up automatically.

Then check it over HTTPS at https://averpeak.com/ and paste the link into a message to see the preview card.

## What to edit

| To change | Where |
| --- | --- |
| Hero message ("Thank you for your interest...") | `index.html`, section `id="top"` |
| Portfolio link | Search for `https://siamsamin.com/` in `index.html` and `404.html` |
| Email address | Search for `siam@averpeak.com` in `index.html` (several places, including the structured data in `<head>`) |
| Facts in the "Who is behind averpeak.com" card | `index.html`, section `id="verify"` |
| Services and process steps | `index.html`, sections `id="services"` and `id="process"` |
| Colours | `:root` block at the top of `assets/css/styles.css` (`--accent` is the single accent colour) |
| Fonts | `--font-display` and `--font-body` in the same block |
| Link preview image | Replace `assets/img/og-image.png` (keep 1200 x 630) |

Motion is switched off automatically for visitors who set "reduce motion" in their system settings.

## Before going live

1. **Read the privacy note** in the footer of `index.html`. It says the site uses no cookies, analytics or forms, which is true of these files. If your host adds analytics, or you add a contact form, update it.
2. **Confirm the facts** in the "Who is behind" card (3+ years, based in Bangladesh) are the ones Siam wants public.
3. **Email authentication.** This page helps people verify the sender, but mail providers check DNS: make sure SPF, DKIM and DMARC records are set for averpeak.com so the outreach emails reach the inbox.
4. **Indexing.** The site is open to search engines. To keep it out of search results, change `Allow: /` to `Disallow: /` in `robots.txt` and add `<meta name="robots" content="noindex">` to `index.html`.

## Blog

Needs Apache hosting with PHP 7.4+ and the SQLite extension (usual on cPanel). GitHub Pages, Netlify and static Vercel cannot run it.

1. Upload the site, then create `blog/data/password.txt` containing a password of 10+ characters.
2. Open `https://averpeak.com/blog/admin.php` and sign in. The text file is replaced by a hash.
3. Make sure `blog/data` and `blog/uploads` are writable. Back both up; they are not stored in Git.

Features: drafts, scheduling, preview, categories, tags, search, pagination, media library, RSS, sitemap, 301 redirects for changed URLs, password change.

The admin sets a session cookie, so check the site's privacy note.

## Run it on your computer

Opening `index.html` directly shows only the landing page. The blog needs PHP.

1. Windows: install XAMPP (only its PHP is used), then double-click `start-windows.bat`. Mac or Linux: install PHP with SQLite, then run `sh start-mac-linux.sh`.
2. Create `blog/data/password.txt` with a password of 10+ characters, then reload the admin page.

Before deploying, do not upload your local `blog/data/hash` unless you want the same password on the live site.
