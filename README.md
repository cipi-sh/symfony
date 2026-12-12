<div align="center">

<a href="https://cipi.sh">
  <picture>
    <source media="(prefers-color-scheme: dark)" srcset="https://cipi.sh/brand/cipi-logo-dark.svg">
    <img src="https://cipi.sh/brand/cipi-logo.svg" alt="Cipi" height="48">
  </picture>
</a>

# Cipi Blog · Symfony

**A small blog with an admin area, built on [Symfony 8.2](https://symfony.com) with Doctrine, deployed by [Cipi](https://cipi.sh) on your own Ubuntu VPS.**

Zero-downtime releases with Composer, the cache warmup and Doctrine migrations run beside the live release — MariaDB, Twig and a Tailwind stylesheet with the shadcn/ui look.

</div>

---

## The same blog, eight stacks

This repository is one of eight editions of the **same application**: the same pages, the same [shadcn/ui](https://ui.shadcn.com) look, the same demo posts and — where there is an admin area — the same admin account. Each is built on a different stack and deployed by [Cipi](https://cipi.sh) on a plain Ubuntu VPS.

| Edition | Stack | What it shows |
| --- | --- | --- |
| [laravel-php](https://github.com/cipi-sh/laravel-php) | Laravel · PHP-FPM | The classic: zero-downtime releases, queue, scheduler |
| [laravel-octane](https://github.com/cipi-sh/laravel-octane) | Laravel · Octane on FrankenPHP | An app kept in memory, with PHP-FPM as a safety net |
| [laravel-jit](https://github.com/cipi-sh/laravel-jit) | Laravel · PHP JIT | The JIT turned on for one app, with a CPU benchmark |
| [laravel-rust](https://github.com/cipi-sh/laravel-rust) | Laravel for Rust | A compiled binary, switched blue/green |
| [laravel-go](https://github.com/cipi-sh/laravel-go) | Laravel for Go | A compiled binary, switched blue/green |
| **[symfony](https://github.com/cipi-sh/symfony)** | **Symfony** | **Doctrine migrations, Messenger, zero-downtime releases** |
| [wordpress](https://github.com/cipi-sh/wordpress) | WordPress (Bedrock) | WordPress from Git, with the Cipi page cache |
| [node-ssr](https://github.com/cipi-sh/node-ssr) | Next.js (SSR) | A Node server, blue/green, with a seeder |

## What's inside

- **Public blog** — the home page with published posts (9 per page), and a page for each post at `/posts/{slug}`.
- **Admin area** at `/admin/posts` — sign in (Symfony Security: form login, CSRF, login throttling, remember me), see how many posts are published and how many are drafts, create, edit, publish, unpublish and delete posts. Drafts are never public.
- **The runtime on screen** — the footer of every page and the *Runtime* card of the admin say what is serving the request: Symfony and PHP versions, PHP-FPM, Doctrine, MariaDB.
- **The same look as the other editions** — the pages are Twig templates with the class names of the [shadcn/ui](https://ui.shadcn.com) components the React editions use, compiled by Tailwind CSS v4 into one stylesheet. No JavaScript framework.
- **Stack** — Symfony 8.2 on PHP 8.6, Doctrine ORM 3 and Migrations, Twig, the Validator, Monolog, MariaDB.
- **Health route** — `/up` answers `200` when the app and its database answer.
- **Tests** — functional tests in `tests/` (PHPUnit with the Symfony test client), run against MariaDB in CI.
- **Server settings in Git** — [`cipi.yml`](cipi.yml).
- **CI/CD** — [`.github/workflows/deploy.yml`](.github/workflows/deploy.yml): tests on every push and pull request, deploy to your Cipi server from `main`.

### The demo account

The seeder creates one admin user:

| Email | Password |
| --- | --- |
| `demo@cipi.sh` | `Demo[123]@_CiPi!!!` |

> [!CAUTION]
> This password is public: it is written in this README. On a server reachable from the internet, change it right after seeding (see [Change the demo password](#change-the-demo-password)), or the admin area is everybody's.

---

## Run it on your computer

### What you need

| Tool | Version |
| --- | --- |
| PHP | 8.6 or newer, with `pdo_mysql`, `intl`, `mbstring` |
| Composer | 2 |
| Node.js | 22 or newer (for the stylesheet only) |
| MariaDB | 10.11+ (or MySQL 8) |

### Step by step

```bash
# 1. Get the code
git clone https://github.com/cipi-sh/symfony.git cipi-blog
cd cipi-blog

# 2. Install
composer install
npm install && npm run build                 # the stylesheet: public/build/app.css

# 3. Point it at your database: .env.local overrides .env
echo 'DATABASE_URL="mysql://root:secret@127.0.0.1:3306/blog?serverVersion=10.11.2-MariaDB&charset=utf8mb4"' > .env.local
echo "APP_SECRET=$(php -r 'echo bin2hex(random_bytes(16));')" >> .env.local

# 4. Database, tables, demo data
php bin/console doctrine:database:create
php bin/console doctrine:migrations:migrate --no-interaction
php bin/console app:seed

# 5. Start
php -S 127.0.0.1:8000 -t public               # or: symfony serve
```

Open <http://127.0.0.1:8000> for the blog and <http://127.0.0.1:8000/login> for the admin. `npm run dev` rebuilds the stylesheet while you change the templates.

### Tests and useful commands

```bash
php bin/console doctrine:database:create --env=test          # once: blog_test
php bin/console doctrine:migrations:migrate --env=test -n
vendor/bin/phpunit                                            # the functional tests

php bin/console debug:router                                  # the routes
php bin/console app:user:password demo@cipi.sh                # set a new password (asks for it)
php bin/console lint:twig templates
```

---

## Deploy it with Cipi

This takes a fresh Ubuntu VPS to a live blog with HTTPS. Commands that start with `sudo cipi` run **on the server**, over SSH.

### 1. A server with Cipi

You need a fresh **Ubuntu 24.04 or 26.04** server (a real VM, not a container), ports 22, 80 and 443 open, and a domain whose `A` record points at it.

```bash
ssh root@your-server
wget -O - https://cipi.sh/setup.sh | bash
```

The install takes about ten minutes. From then on, connect as the `cipi` user and run every command with `sudo cipi …` ([installation guide](https://cipi.sh/docs/installation)).

### 2. Create the app

Point `blog.example.com` (your domain) at the server, then:

```bash
sudo cipi app create --symfony --user=blog --domain=blog.example.com \
    --repository=https://github.com/cipi-sh/symfony.git \
    --engine=mariadb --php=8.6 \
    --node-build='npm ci && npm run build'
```

| Flag | Why |
| --- | --- |
| `--symfony` | The *Symfony* app type: zero-downtime releases with Composer, cache warmup and Doctrine migrations |
| `--user=blog` | The app's name and its Linux user |
| `--domain` | The domain Nginx answers on; it becomes `DEFAULT_URI` |
| `--repository` | This repository. A public repository given by its `https://` address needs no deploy key. For your fork, use its SSH address (`git@github.com:you/symfony.git`) and add the deploy key Cipi prints (`sudo cipi deploy blog --key`) as a read-only key |
| `--engine=mariadb` | The database on MariaDB (the server's default anyway) |
| `--php=8.6` | The PHP the app runs on, the version `composer.json` asks for (8.6 or newer). Servers installed with Cipi 5.9.1 or later have it as their default; on an older one, `sudo cipi php install 8.6` first |
| `--node-build` | Builds `public/build/app.css` with Tailwind in every release |

Cipi creates the Linux user, a PHP-FPM pool, a MariaDB database, a Valkey instance and `~/shared/.env` — linked into every release as **`.env.local`** — with `APP_ENV=prod`, `APP_SECRET`, `DEFAULT_URI` and a `DATABASE_URL` that already names the server's version. The `.env` committed here keeps the defaults; the server's values win.

**Save the summary**: the database password is shown once.

### 3. Deploy

```bash
sudo cipi deploy blog
```

What happens, in a new folder `~/releases/N` while the live release keeps serving:

1. **Clone** the commit and link `.env.local`, `var/log` and `var/sessions` from `~/shared`.
2. **Composer** — `composer install --no-dev --optimize-autoloader`.
3. **Assets** — `npm ci && npm run build`: the stylesheet.
4. **Cache** — `cache:clear` for `prod`, warmed before the release serves a request.
5. **Migrations** — `doctrine:migrations:migrate`: the `users` and `posts` tables.
6. **Switch** — `current` points at the new release in one step.

If any step fails, nothing is switched: the old release is still live.

### 4. HTTPS

```bash
sudo cipi ssl install blog
```

### 5. Load the demo data

```bash
sudo cipi app run blog php bin/console app:seed
```

The command creates the demo account and the posts. It can run again at any time: it restores the demo posts, keeps the posts you added and leaves the account's password as it is.

Open `https://blog.example.com` — and `https://blog.example.com/login` to sign in.

### 6. Change the demo password

As the app's user, so the command can ask for the password without echoing it (`console` is Cipi's alias for `php ~/current/bin/console`):

```bash
sudo su - blog
console app:user:password demo@cipi.sh     # asks for the new password
exit
```

From a script: `sudo cipi app run blog php bin/console app:user:password demo@cipi.sh --password='…'`.

### 7. Server settings from `cipi.yml`

[`cipi.yml`](cipi.yml) keeps this app's server settings in Git: the PHP version (8.6) and settings of the app, how many releases to keep, a database snapshot before each deploy and the stylesheet build.

```bash
sudo cipi yml validate blog
sudo cipi yml plan blog      # shows what would change
sudo cipi yml apply blog     # applies it, all or nothing
sudo cipi yml auto blog on   # from now on, after every successful deploy
```

To have Cipi probe `/up` every five minutes and roll back an unhealthy release by itself, uncomment the `health:` block with your domain.

---

## Deploy from GitHub Actions

[`.github/workflows/deploy.yml`](.github/workflows/deploy.yml) runs the tests on every push and pull request, and deploys `main` to your Cipi server once they pass:

| Job | When | What |
| --- | --- | --- |
| **Symfony** | every push and pull request | `composer install`, the stylesheet build, `lint:container`, `lint:twig`, `lint:yaml`, the Doctrine mapping, migrations and `phpunit` against a MariaDB service |
| **Deploy with Cipi** | pushes to `main` (and *Run workflow*), after the tests | asks your server to deploy, checks the health URL, rolls back if the new release does not answer |

The deploy job is **skipped until you configure it**, so forks and pull requests stay green. The server still does the build: CI gives the order and waits for the result. The script it runs is [`.github/cipi-deploy.sh`](.github/cipi-deploy.sh).

### 1. Choose how CI reaches the server

| | API (recommended) | SSH |
| --- | --- | --- |
| The secret can | deploy, roll back, read the status — nothing else | run any `cipi` command as root |
| Server needs | the Cipi API installed on a domain of its own | port 22 open to GitHub's runners |
| Waits for the result | yes (polls the deploy job) | yes |

### 2a. Set it up with the API

On the server, once. The API is a separate app on its own domain: point `api.example.com` at the server first.

```bash
sudo cipi api api.example.com
```

Create a token that can only deploy:

```bash
sudo cipi api token create --name=github-blog --abilities=deploy-manage --expires=2027-12-31
```

The token is shown once. In GitHub, open the repository → **Settings → Secrets and variables → Actions**:

| Kind | Name | Value |
| --- | --- | --- |
| Secret | `CIPI_API_URL` | `https://api.example.com` |
| Secret | `CIPI_API_TOKEN` | the token |
| Variable | `CIPI_APP` | `blog` |
| Variable | `HEALTH_URL` | `https://blog.example.com/up` |

If the API is limited by IP (`sudo cipi api ip-whitelist`), remember that GitHub's hosted runners change address at every run.

### 2b. Or set it up with SSH

On your computer, make a key used only by CI and authorize it on the server:

```bash
ssh-keygen -t ed25519 -C "github-blog" -f ./ci_deploy -N ""
ssh cipi@your-server "sudo cipi ssh add '$(cat ./ci_deploy.pub)'"
ssh-keyscan -t ed25519 your-server        # → SERVER_KNOWN_HOSTS
```

| Kind | Name | Value |
| --- | --- | --- |
| Secret | `SERVER_HOST` | the server's IP or hostname |
| Secret | `SERVER_SSH_KEY` | the whole content of `./ci_deploy` |
| Secret | `SERVER_KNOWN_HOSTS` | the `ssh-keyscan` line (check its fingerprint against the server's) |
| Variable | `CIPI_DEPLOY_VIA` | `ssh` |
| Variable | `CIPI_APP` | `blog` |
| Variable | `HEALTH_URL` | `https://blog.example.com/up` |

Then delete `./ci_deploy` and `./ci_deploy.pub` from your computer.

### 3. Optional settings

| Variable | Default | Meaning |
| --- | --- | --- |
| `CIPI_DEPLOY_VIA` | `api` | `api` or `ssh` |
| `CIPI_DEPLOY_TIMEOUT` | `20` | Minutes to wait for the deploy over the API. |

The job runs in the GitHub **environment** `production`: under **Settings → Environments → production** you can require a reviewer before each deploy, or keep the secrets there instead of at repository level.

### 4. One trigger per app

Cipi also deploys on `git push` through its own webhook. With the pipeline in charge, turn that off, or every push deploys twice (and the second deploy hits the lock):

```bash
sudo cipi app webhook auto blog off
```

If you turn on `rollback_on_unhealthy` in `cipi.yml`, Cipi rolls back an unhealthy release by itself: the pipeline then turns red without a second rollback being needed.

### 5. Try it

Push a commit to `main` and open the **Actions** tab: *Symfony* run first, then *Deploy with Cipi*. On the server:

```bash
sudo cipi deploy blog --status     # running, queued or idle
sudo cipi deploy blog --audit      # who deployed what, from where
```

If you'd rather deploy on every push **without** tests, skip this section: the Cipi webhook does it ([auto-deploy](https://cipi.sh/docs/auto-deploy)).

---

## Everyday operations

```bash
sudo cipi app show blog               # everything about the app
sudo cipi app env blog                # edit ~/shared/.env (the release's .env.local)
sudo cipi deploy blog --rollback      # back to the previous release
sudo cipi app run blog php bin/console doctrine:migrations:status
sudo cipi app run blog php bin/console cache:clear
sudo cipi app run --commands blog     # the console commands worth a click
sudo cipi app logs blog --type=app    # var/log/prod.log
sudo cipi app logs blog --type=deploy
sudo cipi cache blog on               # Nginx page cache for anonymous visitors
```

Production logs go to `var/log/prod.log` (see `config/packages/monolog.yaml`), which Cipi keeps between releases: that is what `--type=app` reads.

To run [Messenger](https://symfony.com/doc/current/messenger.html) workers or the Scheduler later, Cipi has them too: `sudo cipi worker add blog --queue=async`, or `--worker` / `--scheduler` at create.

A rollback moves the code back, not the database: write migrations that the previous release can still run on.

## Where things are

```text
src/
├── Controller/BlogController.php         # home and post pages
├── Controller/SecurityController.php     # login form (the firewall does the rest)
├── Controller/Admin/PostController.php   # admin CRUD, CSRF-protected forms
├── Controller/HealthController.php       # /up
├── Command/SeedCommand.php               # app:seed — demo account and posts
├── Command/UserPasswordCommand.php       # app:user:password
├── Dto/PostInput.php                     # the post form, validated
├── Entity/{User,Post}.php                # Doctrine entities
├── Repository/PostRepository.php         # pages, stats, unique slugs
├── Blog/Stack.php                        # what the footer says about the runtime
└── Twig/BlogExtension.php                # post body format, reading time, stack()
templates/                                # Twig pages; _ui.html.twig holds the shadcn/ui class names
assets/styles/app.css                     # Tailwind v4 source, built to public/build/app.css
migrations/                               # Doctrine migrations
config/packages/security.yaml             # form login, throttling, remember me, logout
data/posts.json                           # the demo posts, the same in every edition
tests/                                    # functional tests
cipi.yml                                  # server settings
.github/workflows/deploy.yml              # CI/CD
```

## Troubleshooting

| Problem | Fix |
| --- | --- |
| The page has no styles | The stylesheet was not built: `sudo cipi app edit blog --node-build='npm ci && npm run build'` (or `node_build` in `cipi.yml`), then deploy |
| The deploy warns about `.env.local.php` | A compiled env file in Git wins over the server's `.env.local`: remove it from the repository |
| `An exception occurred in the driver: SQLSTATE[HY000] [1045]` | Check `DATABASE_URL` in `sudo cipi app env blog`; a new password: `sudo cipi db password blog` |
| `Invalid CSRF token` after a long pause | The session expired: reload the page and send the form again |
| Logs are empty | They are in `var/log/prod.log`: `sudo cipi app logs blog --type=app` |
| The CI deploy job is skipped | The variable `CIPI_APP` is missing, or the push is not on `main` |
| CI: `401` from the API | The token expired or lacks `deploy-manage`: `sudo cipi api token list` |

More: [Symfony on Cipi](https://cipi.sh/docs/symfony-apps) · [the step-by-step guide](https://cipi.sh/guides/deploy-symfony) · [CI pipelines](https://cipi.sh/docs/ci-pipelines).

## License

MIT. Configuration from the official [Symfony recipes](https://github.com/symfony/recipes) (MIT). [Cipi](https://cipi.sh) is free and open source under the MIT license — made in Italy by [Andrea Pollastri](https://web.ap.it).
