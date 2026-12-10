<?php
/**
 * Plugin Name:       HeyRufi AI Chatbot
 * Plugin URI:        https://heyrufi.app/business
 * Description:       AI assistant for your website: answers customer questions by voice or text and takes complete requests with a confirmed phone number. 30 days free.
 * Version:           0.2.2
 * Requires at least: 5.8
 * Requires PHP:      7.4
 * Author:            HeyRufi
 * Author URI:        https://heyrufi.app
 * License:           GPLv2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       heyrufi-ai-chatbot
 * Domain Path:       /languages
 */

if ( ! defined( 'ABSPATH' ) ) { exit; }

define( 'RUFI_KI_OPT', 'rufi_ki_assistent_id' );
define( 'RUFI_KI_HOST', 'https://heyrufi.app' );

define( 'RUFI_KI_VER', '0.2.2' );

/** Valid HeyRufi ID: UUID */
function rufi_ki_clean_id( $v ) {
	$v = strtolower( trim( (string) $v ) );
	return preg_match( '/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/', $v ) ? $v : '';
}

/** Language for the HeyRufi window: the site language (de, en, ru, uk), otherwise German */
function rufi_ki_lang( $locale ) {
	$l = substr( (string) $locale, 0, 2 );
	return in_array( $l, array( 'de', 'en', 'ru', 'uk' ), true ) ? $l : 'de';
}

/* Bundled translations (German, Russian, Ukrainian) — used until language packs from translate.wordpress.org exist */
add_action( 'init', function () {
	load_plugin_textdomain( 'heyrufi-ai-chatbot', false, dirname( plugin_basename( __FILE__ ) ) . '/languages' );
} );

add_action( 'admin_init', function () {
	if ( ! current_user_can( 'manage_options' ) ) { return; }
	register_setting( 'rufi_ki', RUFI_KI_OPT, array( 'type' => 'string', 'sanitize_callback' => 'rufi_ki_clean_id', 'default' => '' ) );
	/* Return from HeyRufi after connecting: ?page=heyrufi-ai-chatbot&rufi_id=...&_rufi=nonce — the nonce is checked first */
	if ( isset( $_GET['_rufi'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['_rufi'] ) ), 'rufi_connect' ) ) {
		$id = isset( $_GET['rufi_id'] ) ? rufi_ki_clean_id( sanitize_text_field( wp_unslash( $_GET['rufi_id'] ) ) ) : '';
		if ( $id ) {
			update_option( RUFI_KI_OPT, $id );
			wp_safe_redirect( add_query_arg( array( 'page' => 'heyrufi-ai-chatbot', 'rufi_ok' => '1', '_ok' => wp_create_nonce( 'rufi_ok' ) ), admin_url( 'options-general.php' ) ) );
			exit;
		}
	}
} );

add_action( 'admin_menu', function () {
	add_options_page( 'HeyRufi AI Chatbot', 'HeyRufi AI Chatbot', 'manage_options', 'heyrufi-ai-chatbot', 'rufi_ki_page' );
} );

add_filter( 'plugin_action_links_' . plugin_basename( __FILE__ ), function ( $links ) {
	array_unshift( $links, '<a href="' . esc_url( admin_url( 'options-general.php?page=heyrufi-ai-chatbot' ) ) . '">' . esc_html__( 'Set up', 'heyrufi-ai-chatbot' ) . '</a>' );
	return $links;
} );

