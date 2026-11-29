<?php
/**
 * CaptchaLa extension for phpBB.
 *
 * @copyright (c) 2026 CaptchaLa <supply@captcha.la>
 * @license   GNU General Public License, version 2 (GPL-2.0-only)
 */

namespace captchala\captcha;

use phpbb\extension\base;

/**
 * Extension lifecycle hooks. Registers/unregisters the CaptchaLa CAPTCHA
 * service in phpBB's `captcha_plugin` config so administrators can pick
 * "CaptchaLa" from the Spambot Countermeasures dropdown.
 */
class ext extends base
{
	/**
	 * The fully-qualified service name of the captcha plugin we register.
	 *
	 * Must match the service id declared in `config/services.yml`.
	 */
	public const SERVICE_NAME = 'captchala.captcha.plugin';

	/**
	 * Default phpBB built-in fallback when CaptchaLa is disabled.
	 */
	private const FALLBACK_SERVICE = 'core.captcha.plugins.gd';

	/**
	 * Minimum PHP version. The CaptchaLa SDK requires PHP 8.0+ even
	 * though phpBB 3.3 itself supports 7.4+.
	 */
	private const MIN_PHP = '8.0.0';

	/**
	 * Supported phpBB versions: 3.3.0 up to, not including, 4.0.0.
	 */
	private const MIN_PHPBB = '3.3.0';
	private const MAX_PHPBB = '4.0.0-dev';

	/**
	 * {@inheritdoc}
	 *
	 * Refuses activation if the host runs an unsupported PHP version
	 * or if the bundled CaptchaLa SDK is missing from the autoloader.
	 *
	 * @return bool|string
	 */
	public function is_enableable()
	{
		if (true !== version_compare(PHP_VERSION, self::MIN_PHP, '>='))
		{
			return $this->container->get('language')->lang(
				'CAPTCHA_CAPTCHALA_REQ_PHP',
				self::MIN_PHP,
				PHP_VERSION
			);
		}

		if (true !== phpbb_version_compare(PHPBB_VERSION, self::MIN_PHPBB, '>=')
			|| true !== phpbb_version_compare(PHPBB_VERSION, self::MAX_PHPBB, '<'))
		{
			return $this->container->get('language')->lang(
				'CAPTCHA_CAPTCHALA_REQ_PHPBB',
				self::MIN_PHPBB,
				PHPBB_VERSION
			);
		}

		// The extension's vendor/ autoloader is only registered by phpBB once
		// the extension is enabled, so load it here for the check.
		if (false === class_exists('\\Captchala\\Client') && is_file(__DIR__ . '/vendor/autoload.php'))
		{
			require_once __DIR__ . '/vendor/autoload.php';
		}

		if (false === class_exists('\\Captchala\\Client'))
		{
			return $this->container->get('language')->lang('CAPTCHA_CAPTCHALA_REQ_SDK');
		}

		return true;
	}

	/**
	 * {@inheritdoc}
	 */
	public function enable_step($old_state)
	{
		$parent_state = parent::enable_step($old_state);

		if (false === $parent_state)
		{
			$this->handle_captcha_plugin('enable');
		}

		return $parent_state;
	}

	/**
	 * {@inheritdoc}
	 */
	public function disable_step($old_state)
	{
		switch ($old_state)
		{
			case '':
				$state = $this->handle_captcha_plugin('disable');
				break;

			default:
				$state = parent::disable_step($old_state);
				break;
		}

		return $state;
	}

	/**
	 * {@inheritdoc}
	 */
	public function purge_step($old_state)
	{
		switch ($old_state)
		{
			case '':
				$state = $this->handle_captcha_plugin('purge');
				break;

			default:
				$state = parent::purge_step($old_state);
				break;
		}

		return $state;
	}

	/**
	 * Manage the `captcha_plugin` board config across enable / disable / purge.
	 *
	 * Mirrors the pattern used by phpBB-bundled hCaptcha and Alfredo Ramos'
	 * extension: remember the previous selection so disabling our
	 * extension restores the prior choice without bricking captchas.
	 *
	 * @param string $step
	 *
	 * @return bool|string
	 */
	private function handle_captcha_plugin($step = '')
	{
		if (true === empty($step))
		{
			return false;
		}

		$config = $this->container->get('config');
		$captchala_service = self::SERVICE_NAME;
		$fallback_service = self::FALLBACK_SERVICE;

		switch ($step)
		{
			case 'enable':
				$old_captcha = !empty($config->offsetGet('old_captcha_plugin')) ? $config->offsetGet('old_captcha_plugin') : $fallback_service;
				$current_captcha = $config->offsetGet('captcha_plugin');

				$config->set('old_captcha_plugin', $current_captcha);

				if ($old_captcha === $captchala_service)
				{
					$config->set('captcha_plugin', $captchala_service);
				}

				break;

			case 'disable':
				$old_captcha = !empty($config->offsetGet('old_captcha_plugin')) ? $config->offsetGet('old_captcha_plugin') : $fallback_service;
				$old_captcha = ($old_captcha !== $captchala_service) ? $old_captcha : $fallback_service;
				$current_captcha = $config->offsetGet('captcha_plugin');

				$config->set('old_captcha_plugin', $current_captcha);

				if ($current_captcha === $captchala_service)
				{
					$config->set('captcha_plugin', $old_captcha);
				}

				break;

			case 'purge':
				$config->delete('old_captcha_plugin');
				break;
		}

		return 'captchala_handled';
	}
}
