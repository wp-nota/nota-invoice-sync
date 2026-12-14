=== Nota Invoice Sync for Lexware Office ===
Contributors: wpnota
Tags: lexware, lexoffice, invoice, woocommerce, accounting
Requires at least: 6.0
Tested up to: 7.1
Requires PHP: 7.4
Requires Plugins: woocommerce
Stable tag: 0.1.25
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Creates invoices in Lexware Office directly from WooCommerce orders, with no third-party middleware in between.

== Description ==

Nota Invoice Sync for Lexware Office creates a real Lexware Office invoice directly from a
WooCommerce order — no ERP or middleware in between.

**Why not go through a sync tool?**

Most WooCommerce ↔ Lexware connectors work by re-calculating tax on their side and sending a
finished total to Lexware, which then re-validates that calculation. On low-value line items
(a sample product priced at a few cents, for example) that round-trip can produce a rate that
doesn't quite match after rounding, and the invoice is rejected.

This plugin sends only the net amount and tax rate for each line. Lexware Office itself
computes every tax amount and total — there is no second calculation to disagree with.

**What it does**

* Creates a Lexware Office invoice (draft or finalised) from the order screen, with one click.
* Finds or creates the matching Lexware contact by email, and keeps the contact's address in
  sync with the order if it changes on a later order.
* Works out the correct German/EU tax treatment for the order — domestic, intra-community
  reverse charge, EU distance sales (OSS), or export to a third country.
* Warns you on the settings page if your shop's tax setup conflicts with your Lexware Office
  account's own configuration, before it causes a rejected invoice.
* Shows the invoice number and status right on the order list and the order screen.
* Includes a test mode that builds the full invoice payload and writes it to the log without
  sending anything, so you can verify everything before the first real invoice.

**Requirements**

* WooCommerce, installed and active.
* A Lexware Office account on the **XL** plan or higher — the Public API (the personal API
  key this plugin uses) is not available on lower plans. Create the key in Lexware Office
  under the Public API settings.
* Shop currency EUR — Lexware Office invoicing supports only EUR, so orders in any other
  currency are skipped and the reason is logged.

= External services =

This plugin connects to the Lexware Office Public API at `https://api.lexware.io`, operated by
Haufe-Lexware GmbH & Co. KG (Germany), to create documents in your own Lexware Office account.
It is required for everything the plugin does — without an API key, the plugin does nothing.

What is sent, and when:

* When you create an invoice for an order: the customer's name, billing address, email
  address, the order's line items (product names, quantities, net prices, tax rates),
  shipping cost, order number and order/delivery dates.
* As part of creating an invoice, the plugin looks up the matching Lexware contact by the
  customer's email address, and creates or updates that contact with the customer's name,
  billing address and email address.
* Once a day, and when you click "Save and test connection": a connection check that requests
  your own organisation profile. No customer data is included in this check.

No data is sent to any other external service, and no customer data leaves your site until
you create an invoice yourself.

