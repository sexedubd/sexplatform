# Initial Admin Email OTP Setup

The first Admin account is created only after a one-time code is verified at the configured email address. The setup page is permanently locked after the first Admin exists.

## Required Render environment variables

Configure these on the Render web service:

| Key | Value |
|---|---|
| `INITIAL_ADMIN_EMAIL` | `sexedubdfast@gmail.com` |
| `RESEND_API_KEY` | API key created in the Resend dashboard |
| `RESEND_FROM_EMAIL` | Verified sender address, or `onboarding@resend.dev` for limited testing |
| `RESEND_FROM_NAME` | `SexEdu` |

Resend sends email over HTTPS to `https://api.resend.com/emails`, so the application does not need SMTP ports. Keep the API key secret and add it only in Render → Environment, never in GitHub or chat.

### Sender setup

1. Create/sign in to a Resend account at https://resend.com.
2. Create an API key in the Resend dashboard and copy it directly into Render as `RESEND_API_KEY`.
3. For production delivery, add and verify a domain you control in Resend, then set `RESEND_FROM_EMAIL` to an address on that verified domain.
4. For a limited initial test, Resend's `onboarding@resend.dev` sender may be used, but Resend restricts test sending to the account owner's verified email address. This is suitable only if the configured initial Admin recipient is that same verified address.

Remove the old `SMTP_HOST`, `SMTP_PORT`, `SMTP_USERNAME`, `SMTP_PASSWORD`, `SMTP_ENCRYPTION`, `MAIL_FROM_ADDRESS`, and `MAIL_FROM_NAME` variables after the Resend version is deployed. They are no longer used.

## Database migration

For an existing Neon database, open the Neon SQL Editor and run the contents of `database/migrations/20261202_admin_setup_otp.sql` before opening `/admin/setup.php`. The same idempotent table definitions are also included in `database/schema.sql` for new installations.

## Security behaviour

- OTP is six digits, expires after 10 minutes, and is stored only as a password hash.
- At most five OTP verification attempts are allowed per issued code.
- OTP requests are rate-limited by email and IP.
- CSRF protection and a PostgreSQL advisory transaction lock protect first-admin creation.
- The initial email is fixed by `INITIAL_ADMIN_EMAIL`; the visitor cannot choose another address.
- Email delivery uses the Resend HTTPS API; delivery failure does not fall back to SMTP or an insecure method.
- Once an Admin exists, the setup endpoint returns 404.
