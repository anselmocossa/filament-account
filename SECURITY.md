# Security Policy

## Supported versions

| Version | Supported |
| ------- | --------- |
| 1.x     | Yes, fixes and security advisories |
| < 1.0   | No |

Fixes land on the latest minor release. Please upgrade before reporting something you found on an older version.

## Reporting a vulnerability

Please do not open a public issue, discussion or pull request for a security problem.

Report it in one of two ways:

1. **GitHub private vulnerability reporting (preferred):** open
   [a draft advisory](https://github.com/anselmocossa/filament-account/security/advisories/new).
   Only the maintainer sees it, the fix is prepared in a private fork, and you are credited on the published advisory.
2. **E-mail:** anselmokossa.apk@gmail.com, with `[filament-account]` in the subject.

Please include:

- the package version, plus the Filament, Laravel, PHP and database versions;
- what an attacker gains (signs in without the second step, reads or ends another person's sessions, uses a key
  beyond its permissions, makes the server call an internal address);
- the shortest steps that reproduce it, or a small proof of concept;
- the configuration that matters: which pages are on, trusted devices, SMS or WhatsApp codes, the API key cap,
  the webhook settings.

### What to expect

- **First reply:** within 5 working days.
- **Assessment and severity:** within 10 working days of that reply.
- **Fix:** a patch release for a confirmed high or critical issue as soon as it is ready, lower severities on the
  next minor release.
- **Credit:** your name on the advisory and in the changelog, unless you prefer to stay anonymous.

If you get no reply within 10 working days, please send the e-mail again; it is a single maintainer, not a team.

## Scope

This package handles how people sign in, the devices and keys that act for them, and the calls the server makes
on their behalf. The boundary is that each person reaches only their own account, and only what their role allows.

**In scope:**

- Signing in without the second step when it is on, other than from a device the person trusted; a trusted-device
  cookie that works for another person or after it was revoked.
- Reading, changing or ending another person's contacts, devices, sessions, keys, webhooks, activity or settings.
- A verification code (contact, SMS, WhatsApp, e-mail) that can be guessed, reused or used for another contact.
- An API key that gets more than `maxApiPermissionsUsing()` allows, works from an address outside its allow-list,
  or keeps working after it was revoked or expired.
- A webhook that reaches a private, loopback or reserved address, or a delivery whose signature can be forged.
- Changing the e-mail, the password, the two-step methods or the keys without the identity confirmation.
- The signed e-mail links ("It was not me", the data export) working for another person or after they expire.
- Stored XSS through names, contact labels, device names, key names, webhook descriptions or activity lines.

**Out of scope:**

- Layout, wording or translations.
- An administrator granting a role more API permissions or webhook events than you intended. That is the
  configuration working as written.
- The security of the SMS or WhatsApp provider behind `sendSmsUsing()` / `sendWhatsAppUsing()`.
- Findings against an unsupported version, or that depend on a deliberately insecure configuration of the host
  application (for example `APP_ENV=local` in production, which lets webhooks reach local addresses).
- Vulnerabilities in Filament, Laravel, Sanctum or Socialite themselves. Please report those upstream.

## Hardening in your own panel

Not vulnerabilities, but worth checking in production:

- Prefer the authenticator app; codes by SMS can be taken over with a SIM swap. The check-up says so to people.
- Cap API permissions by role with `maxApiPermissionsUsing()` and webhook events with `canReceiveWebhookUsing()`.
- Keep `account:prune` and `account:warn-expiring-keys` scheduled, so stale sessions and unused keys go away.
- Set `webhookSourceIps()` to the real egress addresses, so receivers can allow-list them.
- Run the queue worker with a timeout above `webhookTimeout()`.