Lexware Office Public API terms: [Public API Lizenz- und Nutzungsbedingungen](https://agb.lexware.de/lexware-office/public-api-lizenz--und-nutzungsbedingungen)
Lexware privacy information: [Datenschutz & Datensicherheit](https://www.lexware.de/datenschutz-datensicherheit/)

= What this version does not do =

Invoices in this version are created by hand, from a button on the order screen. The following
are part of [Nota Invoice Sync Pro](https://www.wp-nota.com/lexware-invoice-sync), which can be
tried free for 14 days (no credit card required):

* Automatic invoicing on order status, bulk invoice creation and large-scale bulk import.
* Payment status sync, automatic PDF delivery, PDF download in My Account, and payment reminders
  emailed to the customer.
* Credit notes for refunds, and a corrected invoice after a finalised one has been fully
  credited, with the invoice history kept on the order.
* Delivery notes (Lieferschein) with bulk printing.
* Per-product line descriptions, units (kg, Liter, Stunde …) and delivery dates; services billed
  with a service period; customs data (HS code, country of origin, EAN/GTIN) for non-EU shipments.
* More placeholders in invoice texts, print layout selection and a GoBD compliance CSV export.

== Privacy ==

When you create an invoice, the customer's name, billing address, email address and the order's
line items are sent to Lexware Office (operated by Haufe-Lexware GmbH & Co. KG) over their public
API. That data is then stored and processed under Lexware's own privacy policy. Once an invoice
is finalised, German tax law requires it to be kept for eight years (§ 147 AO, § 14b UStG — ten
years until 2025) — this plugin does not delete or modify anything in Lexware Office, including
in response to a WordPress personal-data erasure request. The plugin integrates with Tools →
Export/Erase Personal Data and explains this retention conflict there, so shop owners never
wrongly assume the data was erased everywhere.

The plugin adds a suggested text for your privacy policy under Settings → Privacy → Policy
Guide.

The optional debug log level records customer names, addresses and invoice contents in plain
text in the WooCommerce log files on your own server. The settings page says so next to the
option; turn debug logging off once things are working.

No data is sent anywhere until you actually create an invoice for an order.

Lexware and Lexware Office are trademarks of Haufe-Lexware GmbH & Co. KG. This plugin is an
independent product and is not affiliated with or endorsed by Haufe-Lexware.

== Installation ==

1. Make sure WooCommerce is installed and active.
2. Upload and activate the plugin.
3. Go to WooCommerce → Lexware Invoices.
4. Create a personal API key in Lexware Office (Public API settings at app.lexware.de) and
   paste it in.
5. Click "Save and test connection". The plugin also checks your Lexware tax configuration
   against your shop's and warns you if the two disagree.
6. Open any order and use the "Create invoice now" button in the Lexware Office invoice panel.

== Frequently Asked Questions ==

= Is this an official Lexware plugin? =

No. This is an independent product, not affiliated with or endorsed by Haufe-Lexware GmbH &
Co. KG. It talks to your Lexware Office account through the official public API, with an API
key you create yourself.

= I know this service as "lexoffice" — is this the same thing? =

Yes. lexoffice is the former name of Lexware Office. This plugin uses the current
api.lexware.io gateway.

= Does this work with a free Lexware Office account? =

No. The Public API (the personal API key this plugin uses) is only available from the
**Lexware Office XL** plan — lower plans do not expose the Public API settings page at all.
Check under Settings → My Contract in Lexware Office to see your current plan.

= Which currencies are supported? =

Only EUR. Lexware Office's invoicing does not support other currencies at the time of writing,
so orders in another currency are not invoiced and the reason is logged.

= Does this plugin validate EU VAT numbers (VIES)? =

No. Nota Invoice Sync reads whatever VAT-ID a dedicated VAT compliance plugin (one that adds a
VAT number field at checkout, for example) has already saved on the order, and uses it to work
out reverse-charge treatment. It does not query the VIES database itself. If your shop needs
live VAT-ID validation or automatic tax exemption at checkout, use a plugin built specifically
for that.

= Does it support HPOS (High-Performance Order Storage)? =

Yes. The plugin declares HPOS compatibility and works with both classic and HPOS order
storage.

= Draft or finalised — which should I choose? =

Start with drafts. A draft ("Entwurf") can still be edited or deleted in Lexware Office and is
not booked. A finalised invoice is permanent, is recorded for GoBD and gets its e-invoice
document — it can only be reversed with a credit note, never deleted. Switch to finalising
once you have checked a few drafts.

= Can the plugin change or delete an invoice in Lexware Office? =

No. The plugin only ever creates documents. It never modifies or deletes anything in your
Lexware Office account — not even when the plugin itself is uninstalled.

= What happens to orders placed before I installed the plugin? =

Nothing automatically. Open the order and use the manual "Create invoice now" button.

= Something went wrong — where do I look? =

The order screen shows the last error for that order in the Lexware Office invoice panel.
Full logs are under WooCommerce → Status → Logs, source "nota-invoice-sync".

== Screenshots ==

1. The Lexware Office invoice panel on the order screen — status, actions and a credit note button.
2. Settings — Connection: add your Lexware Office API key.
3. Settings — When to create invoices: manual creation in this version, plus draft/finalise document mode.
4. Settings — Invoice content: language, payment terms, supply date and custom invoice text.
5. Settings — Automation: PDF delivery, payment reminders and payment status sync (available in Pro).
6. Settings — Diagnostics: order notes, test mode, logging and uninstall behaviour.
7. Settings — Compliance export: a GoBD-ready CSV of every finalised invoice (available in Pro).

== Changelog ==

= 0.1.25 =
* Changed: new look for the settings page — a header with the connection status and tabs (Connection, Invoicing, Content, Automation, Tools) instead of one long page. Notices from WordPress and other plugins now appear above the header instead of between the header and the settings. The settings themselves and how they are saved are unchanged.
* Changed: the product's Lexware tab and the variation settings are grouped into Documents, Delivery and Customs; the Pro options are shown there as locked previews.
* Changed: the Lexware box on the order screen shows the invoice number and status at the top with a larger "Open in Lexware Office" button. All buttons work as before.

= 0.1.24 =
* Fixed: on servers with a non-default PHP serialize_precision setting, prices went out with dozens of decimals (e.g. 10.7449999999999992…) although Lexware Office accepts at most 4. Request bodies are now always written with the shortest exact number (10.745).
* Fixed: discounts that other plugins add as a negative fee (e.g. B2BKing's "Discount") were sent as a line with a negative price. They now become the invoice's total discount (Gesamtrabatt), which is how WooCommerce itself treats them: a discount on the whole order. On an invoice with more than one tax rate the discount is instead taken off the lines of each rate, using WooCommerce's own tax split, so net and VAT per rate match the order. Each reduced line names the discount.
* Fixed: when Lexware Office rejects a document, the error now shows the field and reason Lexware gives (e.g. "lineItems[3].unitPrice.netAmount: …") instead of only "Validation failed for request".
* Fixed: when Lexware Office does not answer a create request in time (timeout or server error), the request is no longer sent again blindly — that could create the same invoice or contact twice, and a finalised invoice cannot be deleted. The plugin now waits a moment and checks in Lexware Office whether the invoice was created: if so, it is linked to the order; only if nothing is there is the request sent once more. If it cannot be told, nothing is sent and the order shows a message to check Lexware Office. Rate-limit answers (429) are still retried as before.
* Fixed: searching for an existing Lexware contact by email no longer treats "_" and "%" in the address as wildcards.
* Changed: the readme's description now lists all features of Nota Invoice Sync Pro and its 14-day free trial.

= 0.1.23 =
* Added: the product's Lexware tab and the settings page now show the new Pro options (customs data: HS code and country of origin; supply type: service or goods) as locked previews.
* Changed: a finalised invoice can no longer be created a second time from the order screen by mistake — that would have invoiced the order twice. To correct a finalised invoice, cancel it in Lexware Office; once "Refresh invoice status" shows it as voided, a corrected invoice can be created. The status is checked in Lexware Office before anything is created.
* Changed: "Create again" on a draft invoice now asks for confirmation and reminds you to delete the old draft in Lexware Office.
* Changed: the create button on the order screen now runs one at a time per order and ignores a second click or a stale browser tab, so a double click can no longer create two invoices.

= 0.1.22 =
* Fixed: invoice title, introduction and closing remark are now shortened to Lexware Office's limits (25 / 2000 / 2000 characters) after the placeholders are filled in, instead of the invoice being rejected.
* Added: a (locked) "Default unit" row in the settings showing that this version uses "Stück" on every line; a default unit for all products and a unit per product are Pro features.
* Changed: the hints about Pro features now mention the 14-day free trial of Pro (no credit card required). All of them link to the product page on wp-nota.com — the German page for German-language admins. They are plain links — no external request is made.

= 0.1.21 =
* Added: a dismissible notice about the Black Friday offer for Nota Invoice Sync Pro (24 November – 1 December 2026). Shown only to shop managers, only on the Dashboard, Plugins, WooCommerce screens and this plugin's settings page. Each of its two stages (announcement, offer) stays hidden for good once dismissed. The dates are part of the plugin — no external request is made. Developers can turn it off with the `nota_inv_show_promo_notice` filter.
* Fixed: the settings page could warn that several recent orders "failed to invoice" although no invoice error was recorded. The count now only includes orders that really have an error and no invoice (the warning refreshes with the next daily check).

= 0.1.20 =
* Fixed: a draft invoice deleted in Lexware Office left the order stuck — "Create invoice now" treated the order as already invoiced and "Refresh invoice status" only showed a generic error. The refresh now detects the deletion, removes the stale link, adds an order note and lets you create a new invoice. Finalised invoices (which Lexware Office does not allow to delete) are never unlinked this way.

= 0.1.19 =
* Added: a suggested text for your privacy policy under Settings → Privacy → Policy Guide, describing what is sent to Lexware Office, the legal basis and the retention period.
* Changed: retention period texts updated to eight years — German law shortened the retention period for invoices and other accounting records from ten to eight years on 1 January 2025 (§ 147 AO, § 14b UStG).

= 0.1.18 =
* Changed: the order screen, order list and settings page now also show which document features are part of Nota Invoice Sync Pro — delivery notes (Lieferschein) with bulk printing, credit notes for refunds, and payment reminders emailed to the customer. Nothing changes in how this version creates invoices.

= 0.1.17 =
* Fixed: orders with WooCommerce coupons were discounted twice on the Lexware Office invoice — the line prices already contained the coupon discount, and the same discount was deducted again as an invoice-wide discount, so the invoice total came out too low. Line prices still carry the discount (exactly as WooCommerce distributed it, so product-specific coupons, multiple coupons and mixed tax rates stay correct), the extra invoice-wide discount is gone, and each discounted line now names its discount and coupon code in its description.

= 0.1.16 =
* Fixed: an order whose VAT-ID field actually contained unrelated data (e.g. a phone number typed into the wrong checkout field) could fail invoicing entirely with a confusing "country code must be uppercase" error from Lexware Office. A value that doesn't start with a two-letter country code is no longer sent as a VAT-ID — the order is now invoiced normally, as if the field had been empty.

= 0.1.15 =
* Changed: clarified that the Public API requires a Lexware Office XL plan or higher, in the readme and Requirements section.
* Added: a note by the API key field that Lexware Office API keys are valid for up to 24 months and need to be renewed under Lexware Office → Public API settings.

= 0.1.14 =
* Added: an occasional, dismissible reminder on the order screen if you've created 10+ invoices by hand in the last 7 days, pointing to Pro's automatic invoicing. Shown at most once a week even if you keep hitting that mark, and stays quiet for 30 days once dismissed.
* Added: a one-time, dismissible note on the WooCommerce → Orders screen once you've created 20 invoices with this plugin, inviting a WordPress.org review. Shown only once, ever — never repeats after being dismissed or clicked.
* Neither of these limits or changes what the plugin does — manual invoice creation remains completely unlimited, as always.
* Added: a preview of Pro's upcoming print layout selection (choosing which of your Lexware Office print layouts/letterheads new invoices use) on the settings page. Disabled in this (free) edition — no functional code for it exists here.
* Changed: the connection status badge now shows inside the Connection card, under a labelled "API status" row, instead of as an unlabelled line above the settings tabs.

= 0.1.13 =
* Fixed: invoices for customers outside the EU (e.g. Switzerland, UK, USA) could be rejected by Lexware Office with "Invalid combination of tax type thirdPartyCountryDelivery ... and contact id ...". The contact's "allow tax-free invoices" flag was only ever being set for EU reverse-charge customers; non-EU customers need it too for their zero-rated export invoice to be accepted, and it was never set for them. Fixed and confirmed live.

= 0.1.12 =
* Changed: updated the wording of the Pro "PDF delivery" preview on the settings page to match how Pro's invoice PDF delivery actually works now (a dedicated "Your invoice is ready" email rather than an attachment on existing order emails). No functional change in this (free) edition — the control was already just a disabled preview of a Pro feature.

= 0.1.11 =
* Fixed: the "Copy diagnostics for support" button (added in 0.1.10) could list order numbers with a blank error message — the query filtering for orders with a recorded error did not reliably work on every WooCommerce order storage setup.
* Fixed: the API client logged every failed Lexware Office request as an "error" in WooCommerce → Status → Logs, even routine, expected ones (like polling a still-draft invoice's payment status, which always returns a specific "no payment information yet" response) — burying genuinely actionable errors under noise on active shops. Those specific, already-expected outcomes are now logged separately from real errors.
* Added: "Copy diagnostics for support" now also includes every plugin setting (your API key is never included, only whether one is configured) and the last 7 days of error-level log lines from the plugin's own log, not just the WordPress/WooCommerce/PHP versions and per-order errors. Lines that would include full customer/order details (only ever logged this way in test mode, clearly marked) are excluded.

= 0.1.10 =
* Added: a "Copy diagnostics for support" button on the Diagnostics section of the settings page. Copies the plugin/WordPress/WooCommerce/PHP versions and the last few invoice errors to your clipboard in one click, so they are easy to paste into a support request instead of digging through orders one by one. Nothing is ever sent anywhere automatically — this only fills your clipboard, same as selecting and copying text yourself.

= 0.1.9 =
* Fixed: an already-paid order's invoice could still pick up a leftover or contact-specific default payment-term text from Lexware Office (e.g. a due date), contradicting the "Paid via ..." note, even though this plugin no longer sent any payment terms itself. Lexware Office fills that field in with its own default whenever it is left out entirely, so a paid order's invoice now explicitly sends a "Thank you for your payment." condition instead of omitting the field.

= 0.1.8 =
* Fixed: an invoice for an order that was already paid (e.g. via PayPal before the invoice was created) still showed "Payable within X days" payment terms alongside the "Paid via ..." note — contradicting itself. Payment terms are now only added while the order still needs payment.

= 0.1.7 =
* Fixed: after clicking "Save and test connection", a successful connection could still show a "Connection failing" badge on the settings page — that badge was reading a separate, once-a-day cached status instead of the result just tested. It now updates immediately with the same result, at no extra API cost.

= 0.1.6 =
* Added: a "VAT-ID meta keys" setting (Invoice content) listing the order meta keys checked for a customer's VAT-ID, pre-filled with the most common ones and editable — no code required to support a VAT compliance plugin that is not already covered.
* Added: a note on the settings page and in the FAQ clarifying that this plugin does not validate EU VAT numbers against VIES itself; it reads whatever VAT-ID a dedicated VAT compliance plugin has already saved on the order.

= 0.1.5 =
* Fixed: the invoice date sent to Lexware Office was the order's payment/creation date instead of the actual date the invoice document is issued — these are two separate legally required pieces of information under German invoicing rules (§14 UStG), and using the wrong one could backdate an invoice into an already-closed VAT reporting period when it is created some time after the order.
* Added: orders consisting entirely of virtual, downloadable products are now billed under the correct "electronic services" tax treatment (for shops on the destination-country VAT principle) rather than being lumped in with physical distance sales.
* Fixed: a customer's Lexware contact was marked as eligible for tax-free invoicing merely for having a VAT ID on file, even on a domestic order where normal VAT was actually charged. This flag now only gets set when the order genuinely qualifies as an intra-community reverse charge.

= 0.1.4 =
* Fixed: EU B2C orders could be sent to Lexware Office with the destination country's tax rate (e.g. 20%) even though the connected account only accepts German rates (origin-country taxation) — this either failed with a confusing "Invalid taxRatePercentage" error, or in rarer cases could silently invoice at the wrong German rate. Such orders are now refused up front with a clear explanation, and nothing is sent to Lexware Office. Orders taxed at German rates, including small-value items affected by per-line rounding, are unaffected.

= 0.1.3 =
* Added: a visual indicator on the product edit screen (Shipping tab, and each variation row) showing that per-product delivery date overrides are available in Nota Invoice Sync Pro. No new functionality in this version.

= 0.1.2 =
* Reduced the number of Pro upgrade mentions on the settings page: removed the standalone banner and combined three separate "Available in Pro" links into one.
* Fixed the Contributors field in this readme.

= 0.1.1 =
* Fixed: test mode could still create or update a real Lexware Office contact even though no invoice was sent — test mode now makes no API request at all, including contact lookups.
* Fixed: the daily connection check and the "Check payment status" button did not consistently respect test mode — now every feature follows the same "test mode = no API traffic" rule.
* Added: a "Refresh status" button on the order screen, to pick up an invoice that was finalised directly in Lexware Office rather than through this plugin.
* Added: a GPL license file, and expanded the privacy and external-services documentation in this readme.
* Added: visual indicators on the settings page and order screen showing which additional features (automation, PDF delivery, payment reminders, credit notes, PDF download) are available in Nota Invoice Sync Pro.

= 0.1.0 =
* Initial release.
