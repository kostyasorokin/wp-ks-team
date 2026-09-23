=== KS Team ===
Contributors: konstantinsorokin
Tags: team, staff, custom post type, taxonomy, schema
Requires at least: 6.7
Tested up to: 7.0
Requires PHP: 8.5
Stable tag: 1.0.1
License: GPLv3 or later
License URI: https://www.gnu.org/licenses/gpl-3.0.html

The people behind the site as a content type: drag-ordered members and departments, job titles, contacts, a list shortcode and block, Person schema.

== Description ==

Registers a team member post type, a hierarchical department to file people under
and a flat specialization to tag what they do, and adds what a member card
actually needs — a job title, a one-line bio, a phone and an e-mail, one address
per social network, a repeater of details and a downloadable file — without
asking a theme to invent any of it.

Nothing about the plugin is written for one site. The URL slugs, what the
entities are called in the admin, how many members a listing shows, the order
they come in, the menu icon and which groups of fields an editor even sees are
all settings, so the same plugin runs a law firm's attorneys and a clinic's
doctors.

= Ordering =

Members and departments are both ordered by dragging their rows in the admin
list, and the front end follows that order. No sort field to fill in, no
alphabetical accident. A site that arrives with everyone at the same position is
numbered on activation, so the first drag moves one row rather than renumbering
the page it happened on.

= What a member carries =

A job title under the name, a short bio for the card — separate from the editor,
which is the full biography on the member's own page — a phone, an e-mail, and a
photo as the featured image. The e-mail is validated rather than repaired on
save, so a typo empties the field instead of publishing a mailto: that bounces.

= Social profiles =

One field per network rather than a repeater of arbitrary links, because a fixed
key is what lets a template put Telegram in the same place on every member and
draw the right mark beside it. Seven ship — Telegram, Instagram, X, Facebook,
LinkedIn, YouTube and a plain website — each with its own meta key and its own
icon in the plugin's sprite.

The list is not hard-coded. A site adds TikTok with one filter line and gets the
meta key, the input and the icon slot everywhere at once, and points a second
filter at a sprite of its own to draw it. README.md carries both snippets.

= Details and a file =

A label-and-value repeater answers "licence number", "languages", "years of
practice" and "education" without shipping four narrow fields nobody else needs.
Both halves are plain text; a row left blank on both sides is dropped on save,
and a half-filled one is kept, because it is a line somebody meant to come back
to.

Alongside it, one file from the media library — a CV, a vCard — offered for
download on the member's page.

= Specializations =

A second taxonomy, flat where departments are hierarchical: a department is where
somebody sits, a specialization is a tag on what they do, and a member usually
carries several. It has an archive and a URL slug setting of its own.

= Showing only the fields you use =

Not every site wants all of it. The settings screen carries a checkbox per group
— contacts, profiles, details, file, specializations — and unticking one hides
its inputs on the editing screen.

It hides them and does nothing else. Nothing stored is deleted or ignored: the
site keeps printing what is already there, and ticking the group back on brings
the filled-in values back to the screen exactly as they were.

= Personal pages, in two decisions =

Whether members have pages of their own is one setting for the whole site. Off,
the addresses and the archive stop resolving and members are left out of search;
the admin screens are untouched, so the team is still edited exactly as before.

Whether one member's name is a *link* to their page is a checkbox on that
member's editing screen, off by default. Unticked, the name is printed as plain
text everywhere the plugin lists them — and the page itself is left alone: it
stays at its address, reachable and indexable. The checkbox governs the links,
not the URL.

= Old addresses keep working =

Renaming the member slug moves every member's URL, and a sitemap does not move
with it. The plugin remembers the last five slugs the site published under and
answers a 404 at one of those old addresses with a 301 to the member's current
one. Exact matches only — nothing is guessed — and only for slug changes the
plugin itself saw happen, so a slug edited straight in the database is not
covered.

= Listing anywhere =

`[ks_team]` and a matching block list members or departments with a chosen
department, limit and column count. Both render the same card partials the
archive does, which is what lets a front page show the team without a line of
code in the theme. Four attributes, the same four in both:

* `department` — a department slug; empty lists everyone
* `limit` — how many, 0 for all of them
* `columns` — 1 to 4; past four a card has no room for a name
* `show` — `members`, or `departments` to list the groupings instead

For example: `[ks_team department="litigation" limit="6" columns="3"]`.

= Templates =

Plain defaults for the archive, the single member and the department archive ship
with the plugin, so a fresh site renders as a team rather than a blog roll. A
theme takes any of them over by simply having a file of the usual name: the
plugin reads the answer WordPress's own template hierarchy arrived at and steps in
only where that answer was a generic one.

= Schema =

Person JSON-LD on single members: the name, the job title, the short bio, the
photo, the phone and a validated e-mail, the social profiles as sameAs, and the
site itself as worksFor. It can be switched off, which is what a site running
Yoast or Rank Math will want.

= For developers =

Thirteen filters, a static helper class a theme reads the team through, and ten
constants that let a site keep the post type, taxonomy and meta keys it already
uses — which is also how a site with people under other names adopts the plugin
without moving a row. All of it is documented in README.md.

