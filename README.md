# Drupal → Cloudways deployment with GitHub Actions

A GitHub Actions workflow that deploys a Composer-based Drupal site to [Cloudways](https://www.cloudways.com/) on every push to `main`:

1. Runs `composer install --no-dev` on GitHub's runner, so a broken build never reaches the server.
2. Backs up the database on the server, into `private_html/backups`, outside the web root.
3. Uploads the code with `rsync`, leaving `web/sites/default/` (settings and uploaded files) untouched.
4. Runs `drush deploy`: database updates, config import, cache rebuild and deploy hooks.

The server never needs access to your Git repository, and no passwords are stored in GitHub.

📖 **Full step-by-step guide:** [Deploying Drupal to Cloudways with Git and GitHub Actions](https://www.droptimum.co.uk/blog/deploy-drupal-to-cloudways-with-github-actions)

## What's in this repo

Copy these into your own Drupal project. The workflow lives in `examples/` so it doesn't run in this repository.

| File | Where it goes in your project |
|---|---|
| [`examples/deploy.yml`](examples/deploy.yml) | `.github/workflows/deploy.yml` |
| [`examples/settings.php.snippet.php`](examples/settings.php.snippet.php) | Append to `web/sites/default/settings.php` |
| [`examples/settings.cloudways.php.example`](examples/settings.cloudways.php.example) | `web/sites/default/settings.cloudways.php`, **on the server only** |
| [`examples/gitignore-additions`](examples/gitignore-additions) | Append to your `.gitignore` |

## Requirements

- A Drupal site based on `drupal/recommended-project`, with the web root in `web/`
- `drush/drush` required in `composer.json`
- Config exported to `config/sync`
- A Cloudways PHP application with its **Webroot** set to `public_html/web` (Application Settings → General)
- The **same PHP version** on the server, in your local environment and in the workflow. The example uses **PHP 8.4**, which Drupal recommends from 11.3 onwards.

## Quick setup

1. **Create a deploy key** (no passphrase):

   ```bash
   ssh-keygen -t ed25519 -C "github-actions-deploy" -f cloudways_deploy -N ""
   ```

2. **Add the public key to the application user, not the master user.** In Cloudways, open the application → **Access Details → Application Credentials**, make sure SSH is enabled, and add `cloudways_deploy.pub`.

   Master credentials can reach every application on the server, so a leaked key would expose all of them, staging and production included. Application credentials reach only one application, and files they upload belong to the user the site runs as.

3. **Test the key and find the application path:**

   ```bash
   ssh -i cloudways_deploy APP_USER@YOUR_SERVER_IP "pwd; ls"
   ```

   You should see `public_html`. Note its full path. For an application user it looks like `/home/1234567.cloudwaysapps.com/abcdefghij/public_html`, not `/home/master/applications/…`.

4. **Get the server's host key:**

   ```bash
   ssh-keyscan -H YOUR_SERVER_IP
   ```

5. **Create a `production` environment** in your GitHub repository (Settings → Environments) and add these secrets:

   | Secret | Value |
   |---|---|
   | `CLOUDWAYS_HOST` | Server public IP |
   | `CLOUDWAYS_USER` | Application user's username |
   | `CLOUDWAYS_PATH` | Full path to the application's `public_html`, from step 3 |
   | `CLOUDWAYS_SSH_KEY` | Contents of the private key `cloudways_deploy` |
   | `CLOUDWAYS_KNOWN_HOSTS` | Output of `ssh-keyscan` |

6. **Set `php-version`** in the workflow to your server's PHP version. Optionally pin it in `composer.json` with `config.platform.php` too.

7. **Put the settings files on the server.** Create `settings.cloudways.php` from the example, with your database details, hash salt and trusted hosts, and copy your `settings.php`. The workflow never writes to `web/sites/default/`, so update `settings.php` and `services.yml` on the server by hand when they change.

8. **Back up the application in Cloudways and do a dry run.** Add `--dry-run --itemize-changes` to the `rsync` command, comment out the `drush deploy` step, and run the workflow from the **Actions** tab. Lines starting with `*deleting` are files rsync would remove. Add an `--exclude` for anything that should stay, then remove `--dry-run` and turn `drush deploy` back on.

> ⚠️ `rsync --delete` makes the server match your repository. Anything on the server that isn't in Git and isn't excluded is deleted, for example a private files folder outside `web/` or a `.env` file. The dry run in step 8 shows these before anything is removed.

## Troubleshooting

| Error | Cause and fix |
|---|---|
| `Your lock file does not contain a compatible set of packages` | The workflow's `php-version` is older than the PHP your `composer.lock` was built on. Match it to the server and your local environment. |
| `failed to set times on "…": Operation not permitted` | You're using `rsync -a`, or deploying as the master user. Use the example's `-rltz --omit-dir-times` and the application user. |
| `mkstemp "…/web/sites/default/…" failed: Permission denied` | `web/sites/default/` is read-only. Keep the `--exclude='web/sites/default/'` line. |
| `Permission denied` in the backup step | `private_html/backups` belongs to another user, often from an earlier run as the master user. Rename it as the master user, and the next deploy recreates it. |
| Drupal can't write to `sites/default/files` | Files were uploaded by the wrong user. Use **Application Settings → Reset Permission** in Cloudways. |
| Changes not visible to logged-out visitors | Purge Varnish in the Cloudways dashboard, or use the [Purge](https://www.drupal.org/project/purge) module. |

## Licence

[MIT](LICENSE) © Jakub Mlynarczyk, [Droptimum Ltd](https://www.droptimum.co.uk)

Need help setting up Drupal deployments for your site or your agency's clients? [Get in touch](https://www.droptimum.co.uk/contact).
