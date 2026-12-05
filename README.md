# Releasarium

Turns the release notes of your projects into a monthly blog post, automatically.

Your team ships updates every week, but clients and readers rarely hear about them. Releasarium collects the release notes of all your projects in WordPress. On the 1st of every month it publishes a blog post that sums up the previous month, so nobody has to remember to write it.

## What it does

- **All release notes in one place.** A note is a short entry: a title such as "mano 0.2.0" and what changed. Write it in the WordPress admin, or send it from your deploy pipeline through the WordPress REST API.
- **A monthly post that publishes itself.** Once a day the plugin checks whether last month has its post yet. If the month has release notes, it publishes "Releases November 2025" with all of them. If the site was down on the 1st, the post follows as soon as it is back.
- **Room for a personal word.** The post starts with a short intro that you can rewrite freely. The list of notes below it sits in a locked block, so it can't be deleted or moved by accident.

## Requirements

- WordPress 7.1 or later
- PHP 8.3 or later

## Installation

1. Download `releasarium.zip` from the [latest release](https://github.com/manueo/releasarium/releases/latest).
2. In WordPress, go to **Plugins → Add New Plugin → Upload Plugin**, choose the ZIP and activate it.

That's all: there is nothing to configure.

With Composer, for example in a [Bedrock](https://roots.io/bedrock/) project, add the repository and require the plugin:

```sh
composer config repositories.releasarium vcs https://github.com/manueo/releasarium
composer require manueo/releasarium
```

## Writing release notes

In the WordPress admin, go to **Release Notes → Add New**. The publish date decides which month a note belongs to.

To publish notes from a deploy job, use the REST API with an [application password](https://make.wordpress.org/core/2020/11/05/application-passwords-integration-guide/) of a user who may publish posts:

```sh
curl -X POST https://example.com/wp-json/wp/v2/releasarium_note \
  --user "deploy-bot:xxxx xxxx xxxx xxxx xxxx xxxx" \
  --data-urlencode "title=mano 0.2.0" \
  --data-urlencode "status=publish" \
  --data-urlencode "content=<!-- wp:paragraph --><p>Adds the test command.</p><!-- /wp:paragraph -->"
```

## When the monthly post appears

WordPress runs scheduled tasks when someone visits the site. On a quiet site the monthly post may therefore appear some hours after midnight on the 1st. For exact timing, let your server's cron start WordPress's scheduled tasks instead:

1. Add `define('DISABLE_WP_CRON', true);` to `wp-config.php`.
2. Add one of these lines to the crontab:

   ```sh
   # Over HTTP. In Bedrock, the path is /wp/wp-cron.php.
   */15 * * * * curl -s https://example.com/wp-cron.php > /dev/null

   # With WP-CLI, without a request from outside.
   */15 * * * * cd /path/to/wordpress && wp cron event run --due-now > /dev/null
   ```

## Languages

Releasarium speaks English and German (`de_DE` and `de_AT`) and follows the language of the site: on a German site, the monthly post is called "Neu im November 2025".

For another language, translate `languages/releasarium.pot`, for example with [Poedit](https://poedit.net/), and save the result as `wp-content/languages/plugins/releasarium-<locale>.mo`. WordPress prefers translations there to the plugin's own, and plugin updates leave them alone.

## For developers

### How it is built

```
releasarium.php     Plugin header, autoloader for installs without Composer
src/Plugin.php      Composition root: builds the objects and hooks them into WordPress
src/Model/          Month, ReleaseNote, IntroTemplate, and the repositories:
                    the only classes that read and write the database
src/Service/        MonthlyPostGenerator: publishes the monthly post, regenerates its list
                    MonthlyPostScheduler: the daily cron event
src/View/View.php   Renders the templates into strings
templates/          Block markup of the monthly post
languages/          German translations, and the template for other languages
```

Some decisions behind it:

- **A daily event, not a monthly one.** WP-Cron has no monthly interval. Publishing skips a month that already has its post, so running daily is safe and catches up after downtime.
- **Scheduled on every request, not on activation.** Updating an active plugin never runs its activation hook, so an event planned there would be missing after an update. Scheduling is skipped when the event exists.
- **A locked group block for the list.** Regenerating the list parses the post into blocks, replaces the block with the class `releasarium-notes` and writes every other block back unchanged, so the intro survives.
- **No runtime dependencies.** The release ZIP needs no `vendor/` folder. `releasarium.php` registers a PSR-4 autoloader for `src/`.

### Tests

Written test-first with PHPUnit 9.6: unit tests without WordPress, and integration tests against the WordPress test suite. Built test-first in pair programming with an AI assistant: every test was reviewed and approved before its code was written.

```sh
composer install
composer test
```

The integration tests need a WordPress core and an empty test database. Set them with `WP_CORE_DIR` and `WP_TESTS_DB_NAME`, `WP_TESTS_DB_USER`, `WP_TESTS_DB_PASSWORD`, `WP_TESTS_DB_HOST`; see `tests/wp-tests-config.php` for the defaults.

`bin/smoke-test.sh` checks the release ZIP end to end with Docker. It installs the ZIP into a fresh WordPress from the official image, lets the cron event run and prints the monthly post.

### Release ZIP

```sh
git archive --prefix=releasarium/ -o releasarium.zip HEAD
```

`.gitattributes` keeps the tests and development files out of it.

## Roadmap

- A public changelog page with all release notes, filterable by project.
- A settings page for the intro text, with the placeholders `{month}` and `{count}`.
- Buttons to regenerate the list of a monthly post and to rebuild all monthly posts.
- A dedicated release API, `PUT /releasarium/v1/projects/{project}/releases/{version}`. A deploy job calls it at go-live, with structured changes instead of HTML. Calling it twice updates the note instead of adding a second one.

## License

MIT
