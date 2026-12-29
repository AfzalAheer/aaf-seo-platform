# Third-party licenses

This document identifies the third-party components distributed with or required by AAF. Versions are pinned where applicable; preserve the notices and license texts when redistributing the product.

| Component | Version | License | Distribution / source |
|---|---:|---|---|
| SunEditor | 2.47.12 | MIT | Self-hosted runtime and stylesheet in `public/assets/vendor/suneditor/`; upstream project: [SunEditor](https://github.com/JiHong88/SunEditor). |
| ezyang/htmlpurifier | 4.19.1 | LGPL-2.1-or-later | Composer runtime dependency pinned in `composer.json` and `composer.lock`; upstream source: [HTML Purifier v4.19.1](https://github.com/ezyang/htmlpurifier/tree/v4.19.1). |
| Composer-generated autoloader | Composer-generated | MIT | Generated files under `vendor/composer/`; notice in `vendor/composer/LICENSE`. |

## SunEditor 2.47.12 — MIT

Copyright (c) 2017-2025 Yi JiHong.

The complete MIT permission and warranty notice is included with the distributed component at [public/assets/vendor/suneditor/LICENSE](../public/assets/vendor/suneditor/LICENSE). Keep that file with the SunEditor JavaScript and CSS assets.

Upstream source release: [SunEditor 2.47.12](https://github.com/JiHong88/SunEditor/tree/2.47.12).

## ezyang/htmlpurifier 4.19.1 — LGPL-2.1-or-later

Copyright (c) Edward Z. Yang.

AAF uses the unmodified Composer package `ezyang/htmlpurifier` version `4.19.1`, locked to source commit `5e0539132d934f936fbae2c88b55d58f9438623f`. The package's declared license is LGPL-2.1-or-later. Its complete upstream license text is reproduced in [docs/licenses/LGPL-2.1.txt](licenses/LGPL-2.1.txt) and is also available in the [upstream package](https://github.com/ezyang/htmlpurifier/blob/v4.19.1/LICENSE).

The package is not modified by AAF. Keep the Composer lock entry, this notice, and the LGPL text with redistributions that include the dependency. Consult the license itself for the applicable conditions when distributing the package or a product that uses it; this inventory is a component notice, not a legal opinion.

## Reproducibility

Run `composer install --no-interaction --prefer-dist` to install the exact dependency versions recorded in `composer.lock`. Update the lock file and this inventory together whenever a third-party dependency changes.
