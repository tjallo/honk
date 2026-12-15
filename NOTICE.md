# Third-party software

Honk is licensed under the GNU Affero General Public License v3.0 or later (see `LICENSE`).

It is built on the following, all under licences compatible with the AGPL:

- **Laravel** and the Laravel Svelte starter kit (MIT). Parts of the application skeleton and the sign-in, settings and layout code started from the starter kit.
- **Svelte**, **Inertia**, **Tailwind CSS**, **Vite** and **TypeScript** (MIT).
- **shadcn-svelte** components, copied into `resources/js/components/ui` (MIT).
- **Lucide** icons (ISC).
- **Spatie** laravel-data and laravel-typescript-transformer (MIT).
- **Garage** (AGPL-3.0) runs as a separate service for file storage; it is not part of this code.

Direct dependency licences as of the first public release (`composer licenses`, `npx license-checker --production --summary`):

| Ecosystem | Licences |
| --- | --- |
| Composer (production and development) | MIT 132, BSD-3-Clause 32, Apache-2.0 4, BSD-2-Clause 2, nette/* dual BSD-3-Clause or GPL |
| npm (production) | MIT 107, ISC 28, Apache-2.0 6, BSD-3-Clause 3, MPL-2.0 2, Unlicense 1, others 2 |

Re-run these commands when you add dependencies, and check that no licence conflicts with the AGPL.
