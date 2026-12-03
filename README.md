# DP Product Data

A WooCommerce plugin that adds the product fields Google Merchant Center asks for, then builds product feeds from them for Google, Bing and spreadsheets.

Made by [Duelling Pixels](https://duellingpixels.com/). Free to use under the GPL, version 2 or later.

## What it does

- **Extra product fields.** Age group, gender, colour, material, neckline, sleeve style and features for clothing. Size systems and sizes in UK, US and EUR for shoes.
- **Works with variations.** Set defaults on the parent product and override them on each variation. Shoe sizes are set on variations.
- **Product feeds in four formats.** Google XML, Bing XML, CSV and TSV.
- **More than one feed.** Each feed has its own name, format, filters by category, tag and stock status, and its own choice of fields.
- **Preview and debug.** Add `preview=1` to a feed address to skip the cache, or `debug=1` to see validation notes.
- **Import and export** of the field values.
- **Shows on the product page.** The values appear in the Additional Information tab.

## Requirements

- WordPress 5.0 or later
- WooCommerce 5.0 or later
- PHP 7.4 or later

## Install

1. Download the repository as a zip.
2. In the WordPress admin, go to Plugins > Add New > Upload Plugin and choose the zip.
3. Activate it. WooCommerce must be active.
4. Edit a product to fill in the new fields.
5. Go to Products > Feeds to create a feed, then copy its address into Google Merchant Center or Bing.

## Feed addresses

```
/wp-json/dp-product-data/v1/feed/google?feed_id=YOUR_FEED_ID
/wp-json/dp-product-data/v1/feed/bing?feed_id=YOUR_FEED_ID
/wp-json/dp-product-data/v1/feed/csv?feed_id=YOUR_FEED_ID
/wp-json/dp-product-data/v1/feed/tsv?feed_id=YOUR_FEED_ID
```

The full guide, with every field and setting, is in [readme.txt](readme.txt).

## Privacy

The plugin does not collect or send any personal data. All product data stays in your WordPress site.

## Licence

GPL-2.0-or-later. See [LICENSE](LICENSE).

## Support

This plugin is provided as is. Report a bug by opening an issue on this repository.
