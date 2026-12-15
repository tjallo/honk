// Screenshots every page and every add/edit/delete dialog, on a full and an empty
// database: phone in dark mode, 1440p in light and dark. Dialogs are opened, never submitted.
//
//   ./vendor/bin/sail npm run build
//   ./vendor/bin/sail node scripts/screenshots.mjs
//
// "Full" is a throwaway copy of the local database (see scripts/pull-db.sh), so
// nothing here touches your own data. The result lands in screenshots/.
import { execFileSync, spawn } from 'node:child_process';
import { createHmac } from 'node:crypto';
import { copyFileSync, mkdtempSync, rmSync, writeFileSync } from 'node:fs';
import { tmpdir } from 'node:os';
import { join } from 'node:path';
import { chromium } from 'playwright';

process.chdir(join(import.meta.dirname, '..'));

const base = 'http://127.0.0.1:8099';
const email = 'demo@example.com';
const password = 'password';
const secret = 'JBSWY3DPEHPK3PXP';
const phone = { width: 390, height: 844 };
const wide = { width: 2560, height: 1440 };
const variants = {
    'mobile-dark': { viewport: phone, colorScheme: 'dark' },
    '1440p-light': { viewport: wide, colorScheme: 'light' },
    '1440p-dark': { viewport: wide, colorScheme: 'dark' },
};
const tabs = [
    'overview',
    'fuel',
    'maintenance',
    'odometer',
    'expenses',
    'recurring',
    'files',
];
const pages = [
    '/',
    '/vehicles',
    '/fill-up',
    '/documents',
    '/expenses',
    '/recurring',
    '/categories',
    '/notifications',
    '/settings/profile',
    '/settings/security',
    '/settings/notifications',
    '/settings/appearance',
    '/settings/fuel-grades',
];

function totp() {
    const alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
    const bits = secret.replace(/./g, (char) =>
        alphabet.indexOf(char).toString(2).padStart(5, '0'),
    );
    const key = Buffer.from(
        bits.match(/.{8}/g).map((byte) => parseInt(byte, 2)),
    );
    const counter = Buffer.alloc(8);
    counter.writeBigUInt64BE(BigInt(Math.floor(Date.now() / 30_000)));
    const hash = createHmac('sha1', key).update(counter).digest();
    const offset = hash.at(-1) & 0xf;
    const code = (hash.readUInt32BE(offset) & 0x7fffffff) % 1_000_000;

    return String(code).padStart(6, '0');
}

function prepareDatabase(path, state) {
    // The browser runs inside Sail, where Garage is not on localhost.
    const env = {
        ...process.env,
        DB_DATABASE: path,
        AWS_PUBLIC_ENDPOINT: 'http://garage:3900',
    };
    const artisan = (...args) =>
        execFileSync('php', ['artisan', ...args], { env, stdio: 'pipe' });

    if (state === 'full') {
        copyFileSync('database/database.sqlite', path);
    } else {
        writeFileSync(path, '');
    }

    artisan('migrate', '--force');
    artisan(
        'tinker',
        '--execute',
        `$user = App\\Models\\User::query()->first() ?? new App\\Models\\User(["name" => "Demo"]);
        $user->forceFill([
            "email" => "${email}",
            "password" => "${password}",
            "email_verified_at" => now(),
            "two_factor_secret" => encrypt("${secret}"),
            "two_factor_recovery_codes" => encrypt(json_encode(["local-recovery-code"])),
            "two_factor_confirmed_at" => now(),
        ])->save();`,
    );

    return env;
}

async function serve(env) {
    // A leftover server would answer with its own database.
    if (await fetch(`${base}/up`).catch(() => null)) {
        throw new Error('Something is already listening on port 8099.');
    }

    const server = spawn(
        'php',
        [
            '-S',
            '127.0.0.1:8099',
            '../vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php',
        ],
        {
            cwd: 'public',
            env: { ...env, PHP_CLI_SERVER_WORKERS: '4' },
            stdio: 'ignore',
            detached: true,
        },
    );

    for (let attempt = 0; attempt < 50; attempt++) {
        if (await fetch(`${base}/up`).catch(() => null)) {
            // The whole group, so the workers go too.
            return () => process.kill(-Number(server.pid));
        }

        await new Promise((resolve) => setTimeout(resolve, 100));
    }

    throw new Error('The server did not start.');
}

