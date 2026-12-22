# Plandalf for Moodle

Use Moodle’s text editor to put a Buy button, inline Checkout or Deadline timer in a course summary, section summary, Page or Text and media area. **Buying does not enrol the buyer in Moodle.** Arrange course access separately.

Sellers need a [Plandalf account](https://admin.plandalf.dev/register). Checkouts are **Free for your first $2k in sales**. Charges can apply after that. See [pricing](https://plandalf.com/pricing) for details and Deadline timer limits.

## Install

Target versions are Moodle 4.5 through 5.3. Tested on Moodle 5.2.6+.

1. Download [filter_plandalf-1.0.0.zip](https://github.com/plandalf/moodle-filter_plandalf/releases/latest/download/filter_plandalf-1.0.0.zip) from the latest release.
2. As a site administrator, go to **Site administration > Plugins > Install plugins**. Upload the ZIP, check the validation results and complete the [Moodle installation](https://docs.moodle.org/502/en/Installing_plugins).
3. Installation switches on the filter. Search site administration for **Plandalf**. The default host is `admin.plandalf.dev`. For Deadline timers, enter your shop’s own lowercase Plandalf host without a protocol or path. Choose Live or Test as the default Checkout mode. Leave **Load on every page** off unless you want the script on other pages too.

## Add an element

Paste one tag per paragraph in ordinary formatted text. Replace the example slugs with your own. Use the course summary for the enrolment page and the first section summary for the course page. Save and check each page as a guest. Moodle may require login before showing enrolment options.

**Buy button** opens a Checkout when the visitor clicks.

```text
{plandalf-checkout slug="course" label="Join the course" frame="modal" mode="test" size="" timer="launch"}
```

The label defaults to Buy now. Choose `modal`, `slideout`, `bottom` or `fullscreen`. Omit `size` to use the Checkout default. Omit `timer` unless you want to apply a Deadline timer by slug.

**Inline Checkout** displays the Checkout in the page.

```text
{plandalf-embed slug="course" mode="test"}
```

Both Checkout tags accept `mode="test"` or `mode="live"`. Omit mode to use the site default.

**Deadline timer** displays a countdown. Choose `inline`, `bar` or `banner`.

```text
{plandalf-timer slug="launch" frame="inline"}
```

Unknown or malformed tags remain visible. Remove tags from your content before uninstalling if you do not want visitors to see the original text. See the [setup guide](https://plandalf.com/docs/websites/moodle).

## External service and privacy

The visitor’s browser loads `https://<host>/js/plandalf-sdk.js` asynchronously once on pages with an element, or on every page if you select that option. On other pages a small local script watches for cached or dynamically inserted elements. Plandalf receives the visitor’s IP address and request headers when the browser connects. The script runs in the page and may contact payment providers. Review your privacy notice and [content security policy](https://plandalf.com/docs/help/troubleshooting#csp). This filter stores site settings only, needs no API key and makes no server requests to Plandalf.

## Test before you sell

Test needs your site's address in Plandalf under **Settings → Advanced → Test domains**, and a Stripe test account. Without both, buyers get a live checkout even when the mode is Test. Look for the yellow **Test mode** strip before you pay with a test card. See [Test mode](https://plandalf.com/docs/get-started/test-mode).

## Development

Install the plugin in a disposable Moodle instance, then run `MOODLE_ROOT=/path/to/moodle ./test.sh` in the source repository with PHP and Node.js. Use the directory containing config.php. The script uses Moodle CodeSniffer when installed under .sandbox/tools. The prepared local sandbox uses `./sandbox.sh` on port 18762.

## Licence

GNU GPL version 3 or later. See [LICENSE](LICENSE).
