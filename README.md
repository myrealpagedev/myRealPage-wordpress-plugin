<p align="center">
  <img src=".github/images/banner.png" alt="myRealPage IDX Listings for WordPress" width="100%">
</p>

<p align="center">
  <a href="https://github.com/myrealpagedev/myRealPage-wordpress-plugin/releases/latest"><img src="https://img.shields.io/github/v/release/myrealpagedev/myRealPage-wordpress-plugin?label=version&color=44aabb" alt="Latest version"></a>
  <img src="https://img.shields.io/badge/WordPress-4.5%20to%207.2-231f20" alt="WordPress 4.5 to 7.2">
  <img src="https://img.shields.io/badge/PHP-5.4%2B-231f20" alt="PHP 5.4 or later">
</p>

<p align="center">
  <a href="#install"><b>Install</b></a> ·
  <a href="#add-listings-to-a-page"><b>Add listings</b></a> ·
  <a href="#questions-and-answers"><b>Questions</b></a> ·
  <a href="#development"><b>Development</b></a> ·
  <a href="https://myrealpage.com/products/idx-plugin-for-wordpress/"><b>Product page</b></a>
</p>

---

This plugin puts myRealPage's IDX search and listings on a WordPress site. You choose what to show in the myRealPage wizard, and it gives you a shortcode for your page. Your listings appear inside your own theme, on your own domain.

- **Search forms** with price, property type, bedrooms, bathrooms, size and map search
- **Listings** of your own, of your office, from a saved search, or picked by MLS® number
- **Block editor and classic editor** both have a button that opens the wizard
- **Automatic updates** from your WordPress dashboard

> [!NOTE]
> The plugin is free, and needs a paid [myRealPage subscription](https://myrealpage.com/real-estate-website-pricing/). To sign up, you must hold a valid real estate license.

<table>
  <tr>
    <td width="50%"><img src=".github/images/block.png" alt="The myRealPage block in the WordPress editor"></td>
    <td width="50%"><img src=".github/images/search.png" alt="A listing search form on a website"></td>
  </tr>
  <tr>
    <td align="center"><b>Add the block in the editor</b></td>
    <td align="center"><b>Visitors search listings on your site</b></td>
  </tr>
</table>

## Before you start

| You need | Details |
| --- | --- |
| WordPress | 4.5 or later, installed at the root of your domain. It does not work from a subfolder. |
| PHP | 5.4 or later |
| Permalinks | Any setting except **Plain**, under **Settings > Permalinks**. |
| Plugin uploads | On WordPress.com, check that your plan allows custom plugins. |
| myRealPage account | A Listings subscription, which every myRealPage website includes. |
| WordPress access | Ask [support@myrealpage.com](mailto:support@myrealpage.com) to turn on WordPress for your account. |

Listings come from the [real estate boards myRealPage supports](https://myrealpage.com/real-estate-boards/).

## Install

1. [Download the plugin](https://github.com/myrealpagedev/myRealPage-wordpress-plugin/archive/master.zip) as a ZIP file.
2. In WordPress, go to **Plugins > Add New > Upload Plugin** and choose the file.
3. Press **Install Now**, then **Activate**.

New versions then show up on your **Plugins** page like any other update.

## Add listings to a page

1. Edit a page or post and add the **myRealPage - Shortcode** block.
2. Press **Retrieve Shortcode** and sign in to myRealPage.
3. Choose your listings or a search form, and generate the shortcode.
4. Press **Send to WordPress**, then publish the page.

In the classic editor, press the myRealPage button in the toolbar and follow the same steps from there.

A shortcode looks like this:

```
[mrp account_id=12345 searchform_def=idx.browse embed=true context=recip]
```

## Settings

**Settings > myRealPage Plugin** is where you add a Google Maps API key, refresh the listings configuration, clear the cache, and download logs for support.

<img src=".github/images/settings.png" alt="The plugin's settings page">

## Questions and answers

<details>
<summary><b>Why are my listings not showing up?</b></summary>
<br>

Open the page while you are logged in to WordPress as an administrator. If myRealPage refused the request, the page tells you why.

If the page is blank, go to **Settings > Permalinks** and choose any setting except **Plain**.

Still nothing? [Contact myRealPage](#help) and we will check it.
</details>

<details>
<summary><b>Why do I see the shortcode instead of listings?</b></summary>
<br>

The plugin is probably not active. Check on the **Plugins** page that myRealPage IDX Listings is active and up to date.
</details>

<details>
<summary><b>Which plugins cause conflicts?</b></summary>
<br>

- SEO Friendly Images
- Redirection, and possibly other redirect plugins
- WordPress Social Stream
- WP Maintenance Mode
</details>

## Help

Support is for myRealPage clients with a WordPress plugin subscription.

- Email [support@myrealpage.com](mailto:support@myrealpage.com) or call 1-888-478-8797
- Learn more at the [myRealPage Academy](https://myrealpage.com/myrealpage-academy-learn-online-marketing-realtors/)
- Not a client yet? Write to [sales@myrealpage.com](mailto:sales@myrealpage.com)

## Development

You need PHP, and Node.js with npm to build the block.

| Command | What it does |
| --- | --- |
| `make setup` | Installs the block's build tool |
| `make development` | Rebuilds the block whenever its source changes |
| `make build` | Builds the block into `mrp-blocks/dist` |
| `make test` | Runs all tests |
| `make package` | Makes a ZIP of the last commit |

The built block is part of the repository, so commit it together with its source. The tests fail if the two do not match.

> [!IMPORTANT]
> Sites update from `master`. Pushing a higher version in `details.json` offers that code to every site, so change it, and the version in `mrpWPIdx.php`, only for a release.

See the [releases](https://github.com/myrealpagedev/myRealPage-wordpress-plugin/releases) for what changed in each version.
