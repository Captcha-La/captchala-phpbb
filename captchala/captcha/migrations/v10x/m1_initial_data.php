<?php
/**
 * CaptchaLa extension for phpBB.
 *
 * @copyright (c) 2026 CaptchaLa <supply@captcha.la>
 * @license   GNU General Public License, version 2 (GPL-2.0-only)
 */

namespace captchala\captcha\migrations\v10x;

use phpbb\db\migration\migration;

/**
 * Initial board configuration for the CaptchaLa extension.
 *
 * Adds default values for app_key / app_secret / product / lang / skip_admins.
 * Settings are edited from ACP → Spambot countermeasures → CaptchaLa →
 * Configure.
 *
 * Reverted on extension purge: every config row added here is removed via
 * the inverse `config.remove` clauses in `revert_data()`.
 */
class m1_initial_data extends migration
{
	/**
	 * Skip running this migration if our config keys already exist.
	 *
	 * @return bool
	 */
	public function effectively_installed()
	{
		return isset($this->config['captchala_app_key']);
	}

	/**
	 * No dependencies — this is the v1 migration.
	 *
	 * @return string[]
	 */
	public static function depends_on()
	{
		return ['\\phpbb\\db\\migration\\data\\v330\\v330'];
	}

	/**
	 * @return array
	 */
	public function update_data()
	{
		return [
			['config.add', ['captchala_app_key', '']],
			['config.add', ['captchala_app_secret', '']],
			['config.add', ['captchala_product', 'bind']],
			['config.add', ['captchala_lang', 'auto']],
			['config.add', ['captchala_skip_admins', '1']],

		];
	}

	/**
	 * Inverse of update_data(): remove our config keys on purge.
	 *
	 * @return array
	 */
	public function revert_data()
	{
		return [
			['config.remove', ['captchala_app_key']],
			['config.remove', ['captchala_app_secret']],
			['config.remove', ['captchala_product']],
			['config.remove', ['captchala_lang']],
			['config.remove', ['captchala_skip_admins']],
		];
	}
}
