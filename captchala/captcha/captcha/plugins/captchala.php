<?php
/**
 * CaptchaLa extension for phpBB.
 *
 * @copyright (c) 2026 CaptchaLa <supply@captcha.la>
 * @license   GNU General Public License, version 2 (GPL-2.0-only)
 */

namespace captchala\captcha\captcha\plugins;

use Captchala\Cms\Action as CaptchalaAction;
use Captchala\Cms\Widget as CaptchalaWidget;
use captchala\captcha\includes\client_factory;
use captchala\captcha\includes\helper;
use phpbb\captcha\plugins\captcha_abstract;
use phpbb\config\config;
use phpbb\language\language;
use phpbb\log\log_interface;
use phpbb\request\request;
use phpbb\template\template;
use phpbb\user;

/**
 * CaptchaLa CAPTCHA plugin for phpBB Spambot Countermeasures.
 *
 * Implements `\phpbb\captcha\plugins\plugin_interface` via captcha_abstract.
 * Lifecycle:
 *   init($type)          → map phpBB CONFIRM_* constant to a CaptchaLa action,
 *                          issue an `sct_` server token via the SDK
 *   get_template()       → render the widget div + loader script via Cms\Widget
 *   validate()           → pull `captchala_token` from POST, call Client::validate()
 *
 * `$type` is one of phpBB's CONFIRM_LOGIN / CONFIRM_REGISTER / CONFIRM_POST
 * constants (defined in phpbb/captcha/plugins/captcha_abstract.php).
 */
class captchala extends captcha_abstract
{
	/** @var config */
	protected $config;

	/** @var user */
	protected $user;

	/** @var request */
	protected $request;

	/** @var template */
	protected $template;

	/** @var language */
	protected $language;

	/** @var log_interface */
	protected $log;

	/** @var helper */
	protected $helper;

	/** @var client_factory */
	protected $client_factory;

	/** @var string */
	protected $root_path;

	/** @var string */
	protected $php_ext;

	/**
	 * The CaptchaLa server token (`sct_...`) issued during init().
	 * Re-used by get_template() / get_demo_template().
	 *
	 * @var string
	 */
	private $server_token = '';

	/**
	 * The CaptchaLa action ID for the current $type.
	 *
	 * @var string
	 */
	private $action = CaptchalaAction::GENERIC_FORM;

	/**
	 * Allowed values for select-style ACP fields.
	 *
	 * @var array
	 */
	protected $supported_values = [
		'product' => ['bind', 'popup', 'float', 'embed'],
		'lang'    => ['auto', 'en', 'zh-CN', 'zh-TW', 'ja', 'ko', 'vi', 'ms', 'id'],
	];

	/**
	 * @param config         $config
	 * @param user           $user
	 * @param request        $request
	 * @param template       $template
	 * @param language       $language
	 * @param log_interface  $log
	 * @param helper         $helper
	 * @param client_factory $client_factory
	 * @param string         $root_path
	 * @param string         $php_ext
	 */
	public function __construct(config $config, user $user, request $request, template $template, language $language, log_interface $log, helper $helper, client_factory $client_factory, $root_path, $php_ext)
	{
		$this->config = $config;
		$this->user = $user;
		$this->request = $request;
		$this->template = $template;
		$this->language = $language;
		$this->log = $log;
		$this->helper = $helper;
		$this->client_factory = $client_factory;
		$this->root_path = $root_path;
		$this->php_ext = $php_ext;
	}

	/**
	 * {@inheritdoc}
	 *
	 * Maps the phpBB confirm-type constant to a CaptchaLa action and pre-issues
	 * an sct_ server token for the rendered widget.
	 */
	public function init($type)
	{
		parent::init($type);

		$this->language->add_lang('captcha_captchala', 'captchala/captcha');

		$this->action = $this->map_action_for_type((int) $type);

		// Optional bypass for board administrators.
		global $auth;
		if ('1' === (string) $this->config->offsetGet('captchala_skip_admins')
			&& is_object($auth) && $auth->acl_get('a_'))
		{
			$this->solved = true;
			$this->confirm_code = $this->code;
			return;
		}

		$this->server_token = $this->issue_server_token($this->action);
	}

