=== Media Consumption Log ===
Contributors: hurik
Donate link: https://www.paypal.com/cgi-bin/webscr?cmd=_s-xclick&hosted_button_id=W3KL56CXEGRTN
Tags: tracker, tv shows, movies, books, games
Requires at least: 7.2
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 4.3.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Keep track of the TV shows, movies, books, comics, games and everything else you consume, with statistics and quick posting.


== Description ==

This plugin helps you to keep track of the TV shows, movies, books, comics, games and other things you are consuming. Every episode, chapter or game is a post, so your consumption log is also your blog.

**This plugin uses categories and tags to track your media. So please read the full description to learn how to use it.**

**Here is a video, which gives you a quick overview of how to use this plugin:** [Media Consumption Log - Quick overview](https://www.youtube.com/watch?v=G961wXE22qQ)

There are three kinds of monitored categories:

* **Serials** are for TV shows, mangas and other things which have more than one numbered part (episodes, chapters).
* **Recurring** categories are for things which come again and again but have no numbering.
* **Non serials** are for games, books or movies which have only one part.

The tag of a post says which serial, recurring thing or non serial it belongs to.

= Status =
The status page shows a list of all serials, recurring things and non serials. Serials are separated in running, complete and abandoned serials.

To create a status page, make a new page and add the shortcode "[mcl]" to it.

= Statistics =
Contains the following statistics:

* Daily consumption
* Hourly consumption
* Monthly consumption
* Yearly consumption
* Total consumption
* Average consumption
* Average consumption development
* Consumption amount
* Most consumed
* Milestones

To create a statistics page, make a new page and add the shortcode "[mcl-stats]" to it.

= Quick Post =
In Quick Post you can create the next post of a running serial with one click, for example "Episode 13", "Episode 13 and 14" or "Episode 13 to X". The post is published right away. For recurring things a click opens the editor with title, tag and category already set. At the top of every category there is a form to start a new serial or add a non serial.

= Serials Status =
Here you can change the status of a serial to running, complete or abandoned, and you see the last post of every serial. Complete and abandoned serials don't show up in Quick Post and are listed separately on the status page.

= Forgotten serials =
Shows running serials which haven't got a new post for some time (91 days by default, can be changed in the settings), with the last post, its date and the elapsed time. A click on the name shows all posts of the serial in this category.

= Settings =
The settings have five tabs. In "General settings" and "Units" you can change the options of the plugin and the units of the serial categories (for example "Episodes" or "Chapters"). In "Half steps" you choose the serials with half chapters (see mcl_number). The "Post check" finds posts without mcl_number, posts whose title doesn't follow the naming scheme and posts with two or more tags or monitored categories. Most of them (missing mcl_number, extra spaces, a name that differs from the tag) can be repaired with one click, the rest is listed to repair by hand. In "Tools" you can rebuild the data.

= How to use? =
Here is an example how to use this plugin:

1. Create the category "TV Shows".
1. Add the ID of the category in the Site Admin -> MCL -> Settings -> Monitored categories -> Serials.
1. Create a new post in the new category, with the title "Boston Legal - Episode S01E01" and the tag "Boston Legal".

When you watched the second episode, go to the Site Admin -> MCL -> Quick Post. There is an entry for Boston Legal with a link for "Episode S01E02". When you click it, a new post with the title "Boston Legal - Episode S01E02", the tag "Boston Legal" and the category "TV Shows" is published. When you want to add some text, click on the edit link of the post in "Recently Published".

The post title must contain the following parts:

Boston Legal - Episode S01E01

* **Name**: "Boston Legal", must be the same as the tag.
* **Separator**: "-", can be changed in the MCL Settings.
* **Status unit**: "Episode"
* **Status**: "S01E01"

You can also start a new serial in Quick Post. When you enter the title "Dexter - Episode S01E01" in the form of the category and publish it, a new post with this title is created, "Dexter" is set as tag and the category is also set.

= Renaming a serial =
Rename the tag of the serial (Posts -> Tags). After that, the posts of the serial show up in Settings -> Post check, and "Repair all" changes their titles to the new name. The links (slugs) of the posts stay the same.

= mcl_number =
When a post is created in a monitored category, the custom field "mcl_number" is added. It is the number of consumed parts and is used for the statistics. You can set the mcl_number manually (block editor: field "mcl_number" in the sidebar of the post, classic editor: box "Custom Fields", both are visible by default), otherwise it is set automatically:

* Boston Legal - Episode S01E01 -> mcl_number set to 1
* Boston Legal - Episode S01E01 and S01E02 -> mcl_number set to 2, because of the "and" keyword
* Boston Legal - Episode S01E01 to S01E05 -> mcl_number set to 5, calculated because of the "to" keyword
* Boston Legal - Episode S01E16 to S01E17, S02E01 to S02E02 -> mcl_number set to 4, for a range over the end of a season
* Tower of God - Chapter 1 to 30, 8.5, 16.5 and 24.5 -> mcl_number set to 33, every part of a list counts, so bonus chapters can be added to a range

The plugin doesn't know how many episodes a season has, so for "S01E16 to S02E02" the mcl_number stays empty (the post counts as 1) and the post is listed in Settings -> Post check. The editor and the form in Quick Post also show a hint. Set it manually or split the range in the title: "S01E16 to S01E17, S02E01 to S02E02".

Posts of recurring and non serial categories always count as 1, unless you set the mcl_number manually.

Status, Serials Status and Quick Post always use the highest number of the title, in the example "Tower of God" chapter 30.

Some serials have half chapters (for example "Chapter 12.5") again and again. Add them in Settings -> Half steps by choosing the category and the serial (a new serial needs one post first). For these serials "to" counts every half step ("Chapter 12 to 13" = 3: 12, 12.5 and 13) and Quick Post offers the next half step. All other serials only get whole numbers in Quick Post.

When you create a post like "Boston Legal - Season 1", you must set the mcl_number manually to 17 (season 1 of Boston Legal has 17 episodes).

The keywords "and" and "to" can be changed in the MCL Settings.

You can also set it to 0, then the post is not counted in the statistics. This is useful when you want to add something you consumed before you started using the plugin.

= Other features =
The plugin also supports commas in tags. When you create a new tag with a comma, replace ", " with "--". It is automatically shown as ", " in the frontend.

= Support =
If you have a problem, question or suggestion please post it on the [plugins GitHub page](https://github.com/hurik/wordpress-media-consumption-log) or write me an [email](mailto:andreas@giemza.net).

= Third-party libraries =
This plugin includes [Chart.js](https://www.chartjs.org/) 4.6.3 (MIT License, see js/vendor/chart.js-LICENSE.md) for the statistics charts.

= Development =
Since version 2.8.7 the plugin is developed with the help of [Claude](https://claude.ai) (Anthropic).


== Installation ==

You can install this plugin directly from your WordPress dashboard:

1. Go to the **Plugins** menu and click **Add Plugin**.
2. Search for **Media Consumption Log**.
3. Click **Install Now** next to the Media Consumption Log plugin.
4. Activate the plugin.

Alternatively, see the guide to [manually installing plugins](https://wordpress.org/documentation/article/manage-plugins/#manual-upload-via-wordpress-admin).


== Frequently Asked Questions ==

= Why doesn't a serial show up in Quick Post? =

Quick Post only shows running serials. Check the status of the serial in Serials Status and that its posts have a tag and are in a monitored serial category.

= How do I rename a serial? =

Rename its tag and repair the titles in Settings -> Post check, see "Renaming a serial" in the description.

= What happens with my data when I delete the plugin? =

Only the saved data of the lists and statistics (option mcl_data) is removed, the plugin builds it again from the posts. Your posts, the settings and the status of the serials stay in the database, so you can install the plugin again without losing anything.


== Screenshots ==

1. Status
2. Statistics
3. Quick Post - Serials
4. Quick Post - Non Serials
5. Serials Status
6. Forgotten serials
7. Settings


== Changelog ==

= 4.3.1 =
* Fixed: A second category which isn't monitored removed the mcl_number, when its name comes first in the alphabet
* Fixed: "S02E01" didn't replace "S01E100" as last post of a serial, seasons are compared first now
* Fixed: Recurring and non serial posts with "and" or a comma in the title got a mcl_number higher than 1
* Fixed: Post check reported titles with "&" which were written in the block editor
* Fixed: New pages got the custom field mcl_number too
* Settings show a message after saving, two database queries less per request in the admin area

= 4.3.0 =
* Block editor: field mcl_number in the sidebar, it is always visible
* Block editor: mcl_number and the lists are also updated when the category is chosen in the editor
* Classic editor: the box "Custom Fields" with mcl_number is visible by default
* mcl_number: ranges over the end of a season ("S01E20 to S02E02") are not guessed anymore. The mcl_number stays empty, a hint is shown and the post is listed in the post check

= 4.2.1 =
* Quick Post and Serials Status: the anchor of the navigation is removed from the address when the page is loaded again after an action
* Forgotten serials: the link of a serial only shows the posts of the category, like in the shortcode [mcl]

= 4.2.0 =
* Own menu icon (the two cards of the plugin icon) instead of the gear

= 4.1.0 =
* Post check: new groups "Posts with two or more tags" and "Posts with two or more monitored categories" (repair manually)
* Post check: "Name differs from the tags (several tags)" removed, these posts are listed in "Posts with two or more tags"

= 4.0.2 =
* Settings: every tab shows its name as heading, so there is more space between the tabs and the content
* Post check: the headings of the parts are one level higher (like the other tabs)

= 4.0.1 =
* Fixed: The letter links of Quick Post and Serials Status jumped too far down, the height of the admin bar was counted twice. The row of the letter now starts directly below the admin bar
* Fixed: The category links of the admin pages (also Forgotten serials) left too much space below the admin bar
* The letter anchors of the status shortcode are on the table row too

= 4.0.0 =
* Rewritten from scratch with the same features, existing installations keep working: same settings, status table, mcl_number fields, shortcodes and admin pages
* Less code and files: one class per page in the folder includes, no templates, admin JavaScript and the back to top button without jQuery, loading animation without image
* The saved data is less than half as big (compact JSON) and the rebuild needs about a third of the memory, the posts are read one by one
* The data is rebuilt only once per request, also when many posts are changed at once (bulk edit)
* Ranges and averages of the statistics are calculated when the page is shown, no daily rebuild anymore
* The data is also updated for posts saved in the block editor (REST API) or published by cron, when a post is moved out of a monitored category and when a tag is renamed or deleted
* Fixed: A post with several tags or in several monitored categories counted more than once in the statistics and milestones
* Fixed: A renamed category was shown with its old name until the next rebuild
* Fixed: "&" in category names of the chart legends, link to the category with the tag filter for plain permalinks
* Fixed: Only recurring categories showed "Nothing here yet!"
* Fixed: Large data with umlauts caused a PHP notice of WordPress when it was saved
* Half steps tab only reads the posts of the set serials
* Post check: "mcl_number differs from the title" is split into "lower than calculated from the title" and "higher than calculated from the title"
* Uninstall removes only the saved data (mcl_data), the settings and the status of the serials stay

= 3.9.1 =
* Post check shows the date of the post and the category next to the tag, "Repair all" only shows when the group is opened

= 3.9.0 =
* New: Lists count every part when a post is saved, also with a range: "Chapter 1 to 30, 8.5, 16.5 and 24.5" = 33 (before every "and" counted 2)
* Status, Serials Status, Forgotten serials and Quick Post use the highest number of the title ("Chapter 1 to 7, 6.5" is chapter 7)
* New: Settings tab "Half steps": serials with half chapters, chosen by category and serial, for them "to" counts every half step ("12 to 13" = 3) and Quick Post offers the next half step
* Quick Post only shows half steps for the serials in "Half steps", the other serials only get whole numbers
* Post check uses the half steps for the mcl_number from the title

= 3.8.0 =
* Tools: the result of "Rebuild data" is shown on the page instead of a popup, with more measurements (duration of reading, calculating and saving, posts read, size, queries, database server, memory, CPU time, PHP)

= 3.7.0 =
* Settings in tabs: General settings, Units, Post check and Tools (Rebuild data); the post check is only calculated in its tab

= 3.6.0 =
* Settings: "Posts without mcl_number" and "Errors in titles" combined to "Post check", split into automatically repairable and to repair manually, with tables
* New: Missing or invalid mcl_numbers (for example "1.5" or text) can be repaired automatically when they are clear from the title (one part, "and", lists, "to" within the same season), the others are listed to repair manually
* Posts with a wrong name and several tags are listed to repair manually
* New: Post check lists conspicuous mcl_numbers to check (differs from the title, non serial with more than 1)
* Post check shows all checks, also the ones without findings (with a check mark)
* To check: the mcl_number of every post can be set to the value from the title with its own button

= 3.5.2 =
* Fixed: an mcl_number of 0 counted as 1, now the post is only shown in the status and not in the statistics, as described
* Fixed: an mcl_number with text (for example "abc") broke the rebuild of the data with PHP 8, invalid values now count as 1 like an empty one

= 3.5.1 =
* Back to top button in the style of the WordPress admin (round, arrow icon, admin color scheme), now a real button

= 3.5.0 =
* Forgotten renamed to Forgotten serials
* Forgotten serials: columns last post, date and elapsed time (years, months, days) instead of days ago
* Serials Status: last post and date in separate columns

= 3.4.0 =
* Removed: Rename serial in the settings. To rename a serial, rename its tag and repair the titles in "Errors in titles" (also works for upper/lower case, keeps the slugs)

= 3.3.0 =
* New: Errors in titles can be repaired automatically (spaces, name and upper/lower case get the name of the tag), the slugs stay the same
* Quick Post removes spaces at the start, at the end and double spaces from new titles

= 3.2.0 =
* New: Settings show posts of serial categories with errors in the title (name differs from the tag, upper/lower case, separator missing, extra spaces)
* Rename serial added to the quick navigation of the settings

= 3.1.7 =
* HTML of the admin pages moved into templates (folder templates), no changes of the functions

= 3.1.6 =
* Fixed typos in the texts (some texts need a new translation)
* JavaScript uses ES6 (const, arrow functions, template literals)

= 3.1.5 =
* Constants instead of repeated strings (mcl_number, capability, nonce, table, menu slug, anchors), no changes of the functions

= 3.1.4 =
* All hooks are registered in one place (MclHooks::register), no changes of the functions

= 3.1.3 =
* Documentation of the saved data structure and types of the title functions, no changes of the functions

= 3.1.2 =
* Title handling (separator, number, mcl_number) moved into the class MclTitle, no changes of the functions

= 3.1.1 =
* Long functions split into smaller ones, no changes of the functions

= 3.1.0 =
* New: Serials Status shows the last post (link and date) of every serial

= 3.0.0 =
* Charts with Chart.js 4.6.3 (MIT, included in the plugin) instead of Google Charts, no external requests anymore
* Charts: legend entries can be hidden, the totals follow; tooltips with total
* Fixed: Monthly labels like "12.2020" were shown as "12.202"
* License in the plugin header corrected to GPLv2 or later (like readme and source files)

= 2.9.0 =
* Cleaned-up and shorter code, no changes of the functions

= 2.8.11 =
* Requires WordPress 7.2 and PHP 7.4, tested with PHP 8
* Code uses PHP 7.4 syntax (short arrays, ??, arrow functions)
* JavaScript prepared for jQuery 4 (.on() instead of event shorthands)

= 2.8.10 =
* Fixed: Years were shown as 0, 1, 2, ... when the yearly statistics size is set
* Fixed: Quick Post next titles for titles without unit ("Name - 5")
* Fixed: Rename serial didn't change post titles of serials with "&"
* Fixed: Tag names starting with "--" and get_terms results with keys
* Fixed: mcl_number with "to" but without numbers
* Fixed: Duplicate HTML ids and invalid HTML, wrong title of the empty Forgotten page
* Quick Post in the admin bar only for users who can use it

= 2.8.9 =
* Security: Escaped output on all pages
* Fixed: Serial names with "&" were shown as "&amp;" in Serials Status and Forgotten

= 2.8.8 =
* Faster and less memory hungry rebuild of the data

= 2.8.7 =
* Security: Nonce and capability checks for all AJAX actions, prepared queries and sanitized settings

= 2.8.6 =
* Improved seperators

= 2.8.5 =
* Improved Quick Post again and again

= 2.8.4 =
* Improved Quick Post again

= 2.8.3 =
* Improved Quick Post page

= 2.8.2 =
* Cleaned-up Quick Post page again

= 2.8.1 =
* Removed unneeded queries

= 2.8.0 =
* Cleaned-up Quick Post page
* Added edit links to last posts and Recently Published

= 2.7.0 =
* Added Recently Published in Quick Post

= 2.6.0 =
* Improved Quick Post for Serials

= 2.5.3 =
* Minor fixes
* Text improvements

= 2.5.2 =
* Fixed annotations in Google Charts

= 2.5.1 =
* A lot of small improvements

= 2.5.0 =
* Added mcl_number column in admin posts view
* Added mcl_number calculating support for chapters which have three or more segments (for example B4C01P02 to B4C01P04)

= 2.4.1 =
* Minor fixes and improvements
* Tested up to 4.9

= 2.4.0 =
* Added Yearly consumption in statistics
* Improved Quick Post
* Tested up to 4.8

= 2.3.0 =
* Added consumed in Status
* Removed german language files, now using: https://translate.wordpress.org/projects/wp-plugins/media-consumption-log

= 2.2.4 =
* Fixed little date bug with timezones in milestones
* Tested up to 4.6

= 2.2.3 =
* Improved bar graphs in Statistics

= 2.2.2 =
* Improved Rename serial, now using wordpress function and also renames the post_name (slug)

= 2.2.1 =
* Update MclData after renaming serial

= 2.2.0 =
* Added Rename serial in Settings
* Tested up to 4.5

= 2.1.4 =
* Fixed problem with times

= 2.1.3 =
* Improved Statistics when the plugin is freshly installed

= 2.1.2 =
* Fixed some possible bugs when the plugin is freshly installed

= 2.1.1 =
* Fixed annoying message when activating the plugin

= 2.1.0 =
* Added years and posts milestones
* Improved MclData again! Smaller mcl_data in the options table (about half the size)
* Fixed bugs when you install the plugin and there is no data

= 2.0.0 =
* Improved MclData! Query count and time highly reduced!
* Added Milestones
* Status, Quick Post and Forgotten now showing post with biggest number instead of last post
* A lot of other improvements in the background

= 1.7.1 =
* Added option for Average consumption development
* Fixed bug with dates in monthly graph
* Tested up to 4.4 (Beta 3)

= 1.7.0 =
* Added Average consumption development
* Improvements and fixes in the background 

= 1.6.1 =
* Tested up to 4.3
* Fixed annotation position in graphs when last category was zero
* Moved Quick Post button to new content node, for better access on mobile devices

= 1.6.0 =
* Added Most consumed in Statistics
* Fixed little bug in Settings

= 1.5.0 =
* Added Hourly consumption in Statistics

= 1.4.1 =
* Tables in Status, Statistics, Quick Post, Serial Status and Forgotten improved (Now better readable, and doesn't break the page width on mobile devices)
* Data rebuild query count reduced (A little bit)
* Settings improved
* A lot of improvements and fixes in the background 

= 1.4.0 =
* Removed "Remove postmeta orphans" from Data, use the plugin [WP-Sweep](https://wordpress.org/plugins/wp-sweep/)
* Removed Data from admin menu and moved "Rebuild Data" and "Posts without mcl_number" to settings
* Added nice statistics to "Rebuild data", used code from the plugin [WP Page Load Stats](https://wordpress.org/plugins/wp-page-load-stats/)
* Data is rebuild on a new day in Statistics and Forgotten (when opened)
* Data is rebuild when a monitored category is renamed
* Some improvements and fixes in the background

= 1.3.0 =
* Fixed and improved Forgotten (The "Minimal count of days" setting wasn't working and it now uses MclData)
* Moved Units to Settings
* Some improvements and fixes in the background

= 1.2.2 =
* Readme and screenshots improved
* Tested up to 4.2
* Default time format for Daily consumption changed

= 1.2.1 =
* Database wasn't updated to version 2

= 1.2.0 =
* Renamed Complete to Serial Status and added abandoned
* Added count to Forgotten
* Fixed navigation in Status
* Fixed possible PHP errors when category wasn't set in a new post

= 1.1.0 =
* Added Forgotten
* Data is now rebuild after updating to prevent errors

= 1.0.2 =
* Simplified Quick Post and Complete
* A lot of improvements in the background

= 1.0.1 =
* Fixed readme.txt

= 1.0.0 =
* First release
