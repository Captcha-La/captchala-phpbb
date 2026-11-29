# CaptchaLa for phpBB

CAPTCHA for phpBB 3.3. Drop-in replacement for
your existing CAPTCHA, integrated as a native **Spambot
Countermeasures** plugin.

- Listing: <https://www.phpbb.com/customise/db/extension/captchala/>
- Dashboard: <https://dash.captcha.la/>
- Support: <supply@captcha.la>

## Requirements

- phpBB **3.3.x** (3.3.0 or later; 4.0 is not supported yet)
- PHP **8.0** or later (the bundled CaptchaLa SDK requires 8.0+)
- A free CaptchaLa account at <https://dash.captcha.la/>

## Install

1. Download the latest release ZIP from the
   [phpBB Customise database](https://www.phpbb.com/customise/db/extension/captchala/)
   (or the GitHub Releases page).
2. Extract into `ext/captchala/captcha/` inside your phpBB board.
3. Sign in to the **ACP → Customise → Manage extensions**.
4. Find **CaptchaLa** in the *Disabled extensions* list and click **Enable**.
5. Go to **ACP → General → Spambot countermeasures**, select **CaptchaLa**
   under *Installed plugins* and click **Configure**. Paste your **App Key**
   and **App Secret** from <https://dash.captcha.la/>, click *Submit*, then
   *Test connection* to confirm your credentials.
6. Back on **Spambot countermeasures**, select **CaptchaLa** and submit to
   make it the board's CAPTCHA.

That's it — the registration form, login retry confirmation, and
posting flood-control prompts now use CaptchaLa.

## What is protected

| phpBB confirm type | CaptchaLa action |
| --- | --- |
| `CONFIRM_REG` (registration) | `forum_register` |
| `CONFIRM_LOGIN` (failed-login retry) | `login` |
| `CONFIRM_POST` (post flood / first-post) | `forum_post` |
| `CONFIRM_PASS` (lost password) | `lost_password` |
| anything else | `generic_form` |

## Uninstall

Disabling the extension in *Manage extensions* automatically restores the
previously-active CAPTCHA plugin (or falls back to phpBB's bundled GD
captcha). Purging removes all configuration rows added by the extension.

## License

GPL-2.0-only. See [`license.txt`](license.txt).