const problems = [];

async function run(browser, state, variant, session) {
    const directory = `screenshots/${state}/${variant}`;
    const { viewport, colorScheme } = variants[variant];
    const context = await browser.newContext({
        baseURL: base,
        viewport,
        colorScheme,
        reducedMotion: 'reduce',
    });
    const page = await context.newPage();
    page.setDefaultTimeout(10_000);
    let count = 0;

    page.on('pageerror', (error) =>
        problems.push(`${state}/${variant} ${page.url()}: ${error.message}`),
    );
    page.on('response', (response) => {
        if (response.status() >= 400) {
            problems.push(
                `${state}/${variant}: ${response.status()} ${response.url()}`,
            );
        }
    });

    const visit = async (path) => {
        await page.goto(path, { waitUntil: 'networkidle' });
    };
    const shoot = async (name) => {
        // A full-page shot does not scroll, so lazy images would stay blank.
        await page.evaluate(() =>
            Promise.all(
                [...document.images].map((image) => {
                    image.loading = 'eager';

                    return image.decode().catch(() => {});
                }),
            ),
        );
        const broken = await page.evaluate(() =>
            [...document.images]
                .filter((image) => image.naturalWidth === 0)
                .map((image) => image.alt || image.src),
        );

        for (const image of broken) {
            problems.push(`${state}/${variant} ${name}: broken image ${image}`);
        }

        // Not fullPage: that leaves fixed elements, like the bottom dock and the
        // backdrop of a dialog, halfway down the image. A page gets a window as
        // tall as itself; something open on top of it is shot as you would see it.
        const overlays = page
            .locator(
                '[role="dialog"], [role="menu"], [data-slot="popover-content"]',
            )
            .filter({ visible: true });
        const size = page.viewportSize();

        if (!(await overlays.count())) {
            const height = await page.evaluate(
                () => document.documentElement.scrollHeight,
            );
            await page.setViewportSize({
                width: size.width,
                height: Math.max(size.height, height),
            });
        }

        // Lets charts and dialog animations settle.
        await page.waitForTimeout(400);
        const number = String(++count).padStart(2, '0');
        const file = name.replace(/[^a-z0-9]+/gi, '-').replace(/^-|-$/g, '');
        await page.screenshot({
            path: `${directory}/${number}-${file || 'home'}.png`,
        });
        await page.setViewportSize(size);
    };

    const dialog = page.locator(
        '[role="dialog"]:not([data-slot="popover-content"])',
    );

    // Opens something on a fresh copy of the page, so nothing has to be closed.
    const open = async (path, name, trigger) => {
        await visit(path);
        await trigger().click();
        await page.waitForTimeout(400);

        // A tall dialog scrolls inside itself; grow the window to show all of it.
        if (await dialog.count()) {
            const height = await dialog.evaluate((node) => node.scrollHeight);
            await page.setViewportSize({
                width: viewport.width,
                height: Math.max(viewport.height, Math.ceil(height / 0.9) + 20),
            });
        }

        await shoot(name);
        await page.setViewportSize(viewport);
    };

    const visible = (role, name) =>
        page.getByRole(role, { name }).filter({ visible: true });

    // Expects `path` to be freshly loaded; reloads only after opening something.
    const dialogs = async (path, prefix) => {
        let dirty = false;
        const reset = async () => {
            if (dirty) {
                await visit(path);
                dirty = false;
            }
        };

        // The first of each kind: every row opens the same dialog.
        for (const kind of [
            /^(Add|New) /,
            /^\d+ files?$/,
            /^Edit /,
            /^Delete /,
            /^Mark done/,
            /^Set last done/,
        ]) {
            await reset();
            const button = visible('button', kind).first();

            if (await button.count()) {
                const label =
                    (await button.getAttribute('aria-label')) ??
                    (await button.innerText());
                await open(path, `${prefix} ${label}`, () =>
                    visible('button', kind).first(),
                );
                dirty = true;
            }
        }

        // Rows that hide edit and delete behind a ⋯ menu.
        for (const menu of [/^Actions for /, /^More actions for /]) {
            await reset();

            if (!(await visible('button', menu).count())) {
                continue;
            }

            await visible('button', menu).first().click();
            const popover = page.locator('[data-slot="popover-content"]');
            const items = await popover.getByRole('button').allInnerTexts();
            const list = String(menu).includes('More') ? 'interval' : 'record';
            await shoot(`${prefix} ${list} menu`);
            dirty = true;

            for (const item of items.map((text) => text.trim())) {
                await open(path, `${prefix} ${list} ${item}`, () => ({
                    click: async () => {
                        await visible('button', menu).first().click();
                        await popover
                            .getByRole('button', { name: item })
                            .click();
                    },
                }));
            }
        }
    };

    for (const path of [
        '/login',
        '/forgot-password',
        '/reset-password/example-token',
    ]) {
        await visit(path);
        await shoot(path.replace('/example-token', ''));
    }

    await visit('/login');
    await page.locator('input[name="email"]').fill(email);
    await page.locator('input[name="password"]').fill(password);
    await page.locator('[data-test="login-button"]').click();
    await page.waitForURL('**/two-factor-challenge');
    await shoot('two-factor-challenge');

    if (session) {
        await context.clearCookies();
        await context.addCookies(session.cookies);
    } else {
        await page.locator('#otp').pressSequentially(totp());
        await page.getByRole('button', { name: 'Continue' }).click();
        await page.waitForURL((url) => url.pathname === '/');
    }

    for (const path of pages) {
        await visit(path);

        if (page.url().includes('/user/confirm-password')) {
            await shoot('confirm-password');
            await page.locator('input[name="password"]').fill(password);
            await page.locator('[data-test="confirm-password-button"]').click();
            await page.waitForURL(`**${path}`);
            await page.waitForLoadState('networkidle');
        }

        await shoot(path);
        await dialogs(path, path);
    }

    await visit('/vehicles');
    const vehicles = await page
        .locator('a[href]')
        .evaluateAll((links) => [
            ...new Set(
                links
                    .map((link) => new URL(link.href).pathname)
                    .filter((path) => /^\/vehicles\/\d+$/.test(path)),
            ),
        ]);

    for (const vehicle of vehicles) {
        for (const tab of tabs) {
            const path = `${vehicle}?tab=${tab}`;
            await visit(path);
            await shoot(`${vehicle} ${tab}`);
            await dialogs(path, `${vehicle} ${tab}`);
        }

        const button = (name) => () => visible('button', name).first();
        const more = button(/^More actions$/);
        await open(vehicle, `${vehicle} edit`, button(/^Edit$/));
        await open(vehicle, `${vehicle} more actions`, more);

        for (const item of [/Mark as sold|Edit sale/, /^Delete$/]) {
            await open(vehicle, `${vehicle} ${item.source}`, () => ({
                click: async () => {
                    await more().click();
                    await visible('button', item).click();
                },
            }));
        }
    }

    console.log(`${state}/${variant}: ${count} screenshots`);
    const storage = await context.storageState();
    await context.close();

    return storage;
}

rmSync('screenshots', { recursive: true, force: true });
const temporary = mkdtempSync(join(tmpdir(), 'honk-screenshots-'));
const browser = await chromium.launch();

try {
    for (const state of ['full', 'empty']) {
        const env = prepareDatabase(join(temporary, `${state}.sqlite`), state);
        const stop = await serve(env);

        try {
            // Log in once: Fortify refuses a second use of the same TOTP code.
            let session;

            for (const variant of Object.keys(variants)) {
                const storage = await run(browser, state, variant, session);
                session ??= storage;
            }
        } finally {
            stop();
        }
    }
} finally {
    await browser.close();
    rmSync(temporary, { recursive: true, force: true });
}

if (problems.length) {
    console.log(`\nProblems seen:\n${[...new Set(problems)].join('\n')}`);
}
