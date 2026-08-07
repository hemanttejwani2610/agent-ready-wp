<?php

namespace AgentReady\Features;

defined( 'ABSPATH' ) || exit;

/**
 * Sends HTTP Link headers on every frontend response.
 *
 * Spec: https://developers.cloudflare.com/fundamentals/reference/markdown-for-agents/
 *
 * Headers emitted:
 *   Link: </llms.txt>;        rel="describedby"; type="text/plain"
 *   Link: </wp-sitemap.xml>;  rel="sitemap";     type="application/xml"
 *   Link: </index.md>;        rel="alternate";   type="text/markdown"
 *
 * These headers let AI agents discover machine-readable resources
 * without parsing any HTML.
 */
class LinkHeaders {

	public function init(): void {
		if ( ! (bool) get_option( 'agent_ready_enable_link_headers', true ) ) {
			return;
		}
		add_action( 'send_headers', [ $this, 'send' ] );
	}

	public function send(): void {
		if ( is_admin() ) {
			return;
		}

		// Tell every cache layer (Cloudflare, Varnish, WP Rocket, etc.) that the
		// response varies by Accept header, so HTML and Markdown are cached separately.
		header( 'Vary: Accept', false );

		// Content language — lets agents know the language of the response.
		$lang = str_replace( '_', '-', (string) get_bloginfo( 'language' ) );
		if ( $lang ) {
			header( 'Content-Language: ' . $lang );
		}

		// Last-Modified — content freshness signal for agents (singular pages only).
		if ( is_singular() ) {
			$post = get_queried_object();
			if ( $post instanceof \WP_Post && ! empty( $post->post_modified_gmt ) ) {
				header( 'Last-Modified: ' . gmdate( 'D, d M Y H:i:s', strtotime( $post->post_modified_gmt ) ) . ' GMT' );
			}
		}

		$home = home_url();

		// AI context summary.
		header( sprintf( 'Link: <%s>; rel="describedby"; type="text/plain"', $home . '/llms.txt' ), false );

		// Full content version.
		header( sprintf( 'Link: <%s>; rel="describedby"; type="text/plain"', $home . '/llms-full.txt' ), false );

		// Sitemap.
		header( sprintf( 'Link: <%s>; rel="sitemap"; type="application/xml"', $home . '/wp-sitemap.xml' ), false );

		// Markdown alternate for the current page.
		$path   = rtrim( parse_url( $_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH ) ?? '/', '/' );
		$md_url = $home . $path . '/index.md';
		header( sprintf( 'Link: <%s>; rel="alternate"; type="text/markdown"', $md_url ), false );
	}

	/** Returns example headers for the admin preview. */
	public function get_preview(): string {
		$home = home_url();
		return implode( "\n", [
			sprintf( 'Link: <%s>; rel="describedby"; type="text/plain"',   $home . '/llms.txt' ),
			sprintf( 'Link: <%s>; rel="sitemap"; type="application/xml"',  $home . '/wp-sitemap.xml' ),
			sprintf( 'Link: <%s>; rel="alternate"; type="text/markdown"',   $home . '/index.md' ),
		] );
	}
}
