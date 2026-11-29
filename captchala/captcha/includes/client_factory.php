<?php
/**
 * CaptchaLa extension for phpBB.
 *
 * @copyright (c) 2026 CaptchaLa <supply@captcha.la>
 * @license   GNU General Public License, version 2 (GPL-2.0-only)
 */

namespace captchala\captcha\includes;

use Captchala\Client;
use phpbb\config\config;

/**
 * Lazily constructs the CaptchaLa SDK Client from phpBB board config.
 *
 * Exposed as a service so the captcha plugin and any future event
 * listeners share one cached instance per request.
 */
class client_factory
{
	/** @var config */
	protected $config;

	/** @var Client|null */
	private $client = null;

	/**
	 * @param config $config
	 *
	 * @return void
	 */
	public function __construct(config $config)
	{
		$this->config = $config;
	}

	/**
	 * Returns a configured Captchala\Client, or null when the extension
	 * has not been configured yet (no app_key / app_secret).
	 *
	 * @return Client|null
	 */
	public function get(): ?Client
	{
		if (null !== $this->client)
		{
			return $this->client;
		}

		$app_key = (string) $this->config->offsetGet('captchala_app_key');
		$app_secret = (string) $this->config->offsetGet('captchala_app_secret');

		if ('' === $app_key || '' === $app_secret)
		{
			return null;
		}

		if (false === class_exists('\\Captchala\\Client'))
		{
			return null;
		}

		$this->client = new Client($app_key, $app_secret);

		return $this->client;
	}

	/**
	 * Convenience: configured app_key for use in browser-side widget tags.
	 *
	 * @return string
	 */
	public function get_app_key(): string
	{
		return (string) $this->config->offsetGet('captchala_app_key');
	}

	/**
	 * Convenience: configured product mode (popup|float|embed|bind).
	 *
	 * @return string
	 */
	public function get_product(): string
	{
		$value = (string) $this->config->offsetGet('captchala_product');

		return '' !== $value ? $value : 'bind';
	}

	/**
	 * Convenience: configured language tag (BCP-47 or 'auto').
	 *
	 * @return string
	 */
	public function get_lang(): string
	{
		$value = (string) $this->config->offsetGet('captchala_lang');

		return '' !== $value ? $value : 'auto';
	}
}
