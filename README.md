# Magento 2 Category Mass Assign

Free Magento 2 module from M-Connect Media. It adds a Category filter to the admin product grid and three mass actions to assign, remove or move many products between categories at once. A `bin/magento` command does the same by SKU.

- Product page: [mconnectmedia.com/magento-2-category-mass-assign.html](https://www.mconnectmedia.com/magento-2-category-mass-assign.html)
- Background and manual methods: [How to assign products to a category in bulk in Magento](https://www.mconnectmedia.com/blog/magento-assign-products-to-category-bulk/)

## The problem

The Magento admin product grid (Catalog > Products) cannot filter by category, and its mass actions are Delete, Change status and Update attributes. Update attributes has no category field. To put 300 products into a sale category you open each product, tick the category and save, 300 times. Taking them out again after the sale is the same work.

Magento does have a "Products in Category" grid on each category page, and CSV import can add category links. The category page works for one category at a time and one grid page at a time. Import needs a file round trip and does not remove links. Neither can move products from where they are now to somewhere new.

## What this module does

- **Category filter.** Catalog > Products > Filters gets a "Category" select. Pick a category to see the products assigned directly to it, or pick "Not in any category" to find products that were never categorised. Every category is listed with its full path and ID, for example `Default Category / Men / Tops (ID 13)`.
- **Mass actions.** Select products in the grid (filters and "Select All" work as usual), then Actions > Categories:
  - **Assign to categories** adds the products to one or more categories. Existing links and their positions stay as they are.
  - **Remove from categories** removes the products from the chosen categories.
  - **Move to categories** adds the products to the chosen categories and removes them from their other categories under the same root category. You can choose to remove them from other root categories as well.
- Each action opens a form that shows how many products you selected and the first 10 SKUs, a category list you can search by name or ID, and a confirmation step before anything is saved.
- **Same save path as core.** For each category the module loads the category at the default scope, changes its product list and saves it, which is what Magento's own `CategoryLinkRepository` does for the REST API. Magento then updates `catalog_category_product`, the Category Products and Catalog Search indexers (or leaves them to cron when they are set to Update by Schedule), product URL rewrites and the cache. Work is done in batches of 500 products per category save.
- **Limit per action.** One grid action changes at most 5,000 products (configurable). Above that you get a message with the count and the limit, and a pointer to the command.
- **Command.** `bin/magento mconnect:category:assign` does the same by SKU, with a dry run.
- Every run is written to `var/log/category_mass_assign.log`: who ran it, mode, categories, product count and how many links were added or removed.

<!-- mcm-screenshots:start -->
## Video guide

[![Category Mass Assign for Magento 2 video guide](docs/guide-poster.jpg)](docs/guide.mp4)

Click the image to watch the video guide (MP4).

## Screenshots

![Category Mass Assign for Magento 2: Find products that are in no category](docs/category-filter.png)
*Find products that are in no category* The module adds a Category filter to the product grid. Not in any category lists products shoppers cannot reach through your menus, so you can fix them in one go.

![Category Mass Assign for Magento 2: Assign, remove or move from the Actions menu](docs/categories-action.png)
*Assign, remove or move from the Actions menu* Tick products in the grid and open Actions, Categories. Assign adds a category, Remove takes one away, and Move replaces the old categories with the new ones.

![Category Mass Assign for Magento 2: Pick the categories by name](docs/move-form.png)
*Pick the categories by name* Type part of a name to find categories by their full path, then choose one or more. The form lists the selected SKUs and warns that removed links cannot be undone here.

![Category Mass Assign for Magento 2: A confirm step before any change](docs/confirm-modal.png)
*A confirm step before any change* Before anything is saved, a dialog tells you how many products will change and what happens to their current categories.

![Category Mass Assign for Magento 2: Settings for the filter, mass actions and CLI](docs/settings.png)
*Settings for the filter, mass actions and CLI* Each part has its own switch. You can also cap how many products one grid action may change; bigger jobs go through the bin/magento command.

![Category Mass Assign for Magento 2, step by step](docs/flow.gif)

<!-- mcm-screenshots:end -->

## What it does not do

- It adds a filter, not a category column. The filter matches direct assignments only. A product that shows in an anchor parent category only because it sits in a child category is not matched by the parent.
- It does not change the position of products that are already in a category. New links get position 0, as in core.
- It does not create categories and it does not touch the hidden tree root (ID 1).
- Move is two steps: add to the new categories, then remove from the old ones. If saving a new category fails, the products that could not be added stay in their old categories, and the error is shown and logged.
- There is no undo. The log file lists every run, and Remove and Move show a warning before you confirm.
- A grid action runs inside the admin request. With very large categories and URL rewrites for categories switched on, a 5,000 product action can take a while. Use the command for bigger jobs.
- Category links in Magento are global, so there is no store view choice.
- Nothing runs on the storefront, in GraphQL or in REST. It sends nothing to any outside server.

## Settings

Stores > Configuration > M-Connect Media > Category Mass Assign. All settings are global (default scope).

| Setting | Config path | Default |
|---|---|---|
| Product Grid Category Filter: Enabled | `mconnect_category_mass_assign/filter/enabled` | `1` |
| Product Grid Mass Actions: Enabled | `mconnect_category_mass_assign/mass_action/enabled` | `0` |
| Maximum Products per Action | `mconnect_category_mass_assign/mass_action/max_products` | `5000` |
| Command Line: Enabled | `mconnect_category_mass_assign/cli/enabled` | `0` |
| Products per Category Save | `mconnect_category_mass_assign/general/batch_size` | `500` (50 to 5000) |

The mass actions and the command change catalog data, so they are off after install. Switch them on when you want to use them:

```bash
bin/magento config:set mconnect_category_mass_assign/mass_action/enabled 1
bin/magento config:set mconnect_category_mass_assign/cli/enabled 1
bin/magento cache:clean config
```

Admin users also need the role resource **Catalog > Inventory > Products > Category Mass Assign** (System > Permissions > User Roles) to see the Categories action. The settings page has its own resource under Stores > Settings > Configuration.

## Requirements

| | |
|---|---|
| Magento | Open Source or Adobe Commerce 2.4.4 or later |
| Tested on | 2.4.8 and 2.4.9. The changes in 1.0.1: 2.4.8 only |
| PHP | 7.4 or later (any version your Magento release supports) |
| Modules | `Magento_Catalog`, `Magento_Ui`, `Magento_Backend`, `Magento_Config`, `Magento_Store` |

## Install with Composer

```bash
composer config repositories.magento2-category-mass-assign vcs https://github.com/mcsventures/magento2-category-mass-assign
composer require mconnect/module-category-mass-assign:^1.0
bin/magento module:enable Mconnect_CategoryMassAssign
bin/magento setup:upgrade
bin/magento setup:di:compile        # production mode only
bin/magento cache:flush
```

## Install manually

Copy the repository contents to `app/code/Mconnect/CategoryMassAssign`, then run the same `bin/magento` commands as above.

## Check that it works

1. Confirm the module is on:

```bash
bin/magento module:status Mconnect_CategoryMassAssign
```

2. Open Catalog > Products > Filters, choose a category in the new Category select and apply. The grid shows the products in that category. Compare the count with SQL (replace 13 with your category ID):

```sql
SELECT COUNT(*) FROM catalog_category_product WHERE category_id = 13;
```

3. Switch the mass actions on (see Settings), select a few products, choose Actions > Categories > Assign to categories, pick a category and confirm. The success message gives the number of links added. Run the SQL again.

4. Try the command with a dry run first:

```bash
bin/magento mconnect:category:assign --mode=add --category=13 --skus=24-MB01,24-MB04 --dry-run
bin/magento mconnect:category:assign --mode=move --category=13 --skus-file=var/import/sale-skus.txt
bin/magento mconnect:category:assign --mode=remove --category=13 --skus=24-MB01
```

`--category` takes one ID or several separated by commas. `--all-roots` makes `move` remove links under every root category. The command exits with code 1 if any category could not be saved.

5. Read the log:

```bash
tail -n 20 var/log/category_mass_assign.log
```

If your indexers run Update by Schedule, the storefront category pages change after the next `indexer_update_all_views` cron run.

## Uninstall

```bash
bin/magento module:disable Mconnect_CategoryMassAssign
composer remove mconnect/module-category-mass-assign
bin/magento setup:upgrade
bin/magento cache:flush
```

The module adds no database tables. Category links it created stay, because they are normal Magento category links.

## Need help with your store?

This module is free under the MIT license and comes without warranty. Report problems in [GitHub issues](https://github.com/mcsventures/magento2-category-mass-assign/issues).

M-Connect Media builds and maintains Magento 2 stores and extensions. If your catalog admin is slow or full of half-finished data, see our [Magento code audit](https://www.mconnectmedia.com/magento-code-audit) and [Magento support services](https://www.mconnectmedia.com/magento-support-services), or [contact us](https://www.mconnectmedia.com/contact).

Need a category rule we did not build, such as assigning products by attribute every night? Our [Magento module development](https://www.mconnectmedia.com/magento-module-development) team can write it.

## More free extensions from M-Connect Media

- Payflow Guard: [GitHub](https://github.com/mcsventures/magento2-payflow-guard), [product page](https://www.mconnectmedia.com/magento-2-payflow-guard.html)
- Admin Action Log: [GitHub](https://github.com/mcsventures/magento2-admin-action-log), [product page](https://www.mconnectmedia.com/magento-2-admin-action-log.html)
- Layered Nav NoIndex: [GitHub](https://github.com/mcsventures/magento2-layered-nav-noindex), [product page](https://www.mconnectmedia.com/magento-2-layered-nav-noindex.html)
- Low Stock Digest: [GitHub](https://github.com/mcsventures/magento2-low-stock-digest), [product page](https://www.mconnectmedia.com/magento-2-low-stock-digest.html)
- Store Health Check: [GitHub](https://github.com/mcsventures/magento2-store-health-check), [product page](https://www.mconnectmedia.com/magento-2-store-health-check.html)
- Log & DB Cleaner: [GitHub](https://github.com/mcsventures/magento2-log-db-cleaner), [product page](https://www.mconnectmedia.com/magento-2-log-db-cleaner.html)

- Order Fraud Hold: [GitHub](https://github.com/mcsventures/magento2-order-fraud-hold) | [Product page](https://www.mconnectmedia.com/magento-2-order-fraud-hold.html)

- Guest Coupon Limit: [GitHub](https://github.com/mcsventures/magento2-guest-coupon-limit) | [Product page](https://www.mconnectmedia.com/magento-2-guest-coupon-limit.html)

- Order Comment Author: [GitHub](https://github.com/mcsventures/magento2-order-comment-author) | [Product page](https://www.mconnectmedia.com/magento-2-order-comment-author.html)

- Group Minimum Order: [GitHub](https://github.com/mcsventures/magento2-group-minimum-order) | [Product page](https://www.mconnectmedia.com/magento-2-group-minimum-order.html)

- Salable Qty Fixer: [GitHub](https://github.com/mcsventures/magento2-salable-qty-fixer) | [Product page](https://www.mconnectmedia.com/magento-2-salable-qty-fixer.html)

- Promo Mass Actions: [GitHub](https://github.com/mcsventures/magento2-promo-mass-actions) | [Product page](https://www.mconnectmedia.com/magento-2-promo-mass-actions.html)

All our Magento 2 extensions: [https://www.mconnectmedia.com/magento-2-extensions.html](https://www.mconnectmedia.com/magento-2-extensions.html)

## License

MIT. See [LICENSE](LICENSE).