Two of those helper methods are the whole of the personal-pages rule and are
what a theme asks rather than working it out again: Team::hasPage() answers
whether a member's name should be a link, and Team::permalink() gives the
address when it should and an empty string when the name is to print plain.

== Installation ==

1. Copy the folder into wp-content/plugins.
2. Activate. Activation registers the content type, numbers any departments and
   members that have no position yet, and writes the rewrite rules; there is
   nothing that must be configured before it works.
3. Optional: Team → Settings for the URL slugs, what the entities are called, and
   how listings are ordered and paginated.

== Frequently Asked Questions ==

= What happens to my team if I deactivate or delete it? =

Nothing is deleted. There is no uninstall routine — the plugin ships no
uninstall.php and registers no uninstall hook — on purpose: members, departments,
meta and settings all survive removing the plugin, so reinstalling brings the team
back exactly as it was. A plugin that takes the content with it when it goes is a
plugin nobody can risk trying.

Deactivating flushes the rewrite rules, so the member URLs stop resolving while
the plugin is off. That is the only thing that changes, and activating again puts
them back.

= Can I rename the post type or the meta keys? =

Yes, from wp-config.php, and only before the first member exists. These are the
strings every stored row is filed against, so changing one afterwards leaves the
existing rows behind:

    define( 'KS_TEAM_POST_TYPE', 'person' );
    define( 'KS_TEAM_TAXONOMY', 'person_department' );
    define( 'KS_TEAM_META_ROLE', 'myRole' );

The same door is how a site that already has people under other names adopts the
plugin without migrating a single row: point the constants at the keys it already
uses. There are ten of them — the post type, the taxonomy and eight meta keys —
and the full list is in README.md. If a constant was added too late and the team
seems to have vanished, nothing was lost: set it back to the value the rows
actually use.

Two things the door does not open. The social keys have no constant: each is the
ks_team_ prefix and the network's slug, so a site whose people carry those
addresses under other names moves the rows with a migration. And a constant
renames a key without changing a value's shape — the details field is a list of
label-and-value rows, and pointing a constant at a key holding one flat string
gives the plugin nothing it can read.

= Can I change the URLs? =

Team → Settings carries the member, archive, department and specialization slugs,
and above them the switch for whether members have public pages at all. Saving any
of them rewrites the rules on the next request; a value that is not a usable slug
is refused and the previous one kept.

Changing the member slug is the one the plugin cleans up after: the old addresses
are 301'd to the new ones. The other three are not, so what was indexed under
those will 404.

The member slug and the archive slug may be the same string, and that is what
ships: WordPress lists everyone at /team-members/ and opens one member at
/team-members/jane-doe/. Neither taxonomy slug may equal the member slug or each
other — whichever permastruct is registered first claims the address, and every
archive behind it would 404 — so the screen refuses that value and says why.

= I unticked the link checkbox and the page is still there. Why? =

Because that is what it is for. The checkbox decides whether a member's name is
printed as a link; it does not take a URL away. Unticking it on a member whose
page is already indexed would otherwise turn a working address into a 404 for
everyone who has it bookmarked or linked, which is not a thing a checkbox on an
editing screen should be able to do quietly.

To have no member pages at all, use the setting: Team → Settings, Personal
pages. That one really does remove them — addresses, archive and site search
alike — and leaves the admin exactly as it is.

= Do I need a theme that knows about the plugin? =

No. The shipped templates render a working team page on a default theme. A theme
that wants control gets it by adding template files of the usual names, and a
theme that wants the data gets it from one static helper class.

= How do I keep my theme's own templates? =

By having the files. A theme with archive-team.php, single-team.php or
taxonomy-team_department.php wins outright — the plugin only steps in when
WordPress found nothing more specific than archive.php, single.php, singular.php,
taxonomy.php or index.php. Anything more specific than those, including a template
chosen in Page Attributes, is left alone as somebody's explicit answer for that
page, and a block theme's own templates are never replaced at all.

The names follow the actual post type and taxonomy, so a site that renamed them by
constant uses the names WordPress itself would look for.

Listing parts work the same way one folder down: a theme replaces the member card
by dropping ks-team/member-card.php into itself, and the department card by
dropping ks-team/department-card.php.

= Can I turn off the member drag ordering? =

Yes — `ksTeamPostOrderEnabled`. It exists because some themes already offer row
dragging on the post list, and two implementations on one screen fight. The filter
turns off the script and the endpoint both, so a stale page cannot still save.

= Can I turn off the structured data? =

`ksTeamSchemaEnabled` stops it being printed at all, and `ksTeamSchemaData`
rewrites the graph before it is encoded — returning an empty array from that one
prints nothing either. Two Person graphs on one URL, one from here and one from an
SEO plugin, are worse than none.

= Why is a member's position not a meta key like a department's? =

Because core already has the column. Dragging a member writes menu_order on the
post, which is what the post type's page-attributes support persists; dragging a
department writes term meta, because terms have no such column. That is also why
KS_TEAM_META_ORDER is a term meta key and there is no post-side twin.

== Changelog ==

= 1.0.1 =
* Add a responsive team member profile with portrait, role, biography, contacts and optional details.

= 1.0.0 =
* First release.
