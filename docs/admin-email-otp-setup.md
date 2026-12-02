# Initial Admin Email OTP Setup

The first Admin account is created only after a one-time code is verified at the configured email address. The setup page is permanently locked after the first Admin exists.

## Required Render environment variables

Set these on the Render web service before requesting an OTP:

| Key | Value |
|---|---|
| `INITIAL_ADMIN_EMAIL` | `sexedubdfast@gmail.com` |
| `SMTP_HOST` | Your authenticated SMTP server hostname |
| `SMTP_PORT` | `587` for STARTTLS, or `465` for implicit TLS |
| `SMTP_USERNAME` | SMTP account username |
| `SMTP_PASSWORD` | SMTP password or provider-issued app password |
| `SMTP_ENCRYPTION` | `tls` for port 587, or `ssl` for port 465 |
| `MAIL_FROM_ADDRESS` | Verified sender address accepted by the SMTP provider |
| `MAIL_FROM_NAME` | `SexEdu` |

For Gmail SMTP, use `smtp.gmail.com`, port `587`, encryption `tls`, your Gmail address as the username, and a Google App Password as the SMTP password. A normal Gmail sign-in password is not appropriate. The sender address should be the authenticated Gmail address.

Never put SMTP passwords, app passwords, OTP values, or database URLs in GitHub or in chat. Add credentials only in Render → Environment.

## Database migration

For an existing Neon database, open the Neon SQL Editor and run the contents of `database/migrations/20261202_admin_setup_otp.sql` before opening `/admin/setup.php`. The same idempotent table definitions are also included in `database/schema.sql` for new installations.

## Security behaviour

- OTP is six digits, expires after 10 minutes, and is stored only as a password hash.
- At most five OTP verification attempts are allowed per issued code.
- OTP requests are rate-limited by email and IP.
- CSRF protection and a PostgreSQL advisory transaction lock protect first-admin creation.
- The initial email is fixed by `INITIAL_ADMIN_EMAIL`; the visitor cannot choose another address.
- SMTP must be configured; delivery failure does not fall back to an insecure method.
- Once an Admin exists, the setup endpoint returns 404.
