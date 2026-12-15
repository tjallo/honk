# Handling a data breach

A short checklist for the operator of a Honk instance. It follows the GDPR (articles 33 and 34); this is not legal advice. Keep it where you can find it when something goes wrong.

## What counts

Anything that exposes, loses or changes users' data without permission: a leaked database or backup, a compromised admin or server account, a storage bucket that is readable by anyone, a lost device with access. An outage on its own is not a breach.

## 1. Stop it

- Close registration (`REGISTRATION_ENABLED=false`) or put the site in maintenance mode (`php artisan down`) if that limits the damage.
- Revoke what leaked: rotate `APP_KEY` (this logs everyone out), database, storage, mail and Turnstile keys, and SSH keys. Suspend affected or abusive users in the admin area.
- Keep evidence: do not delete logs. The admin audit log shows admin actions.

## 2. Write it down

For every incident, including ones you decide not to report: when you noticed it, what data, roughly how many people, the cause, what you did, and why you did or did not report it. The GDPR requires you to document all breaches.

## 3. Decide whether to report

If the breach is likely to put people at risk, report it to the data protection authority **within 72 hours of finding out**. Leaked email addresses, password hashes, licence plates or uploaded files are a risk. Data that was already public probably is not. When unsure, report: late is worse than needless.

- Netherlands: Autoriteit Persoonsgegevens, the data breach reporting form (Meldloket datalekken).
- Elsewhere: your national authority.

## 4. Tell the people affected

If the risk is high, tell the affected users without undue delay, in plain language: what happened, which data, what they should do (for example change their password), and how to reach you. Send it from the instance's own mail address and mention it on the site if you can.

## 5. Afterwards

Fix the cause, add what you learned to the record, and tell your processors (mail, hosting, backup, bot check) if the leak came from them or involves them. Check that backups taken before the fix do not contain the problem. Add a note to `CHANGELOG.md` for security fixes once they are released.

Your processors must tell you about breaches on their side; their standard data processing terms normally say so. List them on your privacy page (Honk's default text names the bot check and mail provider).
