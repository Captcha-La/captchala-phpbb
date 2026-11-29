<?php
/**
 * CaptchaLa extension for phpBB.
 *
 * @copyright (c) 2026 CaptchaLa <supply@captcha.la>
 * @license   GNU General Public License, version 2 (GPL-2.0-only)
 */

namespace captchala\captcha\event;

use phpbb\config\config;
use phpbb\language\language;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

/**
 * Cross-cutting event hooks.
 *
 * Currently:
 *  - core.user_setup       — load our language file in non-ACP requests
 *                            (the captcha plugin handles ACP itself).
 *  - core.page_header      — toggle the loader-preload flag in templates
 *                            so the head append only runs when our captcha
 *                            is the active one.
 *  - core.captcha_install_extra_data_before — hook documented by phpBB for
 *                            captcha plugins to inject extra setup data
 *                            (no-op for us; CaptchaLa is stateless on the
 *                            phpBB side).
 */
class listener implements EventSubscriberInterface
{
	/** @var config */
	protected $config;

	/** @var language */
	protected $language;

	/**
	 * @param config   $config
	 * @param language $language
	 */
	public function __construct(config $config, language $language)
	{
		$this->config = $config;
		$this->language = $language;
	}

	/**
	 * @return array<string,string>
	 */
	public static function getSubscribedEvents()
	{
		return [
			'core.user_setup'                          => 'on_user_setup',
			'core.page_header'                         => 'on_page_header',
			'core.captcha_install_extra_data_before'   => 'on_captcha_install_extra',
		];
	}

	/**
	 * @param \phpbb\event\data $event
	 *
	 * @return void
	 */
	public function on_user_setup($event)
	{
		$lang_set_ext = $event['lang_set_ext'];
		$lang_set_ext[] = [
			'ext_name' => 'captchala/captcha',
			'lang_set' => 'captcha_captchala',
		];
		$event['lang_set_ext'] = $lang_set_ext;
	}

	/**
	 * Set a template flag so `overall_header_head_append.html` only emits
	 * the loader preload when our captcha is the configured default.
	 *
	 * @return void
	 */
	public function on_page_header()
	{
		global $template;

		$active = (string) $this->config->offsetGet('captcha_plugin');
		if (false === ($template instanceof \phpbb\template\template))
		{
			return;
		}

		$template->assign_var('S_CAPTCHALA_PRELOAD', 'captchala.captcha.plugin' === $active);
	}

	/**
	 * No-op extension point for phpBB's captcha install-extra-data flow.
	 *
	 * @param \phpbb\event\data $event
	 *
	 * @return void
	 */
	public function on_captcha_install_extra($event)
	{
		// CaptchaLa is stateless on the board side — nothing to install.
	}
}
