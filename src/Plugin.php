<?php

namespace AgentReady;

defined( 'ABSPATH' ) || exit;

use AgentReady\Features\LLMS;
use AgentReady\Features\Robots;
use AgentReady\Features\Schema;
use AgentReady\Features\MarkdownNegotiation;
use AgentReady\Features\LinkHeaders;
use AgentReady\Features\WellKnown;
use AgentReady\Features\AgentAuth;
use AgentReady\Features\AINoIndex;
use AgentReady\Admin\Admin;

/**
 * Central service locator / bootstrapper.
 */
final class Plugin {

	private static ?Plugin $instance = null;

	/** @var array<string, object> Registered feature instances. */
	private array $services = [];

	public static function instance(): Plugin {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {}

	public function boot(): void {
		$this->register_services();
		$this->init_services();
		// Flush rewrite rules once on admin_init when the plugin version changes (covers updates).
		// admin_init fires after init (where rewrite rules are registered) and only in admin context,
		// so it is lightweight and does not run on every frontend page load.
		add_action( 'admin_init', [ $this, 'maybe_flush_rewrites' ] );
	}

	public function maybe_flush_rewrites(): void {
		if ( get_option( 'agent_ready_version' ) !== AGENT_READY_VERSION ) {
			update_option( 'agent_ready_version', AGENT_READY_VERSION );
			flush_rewrite_rules();
		}
	}

	private function register_services(): void {
		$this->services = [
			'llms'                 => new LLMS(),
			'robots'               => new Robots(),
			'schema'               => new Schema(),
			'markdown_negotiation' => new MarkdownNegotiation(),
			'link_headers'         => new LinkHeaders(),
			'well_known'           => new WellKnown(),
			'agent_auth'           => new AgentAuth(),
			'ai_noindex'           => new AINoIndex(),
			'admin'                => new Admin(),
		];
	}

	private function init_services(): void {
		foreach ( $this->services as $service ) {
			if ( method_exists( $service, 'init' ) ) {
				$service->init();
			}
		}
	}

	/** Retrieve a registered service by key. */
	public function get( string $key ): ?object {
		return $this->services[ $key ] ?? null;
	}

	// -------------------------------------------------------------------------
	// Lifecycle hooks
	// -------------------------------------------------------------------------

	public static function activate(): void {
		$defaults = [
			'enable_llms_txt'             => true,
			'enable_robots_rules'         => true,
			'enable_content_signals'      => true,
			'cs_ai_train'                 => true,
			'cs_ai_input'                 => true,
			'cs_search'                   => true,
			'enable_schema'               => true,
			'enable_markdown_negotiation' => true,
			'enable_link_headers'         => true,
			'enable_mcp_card'             => true,
			'enable_a2a_card'             => true,
			'enable_agent_skills'         => true,
			'enable_api_catalog'          => true,
			'enable_agent_auth'           => true,
			'llms_txt_content'            => '',
			'schema_type'                 => 'auto',
			'schema_custom_json'          => '',
		];

		foreach ( $defaults as $key => $value ) {
			if ( false === get_option( 'agent_ready_' . $key ) ) {
				update_option( 'agent_ready_' . $key, $value );
			}
		}

		flush_rewrite_rules();
	}

	public static function deactivate(): void {
		flush_rewrite_rules();
	}
}
