# Changelog

## 1.9.11

### Fixed
- Admin shipping-address edits refresh the home-delivery address archive; HD AWB generate uses that archive (aligned with WordPress)

## 1.9.10

### Fixed
- Admin templates escape output via `$escaper` for Marketplace XSS checks, with a Magento 2.3-compatible fallback when `$escaper` is not injected

## 1.9.9

### Fixed
- AWB generation remaps Easybox/PUDO service codes from the selected locker (`oohType`): LN/XL → PP/XP, and uses `oohLastMile` for PUDO

## 1.9.8

### Added
- Configurable order status after AWB generation (Stores → Configuration → Sameday); previous status stored on AWB and restored on remove
- Live order status update on the order view and orders grid after AWB generate/remove

### Fixed
- Removing an AWB also deletes the related `samedaycourier_shipping_order_bulk_awb` row and clears the Feedback column (errors still shown when reported)

## 1.9.7

### Added
- Bulk AWB generate modal shows cross-border currency warnings and requires conversion disclaimer confirmation

### Fixed
- Bulk/estimate AWB now use the default pickup point for the active testing/production environment
- Cross-border locker (XL) AWB requests now send `lockerLastMile`

## 1.9.6

### Fixed
- PHP 8.4 compatibility: explicit nullable parameter types across the Magento module
- Authentication failures now log endpoint details and surface the last error in admin instead of failing silently
- Requires `sameday-courier/php-sdk` ^2.4.2 (PHP 8.4 nullable fixes and auth header alignment)

## 1.9.5

### Changed
- Bulgaria destinations now send EUR (not BGN) on all Sameday API requests (AWB create and cost estimation)

### Removed
- Checkout dual BGN/EUR conversion display for Bulgarian shipping rates

## 1.9.4

### Added
- Bulk AWB actions on Sales → Orders: Generate AWB, Remove AWB, and Clear Errors
- Sameday Feedback and Sameday Actions columns on the orders grid
- Sequential per-order processing with progress, results summary, and CSV export for bulk generate
- AWB number shown as a badge in the Feedback column; per-order action buttons in the Actions column
