<?php

namespace AgentReady\Features;

defined( 'ABSPATH' ) || exit;

/**
 * Per-page AI exclusion control.
 *
 * Adds a meta box to the post/page editor. When checked:
 *   - Sends X-Robots-Tag: noai, noimageai HTTP response header
 *   - Injects <meta name="robots" content="noai, noimageai"> in page <head>
 *
 * Tells AI crawlers not to use this specific page for training or grounding,
 * without affecting the rest of the site.
 */
class AINoIndex {

	private const META_KEY = '_agent_ready_noai';

	public function init(): void {
		add_action( 'add_meta_boxes', [ $this, 'add_meta_box' ] );
		add_action( 'save_post',      [ $this, 'save_meta' ] );
		add_action( 'send_headers',   [ $this, 'maybe_send_header' ] );
		add_action( 'wp_head',        [ $this, 'maybe_output_meta' ], 1 );
	}

	// -------------------------------------------------------------------------
	// Meta box
	// -------------------------------------------------------------------------

	public function add_meta_box(): void {
		add_meta_box(
			'agent_ready_noai',
			'AI Indexing',
			[ $this, 'render_meta_box' ],
			[ 'post', 'page' ],
			'side',
			'default'
		);
	}

	public function render_meta_box( \WP_Post $post ): void {
		wp_nonce_field( 'agent_ready_noai_save', 'agent_ready_noai_nonce' );
		$excluded = (bool) get_post_meta( $post->ID, self::META_KEY, true );
		?>
		<label style="display:flex;align-items:flex-start;gap:6px;cursor:pointer">
			<input type="checkbox" name="agent_ready_noai" style="margin-top:2px" <?php checked( $excluded ); ?>>
			<span>Exclude from AI indexing</span>
		</label>
		<p class="description" style="margin-top:8px;font-size:11px;line-height:1.4">
			Adds <code>noai, noimageai</code> directives — tells AI crawlers not to train on or use this page for grounding.
		</p>
		<?php
	}

	public function save_meta( int $post_id ): void {
		if ( ! isset( $_POST['agent_ready_noai_nonce'] ) ) {
			return;
		}
		if ( ! wp_verify_nonce(
			sanitize_text_field( wp_unslash( $_POST['agent_ready_noai_nonce'] ) ),
			'agent_ready_noai_save'
		) ) {
			return;
		}
		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}
		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		if ( ! empty( $_POST['agent_ready_noai'] ) ) {
			update_post_meta( $post_id, self::META_KEY, true );
		} else {
			delete_post_meta( $post_id, self::META_KEY );
		}
	}

	// -------------------------------------------------------------------------
	// Frontend output
	// -------------------------------------------------------------------------

	public function maybe_send_header(): void {
		if ( is_admin() || ! is_singular() ) {
			return;
		}
		if ( $this->current_post_excluded() ) {
			header( 'X-Robots-Tag: noai, noimageai' );
		}
	}

	public function maybe_output_meta(): void {
		if ( ! is_singular() ) {
			return;
		}
		if ( $this->current_post_excluded() ) {
			echo '<meta name="robots" content="noai, noimageai">' . "\n";
		}
	}

	// -------------------------------------------------------------------------
	// Helper
	// -------------------------------------------------------------------------

	private function current_post_excluded(): bool {
		$post_id = get_queried_object_id();
		return $post_id > 0 && (bool) get_post_meta( $post_id, self::META_KEY, true );
	}
}
