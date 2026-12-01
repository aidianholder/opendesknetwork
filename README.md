# Open Desk Network

A WordPress subdomain multisite. Each journalist runs their own site at
`<name>.opendesknetwork.com` as its **Publisher**. Network admins (super admins)
run everything else.

This repo holds only the custom code. It maps onto `wp-content/`:

```
wp-content/
  mu-plugins/odn-network.php      network rules (always on, can't be disabled)
  mu-plugins/odn-network/         roles, new-site defaults, blocks, WP-CLI, FOIA Bot
  themes/odn/                     the block theme
.deployignore                     server paths Pressable deploys must leave alone
bin/link-local.sh                 links this repo into the Local site
```

WordPress core, plugins and uploads are not in git.

## Who can do what

| | Publisher (own site) | Publisher (other sites) | Super admin |
|---|---|---|---|
| Write, publish, media, categories, comments | ✓ | – | ✓ |
| Site settings (title, tagline, reading, permalinks…) | ✓ | – | ✓ |
| Site Editor: templates, header/footer layouts, styles, navigation | ✓ | – | ✓ |
| Additional CSS (applies to their site only) | ✓ | – | ✓ |
| Install, activate or edit plugins and themes; switch theme | – | – | ✓ |
| Add or manage users, delete the site | – | – | ✓ |
| Unfiltered HTML / scripts in posts | – | – | ✓ |

The role is defined in `mu-plugins/odn-network/roles.php`. To change it, edit
`odn_publisher_capabilities()` and bump `ODN_ROLES_VERSION`. Every site picks up
the new definition on its next page load (or run `wp odn publisher sync-roles`).

Network-activated plugins that use `manage_options` for their settings pages
will show those pages to publishers on their own sites.

## Publishers can customise (per subdomain)

The how-to for journalists is the **Publisher guide** page on the main site
(`/publisher-guide/`, source in `themes/odn/patterns/page-publisher-guide.php`),
linked from every site's dashboard. It's created automatically on the first
request after deploy. Its steps were walked through as a Publisher, so re-check
them after major WordPress updates.

- **Header layouts:** Classic, Banner (torn yellow edge), Desk Green, Image.
- **Footer layouts:** Desk Green, Paper, Banner.
- **Appearance → Header & Footer** (`themes/odn/inc/layouts.php`) applies one
  layout to every template. Once a site has saved it, it overrides any per-template
  swap made with **Replace** in the Site Editor.
- **Style variations:** Default (yellow), Press Red, Ink (dark), Newsroom Grey.
- **Additional CSS:** Styles → ⋮ → Additional CSS. Saved in that site only.
- **Block styles:** Torn edge (group, cover), Wide caps (paragraph, heading),
  Thick rule (separator), Framed (image).

## Adding a journalist

```bash
wp odn publisher create janedoe jane@example.com --name="Jane Doe" --send-email
```

This creates the user (or reuses one with that email) and the site
`janedoe.<network domain>` on the `odn` theme, with them as its Publisher.
Sites added from **Network Admin → Sites → Add New** get the same treatment.

On Pressable, every subdomain must also be added as a domain on the site (and
in DNS), since there's no wildcard.

Other commands: `wp odn publisher list`, `wp odn publisher sync-roles`,
`wp odn setup main-site` (idempotent main-site setup: logo, home page, header).

## Uploads

New environments raise the per-file upload limit to 10 MB once, on first request
(`ODN_UPLOAD_LIMIT_KB` in `mu-plugins/odn-network/sites.php`). After that, change
it under **Network Admin → Settings → Max upload file size**. The Publisher guide
always shows the current limit.

## FOIA Bot

**FOIA Bot** (admin menu, every site, anyone who can write posts) is a public
records assistant. It explains records law, finds custodians, and drafts request
letters that reporters download as Word, Markdown or text. It uses the OpenAI
Responses API with web search. Code: `mu-plugins/odn-network/foia-bot.php` and
`mu-plugins/odn-network/foia-bot/`. Its instructions are `foia-bot/prompt.md`.

The OpenAI key lives only on the server. The browser talks to this site's REST
API (`odn/v1/foia-bot/…`), which calls OpenAI. Never put the key in this repo.
Add it to each environment's `wp-config.php` (outside `wp-content/`, so deploys
never touch it):

```php
define( 'ODN_OPENAI_API_KEY', 'sk-...' );
// Optional:
define( 'ODN_FOIA_BOT_MODEL', 'gpt-6.2-astra' );    // any Responses API model with web search
define( 'ODN_FOIA_BOT_HOURLY_LIMIT', 40 );           // messages per user per hour (super admins exempt)
define( 'ODN_FOIA_BOT_VECTOR_STORE_IDS', 'vs_...' ); // knowledge base, see foia-bot/knowledge.php
```

Or set the `OPENAI_API_KEY` environment variable on the server instead.

Conversations and documents are private posts on each site (`odn_foia_chat`,
`odn_foia_artifact`), visible only to the user who made them. OpenAI also keeps
each conversation for a limited time so follow-ups have context; once it expires,
the bot resends the conversation from WordPress.

To add a knowledge base (RAG) later, see the comments in `foia-bot/knowledge.php`:
either point it at an OpenAI vector store, or hook `odn_foia_bot_context` to
supply passages from your own embeddings.

## Local development

1. Local site `opendesknetwork` (`opendesknetwork.test`, subdomain multisite).
2. `bin/link-local.sh` symlinks the theme and mu-plugin into it.
3. Local doesn't add multisite subdomains to `/etc/hosts`. Add each one yourself:

   ```bash
   sudo sh -c 'printf "127.0.0.1 journalist1.opendesknetwork.test\n127.0.0.1 journalist2.opendesknetwork.test\n" >> /etc/hosts'
   ```

## Deploying

Pressable deploys `wp-content/` from this repo on push (GitHub integration). A
deploy **deletes** anything in the server's `wp-content` that isn't in the repo,
except uploads, Pressable's managed files and what `.deployignore` protects.
Plugins installed from the dashboard live in `wp-content/plugins/`, which
`.deployignore` protects.

WordPress caches the list of a theme's pattern files by theme version. When you
add a file to `themes/odn/patterns/`, bump `Version` in `themes/odn/style.css` or
the new pattern won't load.

Paths in `.deployignore` are neither deployed nor deleted, so never list a path
the repo ships.
