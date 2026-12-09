# SquidX Bricksdrop bar

A floating button stack for our template demo sites: Get this template, Unlock all templates, Hire us for a custom site, and a close button. It renders only on `sqxpreview.com` and `thesquidx.com`, so it does nothing on any other domain.

## Install (once per site)

1. Download `sqx-bricksdrop-bar.zip` from the [latest release](https://github.com/ashfad0273/sqx-bricksdrop-bar/releases/latest).
2. Plugins > Add New > Upload Plugin, then activate.
3. Settings > Bricksdrop bar: paste the template's own page on Bricksdrop.

After that the site updates itself from GitHub Releases (WordPress checks about every 12 hours).

## Release a new version

1. Change the plugin code.
2. Set the same new number in the `Version:` header and in `SQX_BD_VERSION` (both in `sqx-bricksdrop-bar/sqx-bricksdrop-bar.php`).
3. Commit, push, then tag and push the tag:

   ```bash
   git tag v1.0.1 && git push origin v1.0.1
   ```

The GitHub Action checks the tag matches both version numbers, builds `sqx-bricksdrop-bar.zip` and publishes the release. Sites pick it up from there.

To update a site right away: Dashboard > Updates > Check again.

## Notes

- Contains no keys or logins, only public links.
- Install it as a normal plugin (not in `mu-plugins/`), or it will not update.
- Keep two-factor sign-in on this GitHub account: whoever can publish a release can change the code on every demo site.
