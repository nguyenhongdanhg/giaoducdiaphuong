# Conventions — giaoducdiaphuong repo

- Deployment target is cPanel at `/home/capnachi/giaoducdiaphuong.com/` (account name is `capnachi`, NOT `capnhi`). PHP entry files live flat in `public/` and are copied to the web root; `config/config.php` sits beside them and is resolved from the script directory, not `../config/`.
- Update flow used in production (per user): `git pull` inside `/home/capnachi/repositories/giaoducdiaphuong` then `cp -R` of `public/.`, `admin/.`, `assets` into the web root. The cPanel `.cpanel.yml` Update/Deploy button has failed repeatedly on this server; prefer the terminal commands.
- Lint PHP with `php -l` on all changed files; verify with an HTTP smoke test (expect 200 on index, thu-vien, doc, admin login).
- Demo/showcase pages that must NOT go live on the site stay at repo root (e.g. `ui-styles.html`); only `public/`, `admin/`, `assets/`, `config/`, `sql/`, `.htaccess` get deployed.

## Guards (added after a mistake repeated)
- Before finishing, stop the servers and background commands you started; long-lived work goes in a job or the preview.
- Fix overflow, clipped text, overlap and low contrast that the browser check reports before calling UI work done.