	/**
	 * Map phpBB's CONFIRM_* type constants to a CaptchaLa Action.
	 *
	 * phpBB defines (in phpbb/captcha/plugins/captcha_abstract.php):
	 *   CONFIRM_REG     = 1
	 *   CONFIRM_LOGIN   = 2
	 *   CONFIRM_POST    = 3
	 *   CONFIRM_REPORT  = 4
	 *   CONFIRM_MODERATE= 5
	 *   CONFIRM_PASS    = 6 (lost password)
	 *
	 * @param int $type
	 *
	 * @return string
	 */
	private function map_action_for_type($type)
	{
		// Use class constants where available, fall back to integer literals
		// since not every phpBB build exposes the same set.
		if (true === defined('CONFIRM_LOGIN') && CONFIRM_LOGIN === $type)
		{
			return CaptchalaAction::LOGIN;
		}

		if (true === defined('CONFIRM_REG') && CONFIRM_REG === $type)
		{
			return CaptchalaAction::FORUM_REGISTER;
		}

		if (true === defined('CONFIRM_POST') && CONFIRM_POST === $type)
		{
			return CaptchalaAction::FORUM_POST;
		}

		if (true === defined('CONFIRM_PASS') && CONFIRM_PASS === $type)
		{
			return CaptchalaAction::LOST_PASSWORD;
		}

		return CaptchalaAction::GENERIC_FORM;
	}

	/**
	 * Issue a server-side challenge token via the CaptchaLa SDK.
	 *
	 * Returns an empty string if the SDK is unconfigured or the call fails;
	 * the rendered widget will still degrade gracefully (the loader script
	 * detects the missing token and shows an inline error).
	 *
	 * @param string $action
	 *
	 * @return string
	 */
	private function issue_server_token($action)
	{
		$client = $this->client_factory->get();

		if (null === $client)
		{
			return '';
		}

		try
		{
			// Not bound to the visitor IP: behind a proxy or private relay the
			// address seen here can differ from the one the browser uses.
			$result = $client->issueServerToken($action, null, 900, null, null);
		}
		catch (\Throwable $ex)
		{
			$this->log->add(
				'critical',
				$this->user->data['user_id'] ?? ANONYMOUS,
				$this->user->ip,
				'LOG_CAPTCHALA_ISSUE_FAILED',
				false,
				[$ex->getMessage()]
			);
			return '';
		}

		if (false === is_object($result) || false === $result->isOk())
		{
			return '';
		}

		$token = (string) $result->getToken();

		return $token;
	}

	/**
	 * No-op. CaptchaLa's challenge runs entirely in the browser SDK; phpBB
	 * does not need a server-rendered image generator.
	 *
	 * @return void
	 */
	public function execute()
	{
	}

	/**
	 * No-op. See execute().
	 *
	 * @return void
	 */
	public function execute_demo()
	{
	}

	/**
	 * @throws \Exception
	 *
	 * @return void
	 */
	public function get_generator_class()
	{
		throw new \Exception('No generator class given.');
	}

	/**
	 * {@inheritdoc}
	 *
	 * Available iff app_key and app_secret have both been configured.
	 */
	public function is_available()
	{
		$this->language->add_lang('captcha_captchala', 'captchala/captcha');

		$app_key = (string) $this->config->offsetGet('captchala_app_key');
		$app_secret = (string) $this->config->offsetGet('captchala_app_secret');

		return '' !== $app_key && '' !== $app_secret;
	}

