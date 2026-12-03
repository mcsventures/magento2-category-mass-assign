# Changelog

## 1.0.0 - 2026-12-23
- First release.
- Category filter in Catalog > Products > Filters: products assigned directly to a chosen category, or products in no category. On by default (read only).
- Product grid mass action Actions > Categories with Assign to categories, Remove from categories and Move to categories. Each opens a form with a searchable category picker and a confirmation step. Off by default.
- Move removes the products from their other categories under the same root category by default, or from every other category if you choose so.
- Writes go through the same category save as core `CategoryLinkRepository`, so `catalog_category_product`, indexers (Update on Save or Update by Schedule), product URL rewrites and caches are handled by Magento. 500 products per category save by default.
- Limit of 5,000 products per grid action (configurable) with a clear message above it.
- `bin/magento mconnect:category:assign` with `--mode`, `--category`, `--skus`, `--skus-file`, `--all-roots` and `--dry-run`. Off by default except for dry runs.
- Every run is written to `var/log/category_mass_assign.log`.
- Own role resource Catalog > Inventory > Products > Category Mass Assign.
