=== Blocks for BookWyrm ===
Contributors: lastsplash
Tags: blocks, books, bookwyrm
Requires at least: 7.1
Tested up to: 7.2
Requires PHP: 8.2
Stable Tag: 1.1.1
License:           GPL-2.0-or-later
License URI:       https://www.gnu.org/licenses/gpl-2.0.html

Add a Display Shelf block for BookWyrm shelves, including default and custom shelves

== Description ==

This plugin adds a BookWyrm - Display Shelf block to pull data from BookWyrm and display it on your WordPress site.

The block can show these default shelves:

- Currently Reading
- Read
- To Read
- Stopped Reading

It can also display a custom shelf. Paste the public shelf URL in the block settings; the plugin adds the `.json` extension when it requests the feed.

=== External Services ===

This plugin makes API calls to the user-configured [BookWyrm](https://joinbookwyrm.com/) instance. It sends the user-configured username, or the username from a pasted custom shelf URL, to:

- Retrieve a list of books from the selected shelf (including author name, book title, book ISBN, and cover URL).

It relies on public endpoints and only displays already public information. 

Each BookWyrm instance configures its own privacy policy based on [the BookWyrm software's privacy controls](https://docs.joinbookwyrm.com/privacy-controls.html). This is [the Privacy Policy for the BookWyrm.social instance](https://bookwyrm.social/privacy).

To display book covers, the plugin first downloads the cover image from the URL provided by BookWyrm and stores it in the WordPress uploads directory. Later page loads use that local file. If BookWyrm does not provide a cover, the plugin falls back to [the OpenLibrary.org API](https://openlibrary.org/developers/api). The only data sent to OpenLibrary is an ISBN. No user information is sent. As a project of Archive.org, OpenLibrary.org's API is governed by the Archive.org [Terms of Service and Privacy Policy](https://archive.org/about/terms).

== Blocks ==

This plugin provides 3 blocks.

- BookWyrm - Display Shelf: Lists books from a BookWyrm shelf, including Currently Reading, Read, To Read, Stopped Reading, and custom shelves.
- BookWyrm - Recently Read: Lists recently read books from a BookWyrm instance. Kept for existing pages and hidden from the block inserter.
- BookWyrm - Currently Reading: Lists currently reading books from a BookWyrm instance. Kept for existing pages and hidden from the block inserter.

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

= 1.1.1 =
* Stop writing the BookWyrm username and other shelf details into the public page HTML.

= 1.1 =
* Requires WordPress 7.1.
* Add the BookWyrm - Display Shelf block for default and custom shelves.
* Keep the earlier Recently Read and Currently Reading blocks working for existing pages.
* Store BookWyrm cover images locally in the WordPress uploads directory.
* Display book titles as they come from BookWyrm, without capitalizing them.
* Use the theme Medium font size for book titles and Small for authors.
* Remove the fixed line height from book titles so they follow the theme.
* Display book titles upright, using the theme semi-bold weight with a fallback.
* Show a distinct message when a shelf is not publicly available.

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