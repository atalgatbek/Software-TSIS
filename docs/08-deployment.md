# T8. Deployment, Launch Evidence

Hosting: **InfinityFree** free plan. Do **not** buy any hosting, domain or premium plan.

## 1. Step-by-step deployment

### 1.1 Account and subdomain
1. Create an account at infinityfree.com. Turn on two-factor authentication if offered and use a unique password (risk "account security", T2).
2. **Hosting Accounts → Create Account.** Choose a free subdomain, for example
   `abilkhaiyr.freedev.app` (the brief allows `YourStudentID.freedev.app`; a name is also
   fine and does not expose your student ID).
3. Wait until the account status is **Active** (can take a few minutes).

### 1.2 HTTPS
1. Open `https://<subdomain>` in the browser. If HTTPS does not work yet, go to
   **SSL Certificates** in the InfinityFree panel, request the free certificate for the
   subdomain and wait until it is issued.
2. Only when `https://` works, keep the HTTPS redirect in `.htaccess` (it is already
   there). If you must test before SSL is ready, temporarily comment out the four
   `Rewrite…` lines and restore them later.

### 1.3 Database
1. **MySQL Databases → Create Database** (for example name `site`).
2. Write down: **MySQL host** (`sqlXXX.infinityfree.com`), **database name**
   (`if0_XXXXXXXX_site`), **username** (`if0_XXXXXXXX`) and **password** (the hosting
   account password shown in the panel). Never put them in Git or in the report.

### 1.4 Prepare the two private files on your computer (never commit them)
1. `public/app/config.php` — copy of `config.example.php` with:
   ```php
   'db' => [
       'dsn' => 'mysql:host=sqlXXX.infinityfree.com;dbname=if0_XXXXXXXX_site;charset=utf8mb4',
       'user' => 'if0_XXXXXXXX',
       'password' => '...',
   ],
   'setup_token' => '<long random string, 24+ characters>',
   'debug' => false,
   ```
   A random token can be made with any password manager.
2. `public/app/private-content.php` — the private area texts (CV, notes and plans, private
   contacts, project drafts). A filled draft was given to you separately (not in Git);
   check every line before uploading.

### 1.5 Upload
1. **Online File Manager** (or FTP with FileZilla, data under **FTP Details**).
2. Open the folder **`htdocs`**. Delete the default `index2.html` / placeholder file if present.
3. Upload the **contents** of the `public/` folder (not the folder itself) into `htdocs`:
   `.htaccess`, all `*.php`, `app/`, `assets/`, `private/`. Hidden files like `.htaccess`
   must be included (in FileZilla: Server → Force showing hidden files).
4. Upload `config.php` and `private-content.php` into `htdocs/app/`.
5. Easiest way: zip the contents of `public/` and use **Upload & Unzip** in the File Manager.

### 1.6 Create tables and accounts
1. Open `https://<subdomain>/setup.php`.
2. Enter the setup token, an **owner** username + strong password (only for you), and a
   **reviewer** username + password (12+ characters, used nowhere else; this goes into
   `04_Demo.txt` for the teacher).
3. After "Accounts created": in `htdocs/app/config.php` set `'setup_token' => ''` **and
   delete `htdocs/setup.php`**. Check that `https://<subdomain>/setup.php` now shows 404.

### 1.7 Backup (dependability)
- Source code: GitHub repository (every commit) + the release tag `v1.0.0`.
- Private files (`config.php`, `private-content.php`): keep a copy in a private place
  (e.g. password manager / private cloud folder), **not** in the repository.
- Database: phpMyAdmin → Export → SQL, once after launch (contains only accounts and messages).

## 2. Launch checklist (test the public URL)

Do this on the **deployed** site, on a computer and on a phone. Put screenshots in
`docs/evidence/launch/` and fill the "Result" column.

