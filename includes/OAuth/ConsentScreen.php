<?php
/**
 * OAuth consent screen.
 *
 * @package CoolFeedbackManagerMCP
 */

namespace CoolFeedbackManagerMCP\OAuth;

defined( 'ABSPATH' ) || exit;

/**
 * Renders the browser consent page for OAuth authorization.
 */
class ConsentScreen {

	/**
	 * Render HTML consent page.
	 *
	 * @param array<string, string> $hidden     Hidden OAuth params.
	 * @param string                $action_url Form action URL.
	 * @param string                $client_name Client display name.
	 * @param string                $user_label  WordPress user label.
	 * @return string
	 */
	public static function render( array $hidden, $action_url, $client_name, $user_label ) {
		$fields = '';
		foreach ( $hidden as $name => $value ) {
			$fields .= sprintf(
				'<input type="hidden" name="%s" value="%s" />',
				esc_attr( $name ),
				esc_attr( $value )
			);
		}
		$nonce  = wp_nonce_field( 'cfmmcp_oauth_consent', '_cfmmcp_oauth_nonce', true, false );
		$site   = esc_html( get_bloginfo( 'name' ) );
		$client = esc_html( $client_name );
		$user   = esc_html( $user_label );
		$logout = esc_url( wp_logout_url( $action_url ) );

		return '<!DOCTYPE html><html lang="en"><head><meta charset="utf-8" /><meta name="viewport" content="width=device-width, initial-scale=1" /><title>'
			. esc_html__( 'Authorize MCP Connection', 'cool-feedback-manager-mcp' )
			. '</title><style>
body{margin:0;font-family:-apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,sans-serif;background:#f0f0f1;color:#1d2327;display:flex;align-items:center;justify-content:center;min-height:100vh;padding:1.5rem}
.card{max-width:420px;width:100%;background:#fff;border:1px solid #c3c4c7;border-radius:8px;padding:2rem;box-shadow:0 1px 3px rgba(0,0,0,.08)}
h1{font-size:1.35rem;margin:0 0 .75rem}
p{color:#50575e;line-height:1.5;margin:0 0 1rem}
.who{background:#f6f7f7;border:1px solid #dcdcde;border-radius:4px;padding:.75rem 1rem;font-size:.9rem;margin:0 0 1.25rem}
button{width:100%;min-height:44px;font-size:1rem;font-weight:600;color:#fff;background:#2271b1;border:none;border-radius:4px;cursor:pointer}
button:hover{background:#135e96}
.foot{color:#646970;font-size:.82rem;margin:1.25rem 0 0;text-align:center;line-height:1.5}
.foot a{color:#2271b1}
</style></head><body><main class="card"><h1>'
			. sprintf(
				/* translators: %s: OAuth client name */
				esc_html__( 'Authorize %s', 'cool-feedback-manager-mcp' ),
				$client
			)
			. '</h1><p>'
			. sprintf(
				/* translators: 1: client name, 2: site name */
				esc_html__( '%1$s is requesting read-only access to %2$s via the Model Context Protocol. Approving grants access with your WordPress permissions.', 'cool-feedback-manager-mcp' ),
				$client,
				$site
			)
			. '</p><p class="who"><strong>'
			. esc_html__( 'Signed in as', 'cool-feedback-manager-mcp' )
			. '</strong> '
			. $user
			. '</p><form method="post" action="'
			. esc_url( $action_url )
			. '">'
			. $fields
			. $nonce
			. '<input type="hidden" name="cfmmcp_consent" value="approve" /><button type="submit">'
			. esc_html__( 'Approve & Connect', 'cool-feedback-manager-mcp' )
			. '</button></form><p class="foot"><a href="'
			. $logout
			. '">'
			. esc_html__( 'Sign out', 'cool-feedback-manager-mcp' )
			. '</a></p></main></body></html>';
	}
}
