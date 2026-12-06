# Upgrade guide

What to change in your project when you move to a version that breaks something. The full list of changes is in the [CHANGELOG](CHANGELOG.md).

## From 0.2 to 1.0

- Requires `masilia/ibexa-admin-kit` `^1.0` (it was `^0.2`), `masilia/ibexa-sites` `^1.0` (it was `^0.3`) and PHP `^8.3`. Update them together: `composer update masilia/ibexa-consent masilia/ibexa-sites masilia/ibexa-admin-kit`. A project that requires one of them itself has to raise its constraint. `masilia/ibexa-sites` 1.0 refuses (`conflict`) `masilia/ibexa-blocks` older than 0.13 and `masilia/editorial-toolbox` older than 1.0: update those too if the project has them.
- Rebuild the admin after updating (`php bin/console ibexa:encore:compile`) and hard-reload the page.
- Nothing changes in the configuration, the commands, the routes, the Twig function or the capabilities. A project that built its own admin pages on the kit follows [the guide of the kit](https://github.com/MasiliaLabs/ibexa-admin-kit/blob/main/UPGRADE.md).
