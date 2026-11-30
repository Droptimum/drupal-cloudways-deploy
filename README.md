# Drupal → Cloudways deployment with GitHub Actions

A GitHub Actions workflow that deploys a Composer-based Drupal site to [Cloudways](https://www.cloudways.com/) on every push to `main`:

1. Runs `composer install --no-dev` on GitHub's runner, so a broken build never reaches the server.
2. Backs up the database on the server, into `private_html/backups`, outside the web root.
3. Uploads the code with `rsync`, keeping `sites/*/files` and your server-only settings.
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

## Quick setup

1. **Create a deploy key** (no passphrase):

   ```bash
   ssh-keygen -t ed25519 -C "github-actions-deploy" -f cloudways_deploy -N ""
   ```

   Add `cloudways_deploy.pub` in Cloudways under **Server Management → Master Credentials → SSH Public Keys**.

2. **Get the server's host key:**

   ```bash
   ssh-keyscan -H YOUR_SERVER_IP
   ```

3. **Create a `production` environment** in your GitHub repository (Settings → Environments) and add these secrets:

   | Secret | Value |
   |---|---|
   | `CLOUDWAYS_HOST` | Server public IP |
   | `CLOUDWAYS_USER` | Master SSH username |
   | `CLOUDWAYS_PATH` | `/home/master/applications/APP_FOLDER/public_html` |
   | `CLOUDWAYS_SSH_KEY` | Contents of the private key `cloudways_deploy` |
   | `CLOUDWAYS_KNOWN_HOSTS` | Output of `ssh-keyscan` |

4. **Set the PHP version** in the workflow (`php-version`) to match your server. Also pin it in `composer.json` with `config.platform.php`.

5. **Create `settings.cloudways.php` on the server** from the example, with your database details, hash salt and trusted hosts.

6. **Back up the application in Cloudways**, then run the workflow manually from the **Actions** tab (`workflow_dispatch`).

> ⚠️ `rsync --delete` makes the server match your repository. On the first run it removes anything in `public_html` that isn't in Git or excluded. Back up first.

## Troubleshooting

- **Drupal can't write to `sites/default/files`:** use **Application Settings → Reset Permission** in Cloudways.
- **Changes not visible to logged-out visitors:** purge Varnish in the Cloudways dashboard, or use the [Purge](https://www.drupal.org/project/purge) module.
- **Composer installs packages the server can't run:** set `config.platform.php` in `composer.json` to the server's PHP version.

## Licence

[MIT](LICENSE) © Jakub Mlynarczyk, [Droptimum Ltd](https://www.droptimum.co.uk)

Need help setting up Drupal deployments for your site or your agency's clients? [Get in touch](https://www.droptimum.co.uk/contact).
