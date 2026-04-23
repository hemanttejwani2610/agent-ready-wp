<?php

namespace AgentReady\Features;

defined( 'ABSPATH' ) || exit;

/**
 * Serves .well-known agent-discovery endpoints.
 *
 * Endpoints:
 *   /.well-known/mcp/server-card.json    — MCP Server Card
 *   /.well-known/agent.json              — A2A Agent Card (Google A2A protocol)
 *   /.well-known/agent-skills/index.json — Agent Skills index
 *   /.well-known/api-catalog             — API Catalog
 */
class WellKnown {

	public function init(): void {
		add_action( 'init',              [ $this, 'add_rewrite_rules' ] );
		add_filter( 'query_vars',        [ $this, 'add_query_var' ] );
		add_action( 'template_redirect', [ $this, 'maybe_serve' ], 1 );
	}

	public function add_rewrite_rules(): void {
		add_rewrite_rule( '^\.well-known/mcp/server-card\.json$',   'index.php?agent_ready_well_known=mcp-server-card', 'top' );
		add_rewrite_rule( '^\.well-known/agent\.json$',              'index.php?agent_ready_well_known=a2a-agent-card',  'top' );
		add_rewrite_rule( '^\.well-known/agent-skills/index\.json$', 'index.php?agent_ready_well_known=agent-skills',    'top' );
		add_rewrite_rule( '^\.well-known/api-catalog$',              'index.php?agent_ready_well_known=api-catalog',     'top' );
	}

	public function add_query_var( array $vars ): array {
		$vars[] = 'agent_ready_well_known';
		return $vars;
	}

	public function maybe_serve(): void {
		$endpoint = get_query_var( 'agent_ready_well_known' );
		if ( ! $endpoint ) {
			return;
		}

		switch ( $endpoint ) {
			case 'mcp-server-card':
				if ( (bool) get_option( 'agent_ready_enable_mcp_card', true ) ) {
					$this->serve_json( $this->mcp_server_card() );
				}
				break;
			case 'a2a-agent-card':
				if ( (bool) get_option( 'agent_ready_enable_a2a_card', true ) ) {
					$this->serve_json( $this->a2a_agent_card() );
				}
				break;
			case 'agent-skills':
				if ( (bool) get_option( 'agent_ready_enable_agent_skills', true ) ) {
					$this->serve_json( $this->agent_skills() );
				}
				break;
			case 'api-catalog':
				if ( (bool) get_option( 'agent_ready_enable_api_catalog', true ) ) {
					$this->serve_json( $this->api_catalog() );
				}
				break;
		}
	}

	// -------------------------------------------------------------------------
	// Endpoint payload builders
	// -------------------------------------------------------------------------

	private function mcp_server_card(): array {
		$home = home_url();

		return [
			'name'         => get_bloginfo( 'name' ),
			'description'  => get_bloginfo( 'description' ),
			'url'          => $home,
			'version'      => '1.0',
			'type'         => 'website',
			'resources'    => [
				[ 'uri' => $home . '/llms.txt',       'description' => 'AI context summary',   'mimeType' => 'text/plain' ],
				[ 'uri' => $home . '/wp-sitemap.xml', 'description' => 'XML sitemap',          'mimeType' => 'application/xml' ],
				[ 'uri' => $home . '/index.md',       'description' => 'Homepage as Markdown', 'mimeType' => 'text/markdown' ],
			],
			'capabilities' => [
				'markdown_negotiation' => (bool) get_option( 'agent_ready_enable_markdown_negotiation', true ),
				'llms_txt'             => (bool) get_option( 'agent_ready_enable_llms_txt', true ),
				'structured_data'      => (bool) get_option( 'agent_ready_enable_schema', true ),
			],
		];
	}

	private function a2a_agent_card(): array {
		return [
			'name'               => get_bloginfo( 'name' ),
			'description'        => get_bloginfo( 'description' ),
			'url'                => home_url(),
			'version'            => '1.0',
			'capabilities'       => [
				'streaming'              => false,
				'pushNotifications'      => false,
				'stateTransitionHistory' => false,
			],
			'skills'             => $this->skills_list(),
			'defaultInputModes'  => [ 'text' ],
			'defaultOutputModes' => [ 'text' ],
		];
	}

	private function agent_skills(): array {
		return [
			'version' => '1.0',
			'skills'  => $this->skills_list(),
		];
	}

	private function api_catalog(): array {
		return [
			'apis' => [
				[
					'id'          => 'wordpress-rest',
					'name'        => 'WordPress REST API',
					'description' => 'WordPress core REST API endpoints',
					'baseUrl'     => rest_url(),
					'docsUrl'     => 'https://developer.wordpress.org/rest-api/',
					'formats'     => [ 'application/json' ],
				],
				[
					'id'          => 'llms-txt',
					'name'        => 'llms.txt',
					'description' => 'AI-readable site summary and context',
					'url'         => home_url( '/llms.txt' ),
					'formats'     => [ 'text/plain' ],
				],
			],
		];
	}

	// -------------------------------------------------------------------------
	// Helpers
	// -------------------------------------------------------------------------

	private function skills_list(): array {
		$skills = [];

		if ( (bool) get_option( 'agent_ready_enable_markdown_negotiation', true ) ) {
			$skills[] = [
				'id'          => 'markdown-negotiation',
				'name'        => 'Markdown Content Negotiation',
				'description' => 'Returns page content as Markdown when Accept: text/markdown is sent, or via /index.md URL suffix.',
				'tags'        => [ 'content', 'markdown' ],
			];
		}

		if ( (bool) get_option( 'agent_ready_enable_llms_txt', true ) ) {
			$skills[] = [
				'id'          => 'llms-txt',
				'name'        => 'LLMs.txt',
				'description' => 'Machine-readable site summary served at /llms.txt.',
				'tags'        => [ 'content', 'discovery' ],
			];
		}

		if ( (bool) get_option( 'agent_ready_enable_schema', true ) ) {
			$skills[] = [
				'id'          => 'structured-data',
				'name'        => 'Structured Data',
				'description' => 'JSON-LD structured data injected into page head.',
				'tags'        => [ 'content', 'schema' ],
			];
		}

		return $skills;
	}

	private function serve_json( array $data ): void {
		header( 'Content-Type: application/json; charset=UTF-8' );
		header( 'Cache-Control: public, max-age=3600' );
		header( 'Access-Control-Allow-Origin: *' );
		echo wp_json_encode( $data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES );
		exit;
	}

	// -------------------------------------------------------------------------
	// Admin previews
	// -------------------------------------------------------------------------

	public function get_mcp_preview(): string {
		return (string) wp_json_encode( $this->mcp_server_card(), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES );
	}

	public function get_a2a_preview(): string {
		return (string) wp_json_encode( $this->a2a_agent_card(), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES );
	}

	public function get_skills_preview(): string {
		return (string) wp_json_encode( $this->agent_skills(), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES );
	}

	public function get_catalog_preview(): string {
		return (string) wp_json_encode( $this->api_catalog(), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES );
	}
}
