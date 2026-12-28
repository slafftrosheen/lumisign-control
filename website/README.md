# LumiSign Control™ website

[Live product page](https://reclamefabriek.eu/lumisign-control/) · [Signage Research](https://reclamefabriek.eu/signage-research/)

The public website runs on the RFWS PHP host. This repository owns the product page, six translations, research copy, storefront simulator, 3D viewer, models and posters. The shared navigation, profile catalogue and admin shell live in [RFWS](https://github.com/slafftrosheen/RFWS/tree/release/rf27-lumisign).

## Build and check

Run `npm ci` and `npm run build` inside `website/source/studio` after changing the 3D viewer. Commit its generated bundle with the source. Regenerate the minified CSS and JS with `node website/source/studio/build-page.cjs`. Run `php -l website/page.php` and `python website/check.py` from the repository root.

## Release

A push checks the website. Publishing requires a reviewed commit from main. From the production console, use the installed copy of the release tool with `python3 /var/www/rfws/lumisign/deploy.py publish FULL_MAIN_SHA`. The server retrieves the website files directly from the public GitHub origin, checks the exact revision and runs application checks before switching the active release. It restores the previous release on failed HTTP checks. To reverse a successful release use `python3 /var/www/rfws/lumisign/deploy.py rollback FULL_MAIN_SHA` with the active revision.

The initial installation imports an explicitly pinned RFWS catalogue revision. Subsequent product releases inherit the active site and replace only the product module. The CMS can override packaged copy. Firmware builds and flashing are separate from web releases.

