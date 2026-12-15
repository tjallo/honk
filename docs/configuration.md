# Configuration

Settings are environment variables; `.env.example` (development) and `.env.selfhost.example` (self-hosting) list them with comments. The Honk-specific ones are read in `config/honk.php`.

| Variable | Default | Meaning |
| --- | --- | --- |
| `REGISTRATION_ENABLED` | `false` | Open sign-up. Off means only `honk:user` creates accounts. |
| `REQUIRE_TWO_FACTOR` | `true` | Everyone must set up two-factor authentication. Admins always must. |
| `TURNSTILE_SITE_KEY`, `TURNSTILE_SECRET` | empty | Cloudflare Turnstile on the register form. |
| `BLOCKED_EMAIL_DOMAINS` | empty | Comma separated email domains refused at sign-up. |
| `LIMIT_VEHICLES` | 20 | Vehicles per user. |
| `LIMIT_DOCUMENTS` | 500 | Documents per user. |
| `LIMIT_STORAGE_BYTES` | 1 GiB | Default storage per user. |
| `LIMIT_FILE_IMAGE_BYTES`, `_PDF_`, `_AUDIO_`, `_VIDEO_` | 25, 50, 50, 250 MB | Largest single file per kind. |
| `LIMIT_UPLOADS_PER_HOUR` | 60 | Uploads started per user per hour. |
| `LIMIT_REQUESTS_PER_MINUTE` | 240 | Requests per user (or IP) per minute. |
| `QUEUE_MAIL`, `QUEUE_UPLOADS` | `default` | Queue names; hosted instances use `mail` and `uploads`. |
| `CSP_MODE` | `report-only` | Set `enforce` to enforce the content security policy. |
| `HONK_REPOSITORY_URL` | `https://github.com/tjallo/honk` | Link target for "Report a problem" and "Source code" in the footer, settings and legal pages. Empty hides them. |
| `OPERATOR_NAME`, `OPERATOR_EMAIL`, `OPERATOR_ADDRESS` | empty | Shown on the legal pages; the email is also the Reply-To. |
| `DB_JOURNAL_MODE`, `DB_SYNCHRONOUS` | unset | SQLite tuning (`WAL`, `NORMAL`) for busy instances. |
| `AWS_BUCKET`, `AWS_ENDPOINT`, `AWS_PUBLIC_ENDPOINT`, `AWS_ACCESS_KEY_ID`, `AWS_SECRET_ACCESS_KEY` | | The file store: internal address, address browsers use, credentials. |

## Mail

Verification and password reset mails need a real mail server; the default `MAIL_MAILER=log` only writes them to the log. Any SMTP provider works. For Resend, use its SMTP endpoint, with the API key as the password (no extra package):

```
MAIL_MAILER=smtp
MAIL_HOST=smtp.resend.com
MAIL_PORT=465
MAIL_SCHEME=smtps
MAIL_USERNAME=resend
MAIL_PASSWORD=re_your_api_key
MAIL_FROM_ADDRESS=noreply@your-domain.example
```

Verify the sending domain with the provider first (SPF, DKIM, and a DMARC record), or the mails land in spam.
