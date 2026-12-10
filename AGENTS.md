# AGENTS.md — studioraz/magento2-price-rounding

Magento 2 / MageOS price-rounding module (`Faonni_Price`, namespace `Faonni\Price\`), forked and maintained by Studio Raz. OSL-3.0 license. The module root is the PSR-4 root (no `src/`).

## Layout

Installed via Composer inside a Magento project (`vendor/studioraz/magento2-price-rounding`). It has no standalone `vendor/`; tests and tooling run from the Magento project root.

| Path | Contents |
|---|---|
| `Helper/Data.php` | Store config readers under `currency/price/*` (`enabled`, `base_price`, `discount`, `type`, `precision`, `subtract`, `amount`, `show_decimal_zero`, `replace_zero_price`, `swedish_fraction`) |
| `Model/Calculator.php` | Applies configured round processor (`RoundProcessorPool`) + optional subtract (e.g. `.01` / `.99`) |
| `Model/Calculator/RoundProcessor/` | Processors: `Base/{Ceil,Floor,Round}`, `Excel/{Ceil,Floor,Round}`, `Swedish/{Ceil,Floor,Round}`, `Simple/{Ceil,Floor}` |
| `Model/Checkout/PriceRoundingConfigProvider.php` | Exposes rounding config to checkout JS |
| `Model/Locale/PriceFormatPlugin.php` | Frontend `Magento\Framework\Locale\Format` plugin ensuring currency symbol in price pattern |
| `Plugin/Directory/Model/Currency.php` | `aroundConvert()` (rounds converted prices; also rounds same-currency when `base_price = 1`) and `aroundFormatTxt()` |
| `Plugin/Catalog/Model/Product/Type/PricePlugin.php` | `afterGetBasePrice()` and `afterGetFinalPrice()` (`sortOrder="200"`) so catalog rules and custom/MageWorx options are rounded before quote total collection |
| `Plugin/Catalog/Pricing/Price/` | `FinalPricePlugin` and `RegularPricePlugin` for catalog pricing rendering on PDP/PLP |
| `Plugin/Quote/Address/Total/ShippingPlugin.php` | `afterCollect()` (`sortOrder="200"`) aligning `base_shipping_amount` with rounded `shipping_amount` on same-currency quotes |
| `Plugin/Checkout/CustomerData/ItemPlugin.php` | Frontend minicart item price rounding |
| `Observer/ValidatorObserver.php` | `salesrule_validator_process` observer rounding discount `amount` (and `base_amount` on same-currency quotes) when `discount = 1` |
| `etc/` | `di.xml`, `adminhtml/di.xml` (disables `Currency` plugin in adminhtml), `frontend/di.xml`, `events.xml`, `config.xml`, `adminhtml/system.xml` |
| `view/frontend/` | Hyvä (`hyva-format-price.phtml`, `hyva_default.xml`) and Luma (`requirejs-config.js`, `abstract-total-mixin.js`, `price-box-mixin.js`, `shipping-mixin.js`) |
| `Test/Unit/` | PHPUnit tests for `RoundProcessor/*`, `Plugin/*`, and `Observer/*` |

## Commands

Run from the Magento project root (not from this directory). Under DDEV prefix with `ddev exec` / `ddev n98`.

| Task | Command |
|---|---|
| Unit tests (new/changed) | `vendor/bin/phpunit -c dev/tests/unit/phpunit.xml.dist vendor/studioraz/magento2-price-rounding/Test/Unit/Plugin vendor/studioraz/magento2-price-rounding/Test/Unit/Observer` |
| PHPCS | `vendor/bin/phpcs --standard=Magento2 <paths>` |
| DI compile | `bin/magento setup:di:compile` (run after touching `di.xml`, constructors, plugins) |

## Responsibilities & Invariants

- **Base vs. display alignment (`grand_total === base_grand_total` on same-currency quotes):**
  When `currency/price/base_price = 1`, `Currency::aroundConvert()` rounds even same-currency conversions (`Quote\Item::getConvertedPrice()` → `row_total`, `Shipping::collect()` → `shipping_amount`), while Magento's `base_row_total` and `base_shipping_amount` bypass `Currency::convert()`. Any rounding applied to display/quote totals on a same-currency quote (`quote_currency_code === base_currency_code`) **must** also apply to the corresponding `base_*` amount so payment gateways (which charge `base_grand_total`), invoices, and credit memos stay balanced:
  1. Product prices must be rounded in `Type\Price::afterGetFinalPrice()` (`sortOrder="200"`, after catalog rules and third-party option plugins like MageWorx), not only in `afterGetBasePrice()`.
  2. `ShippingPlugin::afterCollect()` aligns `base_shipping_amount` only when `quote_currency_code === base_currency_code`.
  3. `ValidatorObserver` syncs `base_amount` only when `quote_currency_code === base_currency_code`.
- **Multi-currency safety (`quote_currency_code !== base_currency_code`):**
  Never copy quote-currency amounts onto `base_*` fields when currencies differ. `PricePlugin` rounds the base-currency product price (`isRoundingBasePrice()`), and `Currency::aroundConvert()` converts and rounds the display currency independently.
- **Adminhtml:** `etc/adminhtml/di.xml` intentionally disables `Plugin\Directory\Model\Currency` in admin.
- **Frontend parity:** Keep Luma JS mixins (`view/frontend/web/js/*.js`) and Hyvä (`view/frontend/templates/hyva/page/js/hyva-format-price.phtml`) consistent with `Calculator.php` when changing rounding modes.

## Do not touch

- `COPYING.txt`, `LICENSE.txt`; `composer.json` version/constraints unless the task is a dependency change.
