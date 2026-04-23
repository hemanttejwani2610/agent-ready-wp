<?php

namespace AgentReady\Features;

defined( 'ABSPATH' ) || exit;

/**
 * Web Bot Auth — agent authentication support.
 *
 * Adds an Agent-Auth HTTP response header to all frontend pages, signalling
 * that this site supports agent authentication challenges.
 *
 * Also serves /.well-known/agent-auth as a discovery endpoint.
 */
class AgentAuth {

	public function init(): void {
		if ( ! (bool) get_option( 'agent_ready_enable_agent_auth', true ) ) {
			return;
		}

		add_action( 'send_headers',      [ $this, 'send_header' ] );
		add_action( 'init',              [ $this, 'add_rewrite_rule' ] );
		add_filter( 'query_vars',        [ $this, 'add_query_var' ] );
		add_action( 'template_redirect', [ $this, 'maybe_serve' ], 1 );
	}

	public function send_header(): void {
		if ( is_admin() ) {
			return;
		}
		header( sprintf( 'Agent-Auth: Bearer realm="%s"', home_url() ) );
	}

	public function add_rewrite_rule(): void {
		add_rewrite_rule( '^\.well-known/agent-auth$', 'index.php?agent_ready_agent_auth=1', 'top' );
	}

	public function add_query_var( array $vars ): array {
		$vars[] = 'agent_ready_agent_auth';
		return $vars;
	}

	public function maybe_serve(): void {
		if ( ! get_query_var( 'agent_ready_agent_auth' ) ) {
			return;
		}

		header( 'Content-Type: application/json; charset=UTF-8' );
		header( 'Cache-Control: public, max-age=3600' );
		header( 'Access-Control-Allow-Origin: *' );
		echo wp_json_encode( [
			'realm'          => home_url(),
			'auth_supported' => [ 'bearer' ],
			'contact'        => get_option( 'admin_email' ),
		], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES );
		exit;
	}

	/** Returns the example header for the admin preview. */
	public function get_preview(): string {
		return sprintf( 'Agent-Auth: Bearer realm="%s"', home_url() );
	}
}
