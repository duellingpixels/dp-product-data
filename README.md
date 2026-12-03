# DP Product Data

A WooCommerce plugin that adds product fields for clothing and shoes, such as age group, gender, colour and size, then builds product feeds for Google, Bing and spreadsheets.

Made by [Duelling Pixels](https://duellingpixels.com/). Free to use under the GPL, version 2 or later.

## What it does

- **Extra product fields.** Age group, gender, colour, material, neckline, sleeve style and features for clothing. Shoe sizes in UK, US men's, US women's and EUR.
- **Works with variations.** Set defaults on the parent product and override them on each variation. Shoe sizes are set on each variation only.
- **Product feeds in four formats.** Google XML, Bing XML, CSV and TSV.
- **More than one feed.** Each feed has its own name and format, and can be limited by category, by tag and to in-stock products only. For the Google and Bing XML feeds you also choose which fields to include. CSV and TSV feeds always have the same columns.
- **What the feeds carry.** Colour, material, gender, age group, size and size system from this plugin, plus brand, GTIN, MPN, Google product category and extra images where the store already holds them. Neckline, sleeve style and features are saved, exported and shown on the product page, but are not written to a feed.
- **Preview and debug.** On a Google or Bing XML feed, add `preview=1` to the address to skip the cache, or `debug=1` to see validation notes.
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
5. Go to Products > Data Feeds to create a feed, then copy its address into Google Merchant Center or Bing.

## Feed addresses

```
/wp-json/dp-product-data/v1/feed/google?feed_id=YOUR_FEED_ID
/wp-json/dp-product-data/v1/feed/bing?feed_id=YOUR_FEED_ID
/wp-json/dp-product-data/v1/feed/csv?feed_id=YOUR_FEED_ID
/wp-json/dp-product-data/v1/feed/tsv?feed_id=YOUR_FEED_ID
```

Feed addresses need no login, so anyone who has an address can read that feed. A feed lists published products only.

More detail on each field and setting is in [readme.txt](readme.txt).

Tested up to WordPress 6.4 and WooCommerce 8.0.

## Privacy

The plugin does not collect personal data and makes no requests to outside servers. Product data leaves your site only through the feeds you create.

## Licence

GPL-2.0-or-later. See [LICENSE](LICENSE).

## Support

This plugin is provided as is. Report a bug by opening an issue on this repository.
