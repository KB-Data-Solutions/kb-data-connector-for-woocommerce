# Changelog

## [0.17.0](https://github.com/KB-Data-Solutions/kb-data-connector-for-woocommerce/compare/v0.16.1...v0.17.0) (2026-12-03)


### Features

* send the payments of orders whose payment never reached KB Data ([a2d7036](https://github.com/KB-Data-Solutions/kb-data-connector-for-woocommerce/commit/a2d7036c5624e897710ecb452b84869a8b3849a8))
* send the payments of orders whose payment never reached KB Data ([6c644d7](https://github.com/KB-Data-Solutions/kb-data-connector-for-woocommerce/commit/6c644d795ef9530818425485b1733336c0369ec3))

## [0.16.1](https://github.com/KB-Data-Solutions/kb-data-connector-for-woocommerce/compare/v0.16.0...v0.16.1) (2026-12-03)


### Bug Fixes

* reuse the access token and keep retrying orders and payments ([ebff34e](https://github.com/KB-Data-Solutions/kb-data-connector-for-woocommerce/commit/ebff34e1ff43f306d4551d664058c119b0097d26))
* reuse the access token and keep retrying orders and payments ([a9f1998](https://github.com/KB-Data-Solutions/kb-data-connector-for-woocommerce/commit/a9f1998c20ff11dcdc491f5a8dabc402dba5972e))

## [0.16.0](https://github.com/KB-Data-Solutions/kb-data-connector-for-woocommerce/compare/v0.15.0...v0.16.0) (2026-12-03)


### Features

* clear the sync status of every order to send them again ([ac54aff](https://github.com/KB-Data-Solutions/kb-data-connector-for-woocommerce/commit/ac54afffd7683da630dd5566d6aa172fbd5a8ebf))
* clear the sync status of every order to send them again ([29dc426](https://github.com/KB-Data-Solutions/kb-data-connector-for-woocommerce/commit/29dc4260b4d248d77eaa06ea70c11438195f96c2))

## [0.15.0](https://github.com/KB-Data-Solutions/kb-data-connector-for-woocommerce/compare/v0.14.1...v0.15.0) (2026-12-02)


### Features

* improve the Minox setup screen ([26a1850](https://github.com/KB-Data-Solutions/kb-data-connector-for-woocommerce/commit/26a1850eb1f8c0679b49d26ad0f21d07f623bd20))
* improve the Minox setup screen ([749a3b6](https://github.com/KB-Data-Solutions/kb-data-connector-for-woocommerce/commit/749a3b69d35cf4a066f710119f0f1f38dea128dc))


### Bug Fixes

* keep the Client ID and Secret when a password manager fills the settings form ([069a533](https://github.com/KB-Data-Solutions/kb-data-connector-for-woocommerce/commit/069a53341e2ef895935fc040dd3cd86cf36ceb48))

## [0.14.1](https://github.com/KB-Data-Solutions/kb-data-connector-for-woocommerce/compare/v0.14.0...v0.14.1) (2026-12-02)


### Bug Fixes

* find a new release right away when WordPress checks for updates again ([7277ff2](https://github.com/KB-Data-Solutions/kb-data-connector-for-woocommerce/commit/7277ff2daf472a40f524af2f28ce2d5824564702))
* find a new release right away when WordPress checks for updates again ([3786532](https://github.com/KB-Data-Solutions/kb-data-connector-for-woocommerce/commit/3786532517391f82c490be846c9fd6a413e370b9))
* leave automatic updates to the WordPress setting ([32370d0](https://github.com/KB-Data-Solutions/kb-data-connector-for-woocommerce/commit/32370d0eb926745c0be61bd3c47710faeb06ce19))
* leave automatic updates to the WordPress setting ([6d9b1e7](https://github.com/KB-Data-Solutions/kb-data-connector-for-woocommerce/commit/6d9b1e74eec660594d164605d32f0d3ba3f6071c))

## [0.14.0](https://github.com/KB-Data-Solutions/kb-data-connector-for-woocommerce/compare/v0.13.1...v0.14.0) (2026-12-02)


### Features

* leave orders with a total of 0 out of Minox when the settings say so ([bd00110](https://github.com/KB-Data-Solutions/kb-data-connector-for-woocommerce/commit/bd00110d500343589dbd4def2a9a8ca994fb9996))
* send a corrected order to Minox again and explain why an order was refused ([3f9081a](https://github.com/KB-Data-Solutions/kb-data-connector-for-woocommerce/commit/3f9081a874762a2af707716e78ace302bd74119c))
* send a corrected order to Minox again and explain why an order was refused ([bd00110](https://github.com/KB-Data-Solutions/kb-data-connector-for-woocommerce/commit/bd00110d500343589dbd4def2a9a8ca994fb9996))


### Bug Fixes

* use the full width of the screen for the settings page ([bd00110](https://github.com/KB-Data-Solutions/kb-data-connector-for-woocommerce/commit/bd00110d500343589dbd4def2a9a8ca994fb9996))

## [0.13.1](https://github.com/KB-Data-Solutions/kb-data-connector-for-woocommerce/compare/v0.13.0...v0.13.1) (2026-12-02)


### Bug Fixes

* book a refund without lines with the VAT of its order ([ebe730b](https://github.com/KB-Data-Solutions/kb-data-connector-for-woocommerce/commit/ebe730b3634ed9fcb1a0fc1bc5ffc6e2199062f4))
* book a refund without lines with the VAT of its order ([3d125c2](https://github.com/KB-Data-Solutions/kb-data-connector-for-woocommerce/commit/3d125c21c27bcab62347f99773c8a2aa945c81d3))

## [0.13.0](https://github.com/KB-Data-Solutions/kb-data-connector-for-woocommerce/compare/v0.12.1...v0.13.0) (2026-12-01)


### Features

* update the connector from its GitHub releases, automatically by default ([1186dc8](https://github.com/KB-Data-Solutions/kb-data-connector-for-woocommerce/commit/1186dc8704c70ff7b1d9b5fc4507388af2b82e0a))


### Bug Fixes

* keep scheduling import batches, orders and payments while another one is queued or running ([5d544be](https://github.com/KB-Data-Solutions/kb-data-connector-for-woocommerce/commit/5d544beddb7da8e8e554d511705fb0365b330118))
* recognise the vat_number order field automatically ([88f45bf](https://github.com/KB-Data-Solutions/kb-data-connector-for-woocommerce/commit/88f45bf20d3c97314576513a37fc61431a4d1eb9))
* use the VAT rate stored with the order instead of the current tax table ([7fdd7c6](https://github.com/KB-Data-Solutions/kb-data-connector-for-woocommerce/commit/7fdd7c63ca8e7f6864dac1d361d6641ebfca1b1b))

## [0.12.1](https://github.com/KB-Data-Solutions/kb-data-connector-for-woocommerce/compare/v0.12.0...v0.12.1) (2026-11-28)


### Bug Fixes

* never send stored credentials to the browser and log sync failures ([9f8d456](https://github.com/KB-Data-Solutions/kb-data-connector-for-woocommerce/commit/9f8d456662ed005f48dec84f298776f4ff0e3037))

## [0.12.0](https://github.com/KB-Data-Solutions/kb-data-connector-for-woocommerce/compare/v0.11.0...v0.12.0) (2026-11-28)


### Features

* warn in the wizard and settings when WooCommerce rounds VAT at subtotal level ([eca45b9](https://github.com/KB-Data-Solutions/kb-data-connector-for-woocommerce/commit/eca45b9cfb7288aab99d95f55f13fbc75772162a))

## [0.11.0](https://github.com/KB-Data-Solutions/kb-data-connector-for-woocommerce/compare/v0.10.0...v0.11.0) (2026-11-24)


### Features

* send the PDF invoice and credit note number with every invoice ([1ad0046](https://github.com/KB-Data-Solutions/kb-data-connector-for-woocommerce/commit/1ad0046de31aea1c12760ca1b08ce19651da69ea))

## [0.10.0](https://github.com/KB-Data-Solutions/kb-data-connector-for-woocommerce/compare/v0.9.0...v0.10.0) (2026-11-24)


### Features

* rename to Minox Connector for WooCommerce with English source strings and a Dutch translation ([fedcb0d](https://github.com/KB-Data-Solutions/kb-data-connector-for-woocommerce/commit/fedcb0d284b775e2cbf5cd3114e9c2585a47014e))


### Bug Fixes

* expose the test WordPress on localhost only ([8574d2e](https://github.com/KB-Data-Solutions/kb-data-connector-for-woocommerce/commit/8574d2e1b66cc9e9ddce7c1f9f174baa203da594))
* only send credentials to an https server URL ([56cd039](https://github.com/KB-Data-Solutions/kb-data-connector-for-woocommerce/commit/56cd039cdbade04cab68c423d1067aec72bfff24))
* send shipping and fee charges as invoice lines ([310e895](https://github.com/KB-Data-Solutions/kb-data-connector-for-woocommerce/commit/310e8956d887b6825622721ab13c9763fecc4e2a))

## [0.9.0](https://github.com/KB-Data-Solutions/kb-data-koppeling-voor-woocommerce/compare/v0.9.0...v0.9.0) (2026-11-24)


### Features

* KB Data koppeling voor WooCommerce ([9690118](https://github.com/KB-Data-Solutions/kb-data-koppeling-voor-woocommerce/commit/9690118f0c10bedb79d3f7d1165d37cb235d925d))


### Bug Fixes

* resolve dependencies for PHP 8.3, the minimum the plugin supports ([4df7b82](https://github.com/KB-Data-Solutions/kb-data-koppeling-voor-woocommerce/commit/4df7b82bd98db19b01634ec53717b529187b9084))
