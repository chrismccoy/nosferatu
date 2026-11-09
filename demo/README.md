# Nosferatu demo content

`demo-import.php` fills an empty WordPress site with content for every view the theme renders. The fictional brand is nightshift.dev, a late-night developer journal.

Run it only on a site with no real content.

**Status: not yet tested on real WordPress.** The test site could not be built where this was written. The importer passed a PHP syntax check and a full run against an in-memory stand-in for WordPress. Try it on a throwaway site first.

## Commands

Run from the theme directory:

```bash
wp eval-file demo/demo-import.php              # import 50 posts
wp eval-file demo/demo-import.php count=5      # one post of each content kind
wp eval-file demo/demo-import.php seed=7       # a different repeatable set
wp eval-file demo/demo-import.php no-comments  # skip comments
wp eval-file demo/demo-import.php verify       # check everything, change nothing
wp eval-file demo/demo-import.php reset        # delete the demo content, then import
wp eval-file demo/demo-import.php purge        # delete the demo content and restore settings
```

Arguments are positional, with no `--`. The importer refuses to run twice unless you pass `reset` or `purge`.

## What it creates

| Item | Amount |
|---|---|
| Posts | 50, rotating guide, essay, hand-written code, short note and PHP sample |
| Pages | 7: About, Contact (Contact template), Privacy notice, and a Handbook with 3 children |
| Authors | 6, one with no bio |
| Categories and tags | 12 and 45 |
| Comments | Threaded, 0 to 12 per post, with 60 on one post to reach a second comment page |
| Menus | Primary and Footer |
| Customizer | All six Nosferatu settings, site title and tagline |
| Media | One site icon, drawn locally |

Also included: two sticky posts, one post split with `<!--nextpage-->`, one password-protected post (the password is `nightshift`), and about one post in six with an automatic excerpt.

Dates run back about 2.7 years, with a third of the posts in the last week. Every date is anchored to today at 00:00 UTC, so the same seed gives the same content.

## Cleanup

Everything is flagged with `_nosferatu_demo`, and `reset` and `purge` delete only flagged items. Settings are saved to `_nosferatu_demo_settings_backup` before the first change and restored exactly. The theme's own cache counters are not restored, because they must never go backwards.

The importer sends no pings or email and makes no outbound requests.