function rufi_ki_page() {
	if ( ! current_user_can( 'manage_options' ) ) { return; }
	$id   = get_option( RUFI_KI_OPT, '' );
	$back = add_query_arg( array( 'page' => 'heyrufi-ai-chatbot', '_rufi' => wp_create_nonce( 'rufi_connect' ) ), admin_url( 'options-general.php' ) );
	$go   = add_query_arg( array( 'site' => rawurlencode( home_url( '/' ) ), 'back' => rawurlencode( $back ), 'ul' => rufi_ki_lang( get_user_locale() ) ), RUFI_KI_HOST . '/wp/connect' );
	?>
	<div class="wrap">
		<h1>HeyRufi AI Chatbot</h1>
		<?php if ( isset( $_GET['_ok'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['_ok'] ) ), 'rufi_ok' ) ) : ?><div class="notice notice-success"><p><?php esc_html_e( 'Connected. HeyRufi now appears at the bottom right of your website.', 'heyrufi-ai-chatbot' ); ?></p></div><?php endif; ?>
		<?php if ( $id ) : ?>
			<p style="font-size:15px">✅ <strong><?php esc_html_e( 'HeyRufi is active', 'heyrufi-ai-chatbot' ); ?></strong> — <a href="<?php echo esc_url( home_url( '/' ) ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'view your website', 'heyrufi-ai-chatbot' ); ?></a></p>
			<p><a class="button button-primary" href="<?php echo esc_url( RUFI_KI_HOST . '/app?sp=biz&site=' . rawurlencode( $id ) ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Open your HeyRufi account – requests, conversations, settings', 'heyrufi-ai-chatbot' ); ?></a></p>
		<?php else : ?>
			<p style="font-size:15px;max-width:640px"><?php esc_html_e( 'HeyRufi answers questions on your website by voice or text and takes complete requests with a confirmed phone number. To do this, HeyRufi reads your website – prices and services.', 'heyrufi-ai-chatbot' ); ?></p>
			<p><a class="button button-primary button-hero" href="<?php echo esc_url( $go ); ?>"><?php esc_html_e( 'Connect HeyRufi – 30 days free', 'heyrufi-ai-chatbot' ); ?></a></p>
			<p class="description"><?php esc_html_e( 'No credit card, switch off any time. You sign in with Google or Telegram and come back here automatically.', 'heyrufi-ai-chatbot' ); ?></p>
		<?php endif; ?>
		<hr>
		<?php if ( ! $id ) : ?><p style="font-size:14px"><strong><?php esc_html_e( 'Got an ID from your web agency? Paste it below and click Save.', 'heyrufi-ai-chatbot' ); ?></strong></p><?php endif; ?>
		<form method="post" action="options.php">
			<?php settings_fields( 'rufi_ki' ); ?>
			<table class="form-table" role="presentation"><tr>
				<th scope="row"><label for="rufi_id"><?php esc_html_e( 'HeyRufi ID', 'heyrufi-ai-chatbot' ); ?></label></th>
				<td><input name="<?php echo esc_attr( RUFI_KI_OPT ); ?>" id="rufi_id" type="text" class="regular-text code" value="<?php echo esc_attr( $id ); ?>" placeholder="xxxxxxxx-xxxx-xxxx-xxxx-xxxxxxxxxxxx">
				<p class="description"><?php esc_html_e( 'Filled in automatically when you connect. You can also find it in your HeyRufi account in the installation code (data-id). Leave empty to switch HeyRufi off.', 'heyrufi-ai-chatbot' ); ?></p></td>
			</tr></table>
			<?php submit_button( __( 'Save', 'heyrufi-ai-chatbot' ) ); ?>
		</form>
		<p class="description"><?php esc_html_e( 'Privacy: conversations with HeyRufi are processed by HeyRufi (heyrufi.app). Data processing agreement and a text block for your privacy policy:', 'heyrufi-ai-chatbot' ); ?> <a href="<?php echo esc_url( RUFI_KI_HOST . '/avv' ); ?>" target="_blank" rel="noopener">heyrufi.app/avv</a></p>
	</div>
	<?php
}

/* On the website: load the HeyRufi window (only when connected) */
add_action( 'wp_enqueue_scripts', function () {
	$id = get_option( RUFI_KI_OPT, '' );
	if ( ! $id || is_admin() ) { return; }
	wp_enqueue_script( 'heyrufi-ai-chatbot', RUFI_KI_HOST . '/w.js', array(), RUFI_KI_VER, array( 'in_footer' => true, 'strategy' => 'async' ) );
} );
add_filter( 'script_loader_tag', function ( $tag, $handle ) {
	if ( 'heyrufi-ai-chatbot' !== $handle ) { return $tag; }
	$id = get_option( RUFI_KI_OPT, '' );
	return str_replace( ' src=', ' data-id="' . esc_attr( $id ) . '" data-lang="' . esc_attr( rufi_ki_lang( determine_locale() ) ) . '" data-src="wp" src=', $tag );
}, 10, 2 );