| ID | Check | Expected | Result |
|---|---|---|---|
| L-01 | Open `http://<subdomain>` | Redirects to `https://` with a valid certificate (lock icon) | ✅ 2026-11-28 |
| L-02 | Open every page from the menu: Home, Education, Projects, Interests, Plans, Contact, Privacy, Log in | All open, the menu item is highlighted | ☐ |
| L-03 | On each page switch ҚАЗ → РУС → ENG | Same page, text and browser tab title change | ☐ |
| L-04 | Open another page after choosing Kazakh | Still Kazakh | ☐ |
| L-05 | Look at Kazakh letters ә ғ қ ң ө ұ ү һ і on Home and Education | Shown correctly, no "?" or "Ã" | ☐ |
| L-06 | All assets load (styles, theme button, favicon) | No broken styles, DevTools Console has no 404 | ☐ |
| L-07 | Theme button → dark, reload | Stays dark | ☐ |
| L-08 | Contact form: send empty → errors; send valid message | Localized errors; then "Thank you!" | ✅ 2026-11-28 localized errors; valid message (Kazakh page) stored |
| L-09 | Log in as owner → Private area → message from L-08 visible → delete it | Works | ✅ 2026-11-28 message visible to owner with sender, time (UTC) and language; delete button present |
| L-10 | Log in as reviewer | 4 sections visible, no "Messages" section | ✅ 2026-11-28 |
| L-11 | Log out, press Back, reload | Redirected to login | ☐ |
| L-12 | Wrong password 6 times (use a fake username) | "Too many failed attempts" | ☐ |
| L-13 | Open `https://<subdomain>/app/config.php` and `/app/private-content.php` | 403 Forbidden (no content) | ✅ 2026-11-28 (`/app/config.php` → InfinityFree 403 page) |
| L-14 | Open `https://<subdomain>/setup.php` | 404 (setup disabled and deleted) | ✅ 2026-11-28 — localized 404 (`launch/04-setup-disabled-404-kk.png`) |
| L-15 | Open `https://<subdomain>/abc` | Localized 404 page | ☐ |
| L-16 | Phone (real device): menu button, language switch, form, no sideways scrolling | Works | ✅ 2026-11-28 iPhone: menu, Russian, dark theme |
| L-17 | securityheaders.com or browser DevTools → Network → Response headers | CSP, X-Frame-Options, X-Content-Type-Options, Referrer-Policy present | ☐ |
| L-18 | Lighthouse (Chrome DevTools) on Home, mobile | Note Performance / Accessibility / Best Practices / SEO scores | ☐ |

## 3. Release record

Fill in after the launch (also goes into `submission/04_Demo.txt`).

| Item | Value |
|---|---|
| Public URL | `https://talgatbekabilkhaiyr.freedev.app` |
| Repository | `https://github.com/atalgatbek/software-tsis` |
| Release tag | `v1.0.0` |
| Final commit identifier | `git rev-parse v1.0.0` → `…………………` |
| Launch date | 2026-12-.. |
| Screenshots | `docs/evidence/launch/` (desktop light, desktop dark, mobile, three languages, private area) |

To create the tag after the last change: `git tag -a v1.0.0 -m "Submitted release" && git push origin v1.0.0`.

## 4. Deployment log (2026-11-28)

| Step | Result | Evidence |
|---|---|---|
| Hosting account `if0_43556544`, subdomain `talgatbekabilkhaiyr.freedev.app` | Active | — |
| SSL | Free subdomains are protected automatically by a system-wide certificate (no custom certificate possible) | InfinityFree message |
| First visits | `ERR_CONNECTION_TIMED_OUT`: the owner's DNS still returned an old IP (199.59.243.225). Fixed by flushing the DNS cache and switching DNS to 1.1.1.1 / 8.8.8.8 | `launch/02-dns-lookup-old-ip.png` |
| Upload | `htdocs-upload.zip` via Upload & Unzip; `config.php` and `private-content.php` into `htdocs/app/` | `launch/01-files-uploaded-htdocs-app.png` |
| `setup.php`, first try | "Cannot connect to the database": the database name in `config.php` was the panel's placeholder `if0_…_XXX`, not the real `if0_…_site` (DEF-14) | — |
| `setup.php`, second try | Tables ready, owner and reviewer accounts created | `launch/03-setup-accounts-created.png` |
| Setup disabled | `setup_token` emptied, `setup.php` deleted → 404 | `launch/04-setup-disabled-404-kk.png` |

Public-page screenshots of the launch checks are in `docs/evidence/launch/`
(05 contact, 06 localized validation errors, 07 education in Kazakh, 08 `/app/config.php`
→ 403, 09 Kazakh home page before the name fix, 10 phone with the Russian menu and dark
theme). Screenshots of the private area are **not** stored in this public repository
because they show private content; the owner keeps them for the demonstration.

## 5. Known hosting limitations (InfinityFree free plan)

- **No outgoing email** from PHP is guaranteed → the contact form stores messages in the
  database; the owner reads them in the private area (no email notification).
- **Bot protection page:** InfinityFree may show a JavaScript check (`aes.js`, cookie
  `__test`) to clients without JavaScript. Real browsers pass it; command-line tools
  (curl, some online checkers) and the "works without JavaScript" mode may see the check
  page instead of the site on the **first** visit. Automated tests therefore run locally.
- **Visitor IP address:** the site uses `REMOTE_ADDR`. If the host puts a proxy in front,
  all visitors may share the proxy's address, so the per-IP limits become stricter than
  intended (a second, per-username limit exists for login). Forwarded headers are not
  trusted because visitors can fake them.
- **Resource limits:** daily hits and CPU limits; a sudden traffic spike can suspend the site
  for some hours. Not expected for a personal site.
- **SSL:** the free certificate must be activated in the panel; until then only HTTP works.
- **No SSH / cron:** old contact messages are deleted when a new message arrives (not on a schedule).
- **Uptime:** InfinityFree sometimes shows "Websites hosted on … IP addresses are unreachable"
  (also visible on the teacher's slide). The site may be temporarily unavailable without any change on our side.
