=== Blocks for BookWyrm ===
Contributors: lastsplash
Tags: blocks, books, bookwyrm
Requires at least: 7.0
Tested up to: 7.2
Requires PHP: 8.2
Stable Tag: 1.0.8
License:           GPL-2.0-or-later
License URI:       https://www.gnu.org/licenses/gpl-2.0.html

Adds two blocks for pulling currently reading and past read books from BookWyrm

== Description ==

This plugin adds two blocks to pull data from BookWyrm and to display it on your WordPress site:

- Recently Read books
- Currently Reading books

=== External Services ===

This plugin makes API calls to the user-configued [BookWyrm](https://joinbookwyrm.com/) instance. It sends the user-configured username to:

- Retrieve a list of recently read or currently reading books (including author name, book title, book ISBN, and cover URL).

It relies on public endpoints and only displays already public information. 

Each BookWyrm instance configures its own privacy policy based on [the BookWyrm software's privacy controls](https://docs.joinbookwyrm.com/privacy-controls.html). This is [the Privacy Policy for the BookWyrm.social instance](https://bookwyrm.social/privacy).

To display book covers, the plugin first downloads the cover image from the URL provided by BookWyrm and stores it in the WordPress uploads directory. Later page loads use that local file. If BookWyrm does not provide a cover, the plugin falls back to [the OpenLibrary.org API](https://openlibrary.org/developers/api). The only data sent to OpenLibrary is an ISBN. No user information is sent. As a project of Archive.org, OpenLibrary.org's API is governed by the Archive.org [Terms of Service and Privacy Policy](https://archive.org/about/terms).

== Installation ==

1. Upload the plugin files to the `/wp-content/plugins/blocks-for-bookwyrm` directory, or install the plugin through the WordPress plugins screen directly.
1. Activate the plugin through the 'Plugins' screen in WordPress


== Frequently Asked Questions ==

= Does this work with any instance? =

It should although it was only tested against BookWyrm.social

== Screenshots ==

1. This screen shot description corresponds to screenshot-1.(png|jpg|jpeg|gif). Note that the screenshot is taken from
the /assets directory or the directory that contains the stable readme.txt (tags or trunk). Screenshots in the /assets
directory take precedence. For example, `/assets/screenshot-1.png` would win over `/tags/4.3/screenshot-1.png`
(or jpg, jpeg, gif).
2. This is the second screen shot

== Changelog ==

= 1.0.8 =
* Tested up to WordPress 7.2.
* Remove "Tested up to" from the plugin header; it is now declared only in readme.txt.

= 1.0.7 =
* Tested up to WordPress 7.1.

= 1.0.6 - 07/04/26 =
- New: Indicate WordPress v7.0 compatibility

= 1.0.5 - 12/20/25 =
- Add default placeholders when no cover image found
- Add blueprint for WordPress.org
- Update plugin icon

= 1.0.4 - 12/18/25 =
- Deploy to WordPress.org

= 1.0.2 - 12/11/25 =
- Code adjustments for WordPress.org

= 1.0.1 - 12/07/25 =
- Fix linting issues
- Switch to PHP-based API calls
- Adjust code to account for books with ISBN-10 instead of ISBN-13

= 1.0.0
- Initial release