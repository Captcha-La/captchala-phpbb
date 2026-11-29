<?php
/**
 * CaptchaLa extension for phpBB.
 *
 * @copyright (c) 2026 CaptchaLa <supply@captcha.la>
 * @license   GNU General Public License, version 2 (GPL-2.0-only)
 */

/**
 * @ignore
 */
if (!defined('IN_PHPBB'))
{
	exit;
}

/**
 * @ignore
 */
if (true === empty($lang) || false === is_array($lang))
{
	$lang = [];
}

$lang = array_merge($lang, [
	// Spambot Countermeasures dropdown label and explainer.
	'CAPTCHA_CAPTCHALA'         => 'CaptchaLa',
	'CAPTCHA_CAPTCHALA_EXPLAIN' => 'CAPTCHA from CaptchaLa for registration, login and posting. Get an App Key at <a href="https://dash.captcha.la/" rel="external nofollow noreferrer noopener" target="_blank"><strong>dash.captcha.la</strong></a>.',

	// Pre-flight checks (ext.php is_enableable).
	'CAPTCHA_CAPTCHALA_REQ_PHP'   => 'CaptchaLa requires PHP %1$s or later. This server runs %2$s.',
	'CAPTCHA_CAPTCHALA_REQ_PHPBB' => 'CaptchaLa requires phpBB %1$s or a later 3.3.x release. This board runs %2$s.',
	'CAPTCHA_CAPTCHALA_REQ_SDK'   => 'The bundled CaptchaLa PHP SDK (vendor/ directory) is missing. Upload the complete extension package.',

	// ACP — top-level module and tab.
	'ACP_CAPTCHALA_TITLE'         => 'CaptchaLa',
	'ACP_CAPTCHALA'               => 'CaptchaLa settings',
	'ACP_CAPTCHALA_SETTINGS'      => 'Settings',
	'ACP_CAPTCHALA_SETTINGS_EXPLAIN' => 'Configure your CaptchaLa App Key and App Secret. Once filled in, select "CaptchaLa" as the default CAPTCHA in <strong>General → Spambot Countermeasures</strong>.',

	// ACP — settings fields.
	'CAPTCHALA_APP_KEY'           => 'App Key',
	'CAPTCHALA_APP_KEY_EXPLAIN'   => 'Find this in your CaptchaLa dashboard. Required.',
	'CAPTCHALA_APP_SECRET'        => 'App Secret',
	'CAPTCHALA_APP_SECRET_EXPLAIN' => 'Server-side only. Never expose to the browser.',

	'CAPTCHALA_PRODUCT'           => 'Widget mode',
	'CAPTCHALA_PRODUCT_EXPLAIN'   => 'Choose how the CAPTCHA appears: bind (action button), popup, float, or embed.',
	'CAPTCHALA_PRODUCT_BIND'      => 'Bind to action button',
	'CAPTCHALA_PRODUCT_POPUP'     => 'Popup',
	'CAPTCHALA_PRODUCT_FLOAT'     => 'Floating',
	'CAPTCHALA_PRODUCT_EMBED'     => 'Embedded',

	'CAPTCHALA_LANG'              => 'Language',
	'CAPTCHALA_LANG_EXPLAIN'      => 'BCP-47 tag (e.g. ja, zh-CN) or "auto" to follow the visitor browser.',
	'CAPTCHALA_LANG_AUTO'         => 'Auto-detect from browser',
	'CAPTCHALA_LANG_EN'           => 'English',
	'CAPTCHALA_LANG_ZH_CN'        => 'Chinese (Simplified)',
	'CAPTCHALA_LANG_ZH_TW'        => 'Chinese (Traditional)',
	'CAPTCHALA_LANG_JA'           => 'Japanese',
	'CAPTCHALA_LANG_KO'           => 'Korean',
	'CAPTCHALA_LANG_VI'           => 'Vietnamese',
	'CAPTCHALA_LANG_MS'           => 'Malay',
	'CAPTCHALA_LANG_ID'           => 'Indonesian',

	'CAPTCHALA_SKIP_ADMINS'       => 'Skip CAPTCHA for administrators',
	'CAPTCHALA_SKIP_ADMINS_EXPLAIN' => 'Recommended on. Trusted admin users bypass the challenge.',

	// ACP — test connection.
	'CAPTCHALA_TEST_CONNECTION'   => 'Test connection',
	'CAPTCHALA_TEST_OK'           => 'Connection OK — your App Key and App Secret are valid.',
	'CAPTCHALA_TEST_FAIL'         => 'Connection failed: %s',
	'CAPTCHALA_TEST_GENERIC_FAIL' => 'unknown error from CaptchaLa API',
	'CAPTCHALA_NOT_CONFIGURED'    => 'CaptchaLa is not configured yet. Enter your App Key and App Secret first.',

	// User-facing widget / errors.
	'CAPTCHALA_NOT_AVAILABLE'     => 'In order to use CaptchaLa, you must create an account at <a href="https://dash.captcha.la/" rel="external nofollow noreferrer noopener" target="_blank">dash.captcha.la</a>.',
	'CAPTCHALA_INCORRECT'         => 'CAPTCHA verification failed. Please try again.',
	'CAPTCHALA_NOSCRIPT'          => 'Please enable JavaScript in your browser to load the challenge.',
	'CAPTCHALA_LOGIN_ERROR_ATTEMPTS' => 'You have exceeded the maximum number of login attempts allowed.<br>In addition to your username and password, CaptchaLa will be used to authenticate your session.',

	// User-facing error messages.
	'CAPTCHALA_EMPTY'                     => 'Please complete the CAPTCHA verification.',
	'CAPTCHALA_ERR_TOKEN_CONSUMED'        => 'This CAPTCHA verification was already used. Please verify again.',
	'CAPTCHALA_ERR_TOKEN_EXPIRED'         => 'The CAPTCHA verification expired. Please verify again.',
	'CAPTCHALA_ERR_MISMATCH'              => 'The CAPTCHA verification does not match this form. Please verify again.',
	'CAPTCHALA_ERR_REQUEST_FAILED'        => 'The CAPTCHA service could not be reached. Please try again shortly.',
	'CAPTCHALA_ERR_RATE_LIMIT'            => 'Too many CAPTCHA attempts. Please wait a moment and try again.',
	'CAPTCHALA_ERR_CONFIG'                => 'CAPTCHA is not configured correctly on this board. Please contact the board administrator.',

	// ACP form validation.
	'ACP_CAPTCHALA_TOGGLE_SECRET'         => 'Toggle %s',
	'ACP_CAPTCHALA_VALIDATE_INVALID_FIELDS' => 'Invalid values for fields: <samp>%s</samp>',

	// Log lines.
	'LOG_CAPTCHALA_ISSUE_FAILED'  => '<strong>CaptchaLa server-token issue failed</strong><br>» %s',

	// Branding footer.
	'CAPTCHALA_POWERED_BY'        => 'Protected by CaptchaLa',
]);
