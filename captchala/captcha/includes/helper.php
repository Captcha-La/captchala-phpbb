<?php
/**
 * CaptchaLa extension for phpBB.
 *
 * @copyright (c) 2026 CaptchaLa <supply@captcha.la>
 * @license   GNU General Public License, version 2 (GPL-2.0-only)
 */

namespace captchala\captcha\includes;

use phpbb\language\language;

/**
 * ACP form validation helper. Mirrors Alfredo Ramos' hcaptcha helper —
 * a thin filter_var_array wrapper that aggregates field-level errors
 * into a single human-readable message.
 */
class helper
{
	/** @var language */
	protected $language;

	/**
	 * @param language $language
	 *
	 * @return void
	 */
	public function __construct(language $language)
	{
		$this->language = $language;
	}

	/**
	 * Validate form fields with given filters.
	 *
	 * @param array $fields  Pair of field name and value
	 * @param array $filters Filters that will be passed to filter_var_array()
	 * @param array $errors  Out-param: array of message errors
	 *
	 * @return bool
	 */
	public function validate(&$fields = [], &$filters = [], &$errors = [])
	{
		if (true === empty($fields) || true === empty($filters))
		{
			return false;
		}

		$data = filter_var_array($fields, $filters, false);

		$invalid = [];

		foreach ($data as $key => $value)
		{
			if (false === isset($value) || false === $value)
			{
				$invalid[] = $this->language->lang(strtoupper($key));
				unset($fields[$key]);
			}
		}

		if (false === empty($invalid))
		{
			$errors[]['message'] = $this->language->lang(
				'ACP_CAPTCHALA_VALIDATE_INVALID_FIELDS',
				implode($this->language->lang('COMMA_SEPARATOR'), $invalid)
			);
		}

		return empty($errors);
	}
}
