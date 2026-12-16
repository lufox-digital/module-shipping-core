# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](http://keepachangelog.com/en/1.0.0/)
and this project adheres to [Semantic Versioning](http://semver.org/spec/v2.0.0.html).

## 5.2.0

### Added

- Item combination rules accept a precision for summed values, e.g. two decimals for amounts.
- Carriers can compute package values for the packaging popup on the server (`PackagePreviewProcessorInterface`), with the same code that builds the label request.

### Changed

- Numbers entered in the packaging popup are read with dot or comma as decimal separator. Values that cannot be read are rejected with a message instead of being read as a different number.

### Fixed

- The customs value per item in the packaging popup is preset in cents.
- The guest return pages answered with HTTP 500 without guest cookie or for a logged-in customer. They now redirect to the guest form or the order history.
- The packaging popup and the batch processing form showed labels in the language of the admin user who opened them first after a cache flush.
- German batch processing error messages ended with a stray quotation mark.
- The tare weight in the packaging popup was not validated.

## 5.1.0

### Changed

- `OrderDataProviderInterface` builds the packaging data from the order's items still to ship. Consumers such as the REST order export now also receive the package weight, customs value and electronic export notification.

### Fixed

- Bulk shipment creation aborted the whole batch with HTTP 500 when creating one order's shipment threw a PHP `Error` such as a `TypeError`. The error is now logged, the order is reported as failed and the remaining orders are processed; a database save the error interrupted is rolled back first. Reported via [#17](https://github.com/lufox-digital/module-shipping-core/issues/17), fix contributed by [@nige-one](https://github.com/nige-one) in [#18](https://github.com/lufox-digital/module-shipping-core/pull/18).
- Interactive bulk shipping evaluated orders without their items, so value-dependent shipping rules saw an order value of 0. The temporary shipment now holds the order's items still to ship; partially shipped orders count only their remaining quantities.

## 5.0.1

### Fixed

- Label creation failing for PDF 2.0 documents returned by the Parcel DE Shipping API, reported via [#85](https://github.com/lufox-digital/dhl-shipping-m2/issues/85).

## 5.0.0

### Added

- `locked` flag on shipping option inputs, marking a disabled state as fixed server-side so client-side logic must not re-enable the input.

### Breaking Changes

- **InputInterface**: Added `isLocked()`/`setLocked()`; custom implementations of the `@api` interface must implement both.

## 4.1.1

### Changed

- Use tilde version range for PHP requirement to match Magento framework convention.

## 4.1.0

Magento 2.4.9 compatibility release

### Added

- Support for Magento 2.4.9
- Support for PHP 8.5

## 4.0.3

### Changed

- Removed redundant `php-http/curl-client` and `nyholm/psr7` dependencies, HTTP client is provided by Magento's Guzzle integration.

## 4.0.2

### Fixed

- Added workaround for broken Magento Email Attachment handling - [#39869](https://github.com/magento/magento2/issues/39869).  


## 4.0.1

### Fixed

- StreetSplitter removing parts of the address during parsing, reported via [#77](https://github.com/lufox-digital/dhl-shipping-m2/issues/77).

## 4.0.0

Magento 2.4.8 compatibility release with breaking changes

### Breaking Changes

- **Error Response Interface**: Changed `getErrors()` return type from `Phrase` to `string[]` for Magento 2.4.8 compatibility

### Added

- Support for PHP 8.3 and 8.4 features
- PHPUnit 10.x compatibility and modern test patterns
- Rector and PHPStan configuration for code quality

### Changed

- Error response interfaces now return arrays of strings instead of single Phrase objects
- Updated all Magento dependencies to 2.4.8 compatible versions
- Modernized codebase with PHP 8.3+ features and type declarations
- Migrated development toolchain to modern standards

### Removed

- Support for PHP 8.2
- Support for Magento versions prior to 2.4.8

## 3.1.0

### Added

- Add Validator and translated error messages for HSCode Input.

## 3.0.0 

Magento 2.4.7 compatibility release

### Added

- Support for Magento 2.4.7

### Changed 

- Replace Zend_Measurement with Magento Framework Measurement
- Use escaper instead of block for escaping in templates

### Removed

- Support for PHP 7.x
- Support for PHP 8.1

## 2.9.0

### Added

- Add composite rule for processing multiple street splitting rules per region/country.
- Provide utilities for converting ISO-3166-1 country codes from Alpha2 to Alpha3 and vice versa.
- Validate shipping option compatibility using regular expressions.

### Fixed

- Prevent broken styling in module configuration, reported via [#50](https://github.com/lufox-digital/dhl-shipping-m2/issues/50).

## 2.8.2

### Fixed

- Display tracking number in shipment confirmation emails during mass action, reported via issue [#6](https://github.com/lufox-digital/module-shipping-core/issues/6).

## 2.8.1

### Fixed

- Add table alias to `item_id` column for GraphQL support, reported via issue [#49](https://github.com/lufox-digital/dhl-shipping-m2/issues/49).

## 2.8.0

Magento 2.4.4 compatibility release

### Added

- Support for Magento 2.4.4
- Send shipping label to configured email address, suggested via issue [#45](https://github.com/lufox-digital/dhl-shipping-m2/issues/45).

### Removed

- Support for PHP 7.1

## 2.7.1

### Fixed

- Return documents download in customer account.

## 2.7.0

### Added

- Carrier-agnostic framework for module configuration validation.
- Persist return shipment labels retrieved from label APIs.
- Display return shipment labels in customer account.
- Send return shipment labels to customer email address.
- Display carrier icons in _Shipping Settings_ configuration groups.

### Changed

- Set selected delivery location as order shipping address.

### Fixed

- Prevent comma as decimal separator in _Packages_ configuration.
- Accept full hours as cut-off time calculation input.

## 2.6.0

### Added

- Add content type option "Commercial Goods" for dutiable shipments.

## 2.5.0

### Added

- Expose services for interactive mass action.

## 2.4.0

### Added

- Carrier-agnostic return shipments framework.

## 2.3.1

### Fixed

- Save gift card product in catalog (work around core bug).

## 2.3.0

### Added

- Add ability to apply customs regulations based on postal codes.

## 2.2.1

### Fixed

- Use prefixed table names if necessary.

## 2.2.0

### Added

- Obtain three-letter country code via dedicated utility.

## 2.1.0

### Added

- Allow registering post-processing rules for the street splitting algorithm.

### Fixed

- Unset additional charges when services get deselected indirectly by an address change or cart item update.

## 2.0.0

### Changed

- Package does now contain all features from `dhl/module-shipping-core`.
- Allow carrier modules to apply custom logic on the street splitting algorithm.

### Fixed

- Prevent broken order detail page for countries with optional postal code, reported by
  [HenKun](https://github.com/HenKun) via issue [#8](https://github.com/lufox-digital/dhl-module-shipping-core/issues/8).
- Prevent database error when adding an item to cart via the _Recently Ordered_ widget.
- Consider label status when collecting orders for auto-processing.

## 1.0.0

Initial release 