	/**
	 * {@inheritdoc}
	 */
	public function has_config()
	{
		return true;
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_name()
	{
		return 'CAPTCHA_CAPTCHALA';
	}

	/**
	 * {@inheritdoc}
	 *
	 * Filename of the styles/all template that renders the widget.
	 */
	public function get_template_filename()
	{
		return '@captchala_captcha/captcha_captchala.html';
	}

	/**
	 * Convenience for tooling that prefers an explicit accessor.
	 *
	 * @return array
	 */
	public function get_template_vars()
	{
		return [
			'CAPTCHALA_HTML'           => $this->render_widget_html(),
			'S_CAPTCHALA_AVAILABLE'    => $this->is_available(),
		];
	}

	/**
	 * {@inheritdoc}
	 */
	public function acp_page($id, $module)
	{
		$this->language->add_lang('captcha_captchala', 'captchala/captcha');

		$module->tpl_name = '@captchala_captcha/captchala_acp_settings';
		$module->page_title = 'ACP_VC_SETTINGS';

		$form_key = 'acp_captcha_captchala';
		add_form_key($form_key);

		$errors = [];

		$filters = [
			'captchala_app_key'      => FILTER_DEFAULT,
			'captchala_app_secret'   => FILTER_DEFAULT,
			'captchala_product'      => [
				'filter'  => FILTER_VALIDATE_REGEXP,
				'options' => ['regexp' => '#^(?:' . implode('|', $this->supported_values['product']) . ')$#'],
			],
			'captchala_lang'         => [
				'filter'  => FILTER_VALIDATE_REGEXP,
				'options' => ['regexp' => '#^(?:' . implode('|', $this->supported_values['lang']) . ')$#'],
			],
			'captchala_skip_admins'  => [
				'filter'  => FILTER_VALIDATE_REGEXP,
				'options' => ['regexp' => '#^[01]$#'],
			],
		];

		if (true === $this->request->is_set_post('submit'))
		{
			if (false === check_form_key($form_key))
			{
				trigger_error($this->language->lang('FORM_INVALID') . adm_back_link($module->u_action), E_USER_WARNING);
			}

			$fields = [
				'captchala_app_key'     => $this->request->variable('captchala_app_key', ''),
				'captchala_app_secret'  => $this->request->variable('captchala_app_secret', ''),
				'captchala_product'     => $this->request->variable('captchala_product', $this->supported_values['product'][0]),
				'captchala_lang'        => $this->request->variable('captchala_lang', $this->supported_values['lang'][0]),
				'captchala_skip_admins' => (string) $this->request->variable('captchala_skip_admins', 1),
			];

			if (true === $this->helper->validate($fields, $filters, $errors))
			{
				foreach ($fields as $key => $value)
				{
					$this->config->set($key, $value);
				}

				$this->log->add('admin', $this->user->data['user_id'], $this->user->ip, 'LOG_CONFIG_VISUAL');
				trigger_error($this->language->lang('CONFIG_UPDATED') . adm_back_link($module->u_action));
			}
		}

		// Test connection action.
		if (true === $this->request->is_set_post('test_connection'))
		{
			$this->run_test_connection();
		}

		$this->template->assign_vars([
			'U_ACTION'                  => $module->u_action,

			'CAPTCHALA_APP_KEY'         => $this->config->offsetGet('captchala_app_key'),
			'CAPTCHALA_APP_SECRET'      => $this->config->offsetGet('captchala_app_secret'),
			'CAPTCHALA_PRODUCT'         => $this->config->offsetGet('captchala_product'),
			'CAPTCHALA_LANG'            => $this->config->offsetGet('captchala_lang'),
			'CAPTCHALA_SKIP_ADMINS'     => (bool) $this->config->offsetGet('captchala_skip_admins'),

			'CAPTCHA_NAME'              => $this->get_service_name(),
			'CAPTCHA_PREVIEW'           => $this->get_demo_template($id),

			'S_CAPTCHALA_SETTINGS'      => true,
		]);

		foreach ($this->supported_values as $key => $values)
		{
			$block_var = sprintf('CAPTCHALA_%s_LIST', strtoupper($key));
			$current = (string) $this->config->offsetGet(sprintf('captchala_%s', $key));

			foreach ($values as $val)
			{
				$this->template->assign_block_vars($block_var, [
					'KEY'     => $val,
					'NAME'    => $this->language->lang(sprintf('CAPTCHALA_%1$s_%2$s', strtoupper($key), strtoupper(str_replace('-', '_', $val)))),
					'ENABLED' => $current === $val,
				]);
			}
		}

		foreach ($errors as $error)
		{
			$this->template->assign_block_vars('VALIDATION_ERRORS', [
				'MESSAGE' => $error['message'],
			]);
		}
	}

	/**
	 * Issue a throwaway server token to confirm the configured key/secret
	 * pair are accepted by the CaptchaLa API. Surfaces the result via a
	 * trigger_error dialog so the admin sees it without reloading.
	 *
	 * @return void
	 */
	private function run_test_connection()
	{
		$client = $this->client_factory->get();

		if (null === $client)
		{
			trigger_error(
				$this->language->lang('CAPTCHALA_TEST_FAIL', $this->language->lang('CAPTCHALA_NOT_CONFIGURED')),
				E_USER_WARNING
			);
			return;
		}

		$result = null;

		try
		{
			$result = $client->issueServerToken(CaptchalaAction::LOGIN, null, 60, 1, null);
		}
		catch (\Throwable $ex)
		{
			trigger_error(
				$this->language->lang('CAPTCHALA_TEST_FAIL', $ex->getMessage()),
				E_USER_WARNING
			);
			return;
		}

		if (false === is_object($result) || false === $result->isOk())
		{
			$reason = (true === is_object($result) && null !== $result->getError())
				? (string) $result->getError()
				: $this->language->lang('CAPTCHALA_TEST_GENERIC_FAIL');

			trigger_error(
				$this->language->lang('CAPTCHALA_TEST_FAIL', $reason),
				E_USER_WARNING
			);
			return;
		}

		trigger_error($this->language->lang('CAPTCHALA_TEST_OK'));
	}

	/**
	 * {@inheritdoc}
	 *
	 * Returns the styles/all template path. Variables consumed by it are
	 * pre-assigned by render_widget_html() below.
	 */
	public function get_template()
	{
		if (true === $this->is_solved())
		{
			return false;
		}

		$contact = phpbb_get_board_contact_link($this->config, $this->root_path, $this->php_ext);
		$explain = $this->type !== CONFIRM_POST ? 'CONFIRM_EXPLAIN' : 'POST_CONFIRM_EXPLAIN';

		$this->template->assign_vars([
			'CONFIRM_EXPLAIN'        => $this->language->lang($explain, '<a href="' . $contact . '">', '</a>'),
			'CAPTCHALA_HTML'         => $this->render_widget_html(),
			'S_CAPTCHALA_AVAILABLE'  => $this->is_available() && '' !== $this->server_token,
			'S_CONFIRM_CODE'         => true,
			'S_TYPE'                 => $this->type,
		]);

		return $this->get_template_filename();
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_demo_template($id)
	{
		$this->template->assign_vars([
			'CAPTCHALA_HTML'         => $this->render_widget_html(true),
			'S_CAPTCHALA_AVAILABLE'  => $this->is_available(),
		]);

		return '@captchala_captcha/captchala_acp_demo.html';
	}

	/**
	 * Build the markup that goes into the form. Delegates to
	 * Captchala\Cms\Widget for the canonical shape so we don't drift from
	 * the other CMS plugins.
	 *
	 * @param bool $is_demo If true, request a fresh token for ACP preview.
	 *
	 * @return string
	 */
	private function render_widget_html($is_demo = false)
	{
		if (false === $this->is_available())
		{
			return '';
		}

		$app_key = $this->client_factory->get_app_key();
		$token = $this->server_token;

		if (true === $is_demo)
		{
			$token = $this->issue_server_token(CaptchalaAction::GENERIC_FORM);
		}

		if ('' === $token)
		{
			return '';
		}

		$product = $this->client_factory->get_product();
		$opts = [
			'product' => in_array($product, $this->supported_values['product'], true) ? $product : 'bind',
			'lang'    => $this->client_factory->get_lang(),
		];

		if ('bind' === $opts['product'] && false === $is_demo)
		{
			$bind_to = $this->bind_selector_for_type((int) $this->type);
			if ('' !== $bind_to)
			{
				$opts['bind_to'] = $bind_to;
			}
		}

		try
		{
			$html = CaptchalaWidget::renderHtml($app_key, $token, $this->action, $opts);
			if ('bind' === $opts['product'])
			{
				// In bind mode the challenge opens from the submit button and
				// nothing is mounted in the div, so drop the attribute that
				// makes the loader draw a placeholder bar there.
				$html = str_replace(' data-captchala ', ' ', $html);
				$html .= $this->submitter_script();
			}
			return $html;
		}
		catch (\InvalidArgumentException $ex)
		{
			return '';
		}
	}

	/**
	 * The submit button the challenge opens from, per form type.
	 *
	 * phpBB forms carry several submit buttons (posting: preview and submit;
	 * registration: reset and submit). The widget would otherwise take the
	 * first one in the form, so point it at the button that sends the form.
	 * The button names are fixed by phpBB itself, so they hold for every
	 * style.
	 *
	 * @param int $type
	 *
	 * @return string CSS selector, or '' to let the widget pick.
	 */
	private function bind_selector_for_type($type)
	{
		$names = [];
		if (defined('CONFIRM_LOGIN'))
		{
			$names[CONFIRM_LOGIN] = 'login';
		}
		if (defined('CONFIRM_REG'))
		{
			$names[CONFIRM_REG] = 'submit';
		}
		if (defined('CONFIRM_POST'))
		{
			$names[CONFIRM_POST] = 'post';
		}
		if (defined('CONFIRM_REPORT'))
		{
			$names[CONFIRM_REPORT] = 'submit';
		}

		return isset($names[$type]) ? '[type=submit][name=' . $names[$type] . ']' : '';
	}

	/**
	 * In bind mode the widget submits the form programmatically after a
	 * successful check, which leaves out the clicked submit button. phpBB
	 * only acts when that button's name is posted (`login`, `submit`,
	 * `post`), so carry it in a hidden field.
	 *
	 * @return string
	 */
	private function submitter_script()
	{
		return '<script>(function(){'
			. 'document.addEventListener("captchala:success",function(ev){'
			. 'var el=ev.target;if(!el||!el.closest){return;}'
			. 'var form=el.closest("form");if(!form){return;}'
			. 'if(form.querySelector("input[data-captchala-submitter]")){return;}'
			. 'var sel=el.getAttribute("data-bind-to");'
			. 'var btn=sel?document.querySelector(sel):(form.querySelector("[type=submit]"));'
			. 'if(!btn){return;}if(!btn.name){return;}'
			. 'var h=document.createElement("input");h.type="hidden";h.name=btn.name;h.value=btn.value||"";'
			. 'h.setAttribute("data-captchala-submitter","1");form.appendChild(h);'
			. '});'
			. '})();</script>';
	}

	/**
	 * {@inheritdoc}
	 *
	 * Pulls `captchala_token` from the POST body and validates it with the
	 * CaptchaLa SDK. On success, marks the captcha solved; on failure,
	 * returns a translated error message.
	 *
	 * @return bool|string
	 */
	public function validate()
	{
		if (false === parent::validate())
		{
			return false;
		}

		$token = trim($this->request->variable('captchala_token', '', true));

		if ('' === $token)
		{
			return $this->language->lang('CAPTCHALA_EMPTY');
		}

		$client = $this->client_factory->get();

		if (null === $client)
		{
			return $this->language->lang('CAPTCHALA_NOT_CONFIGURED');
		}

		try
		{
			// The visitor IP is not sent: behind a proxy or CDN the address
			// seen here can differ from the one the browser used.
			$result = $client->validate($token, false, null);
		}
		catch (\Throwable $ex)
		{
			return $this->error_message('request_failed');
		}

		if (false === is_object($result) || false === $result->isValid())
		{
			return $this->error_message(is_object($result) ? $result->getError() : null);
		}

		// The token must have been issued for this kind of form. (The public
		// test keys answer with the action "test".)
		$solved_for = (string) $result->getAction();
		$is_test_key = 0 === strpos($this->client_factory->get_app_key(), 'test_');
		if ('' !== $solved_for && $solved_for !== $this->action && !$is_test_key)
		{
			return $this->error_message('action_mismatch');
		}

		$this->solved = true;
		// Lets later steps of the same form (e.g. post preview) pass the
		// core confirm-code check without a new challenge.
		$this->confirm_code = $this->code;

		return false;
	}

	/**
	 * Translated, user-facing message for an API error code. Raw codes are
	 * never shown to visitors.
	 *
	 * @param string|null $code
	 *
	 * @return string
	 */
	private function error_message($code)
	{
		switch ((string) $code)
		{
			case 'token_expired':
				return $this->language->lang('CAPTCHALA_ERR_TOKEN_EXPIRED');
			case 'token_consumed':
				return $this->language->lang('CAPTCHALA_ERR_TOKEN_CONSUMED');
			case 'action_mismatch':
			case 'hostname_mismatch':
				return $this->language->lang('CAPTCHALA_ERR_MISMATCH');
			case 'request_failed':
				return $this->language->lang('CAPTCHALA_ERR_REQUEST_FAILED');
			case 'rate_limit_exceeded':
				return $this->language->lang('CAPTCHALA_ERR_RATE_LIMIT');
			case 'invalid_app_key':
			case 'invalid_app_secret':
			case 'app_not_found':
			case 'app_disabled':
				return $this->language->lang('CAPTCHALA_ERR_CONFIG');
			default:
				return $this->language->lang('CAPTCHALA_INCORRECT');
		}
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_login_error_attempts(): string
	{
		$this->language->add_lang('captcha_captchala', 'captchala/captcha');
		return 'CAPTCHALA_LOGIN_ERROR_ATTEMPTS';
	}
}
