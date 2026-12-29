<?php
/**
 * Settings > Liaison Badge.
 *
 * @package LiaisonBadge
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registers the one option this plugin stores.
 */
function liaison_badge_register() {
	register_setting(
		LIAISON_BADGE_PAGE,
		LIAISON_BADGE_OPTION,
		array(
			'type'              => 'array',
			'sanitize_callback' => 'liaison_badge_sanitize',
			'show_in_rest'      => false,
		)
	);
	if ( function_exists( 'wp_add_privacy_policy_content' ) ) {
		wp_add_privacy_policy_content(
			'Liaison.vision Website Security Badge',
			'<p>' . esc_html__( 'Pages that show the Liaison badge load one picture from liaison.vision. As with any picture hosted elsewhere, the visitor’s browser sends its IP address and browser details to that server. Liaison doesn’t store them and sets no cookies.', 'liaison-vision-website-security-badge' ) . ' <a href="https://liaison.vision/en/privacy">liaison.vision/en/privacy</a></p>'
		);
	}
}
add_action( 'admin_init', 'liaison_badge_register' );

/**
 * Adds the page under Settings.
 */
function liaison_badge_menu() {
	add_options_page(
		__( 'Liaison Badge', 'liaison-vision-website-security-badge' ),
		__( 'Liaison Badge', 'liaison-vision-website-security-badge' ),
		'manage_options',
		LIAISON_BADGE_PAGE,
		'liaison_badge_page'
	);
}
add_action( 'admin_menu', 'liaison_badge_menu' );

/**
 * A Settings link on the Plugins screen.
 *
 * @param array<int|string,string> $links The plugin's links.
 * @return array<int|string,string>
 */
function liaison_badge_links( $links ) {
	$url = admin_url( 'options-general.php?page=' . LIAISON_BADGE_PAGE );
	array_unshift( $links, '<a href="' . esc_url( $url ) . '">' . esc_html__( 'Settings', 'liaison-vision-website-security-badge' ) . '</a>' );
	return $links;
}
add_filter( 'plugin_action_links_liaison-vision-website-security-badge/liaison-vision-website-security-badge.php', 'liaison_badge_links' );

/**
 * One row of radio buttons.
 *
 * @param string               $key     Setting name.
 * @param string               $legend  What the choice is, for screen readers.
 * @param array<string,string> $choices Value => text.
 * @param string               $current The saved value.
 */
function liaison_badge_radios( $key, $legend, $choices, $current ) {
	echo '<fieldset><legend class="screen-reader-text">' . esc_html( $legend ) . '</legend>';
	foreach ( $choices as $value => $text ) {
		printf(
			'<label><input type="radio" name="%1$s" value="%2$s" %3$s> %4$s</label><br>',
			esc_attr( LIAISON_BADGE_OPTION . '[' . $key . ']' ),
			esc_attr( $value ),
			checked( $current, $value, false ),
			esc_html( $text )
		);
	}
	echo '</fieldset>';
}

/**
 * The settings page.
 */
function liaison_badge_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$s      = liaison_badge_settings();
	$ask    = LIAISON_BADGE_HOST . ( liaison_badge_is_french( get_user_locale() ) ? '/fr/badge' : '/en/badge' );
	$domain = '' !== $s['domain'] ? $s['domain'] : preg_replace( '/^www\./', '', liaison_badge_domain( home_url() ) );
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'Liaison Badge', 'liaison-vision-website-security-badge' ); ?></h1>

		<h2><?php esc_html_e( '1. Ask for the badge', 'liaison-vision-website-security-badge' ); ?></h2>
		<p><?php esc_html_e( 'The badge is free. Ask for it on liaison.vision with your domain and an email address, then confirm the email. Already done? Go to step 2.', 'liaison-vision-website-security-badge' ); ?></p>
		<p><a class="button" href="<?php echo esc_url( $ask ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Ask for the badge on liaison.vision', 'liaison-vision-website-security-badge' ); ?></a></p>

		<h2><?php esc_html_e( '2. Paste your code', 'liaison-vision-website-security-badge' ); ?></h2>
		<form action="options.php" method="post">
			<?php settings_fields( LIAISON_BADGE_PAGE ); ?>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><label for="liaison-badge-code"><?php esc_html_e( 'Badge code', 'liaison-vision-website-security-badge' ); ?></label></th>
					<td>
						<textarea id="liaison-badge-code" name="liaison_badge[code]" rows="4" class="large-text code" aria-describedby="liaison-badge-code-help"><?php echo esc_textarea( $s['code'] ); ?></textarea>
						<p class="description" id="liaison-badge-code-help"><?php esc_html_e( 'Paste the whole line from Liaison’s email. It shows Liaison that this website is yours. If your badge is already live, you can leave this empty.', 'liaison-vision-website-security-badge' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="liaison-badge-domain"><?php esc_html_e( 'Domain', 'liaison-vision-website-security-badge' ); ?></label></th>
					<td>
						<input id="liaison-badge-domain" name="liaison_badge[domain]" type="text" class="regular-text" value="<?php echo esc_attr( $domain ); ?>" aria-describedby="liaison-badge-domain-help">
						<p class="description" id="liaison-badge-domain-help"><?php esc_html_e( 'The domain you asked the badge for. Filled in from your code when you paste it.', 'liaison-vision-website-security-badge' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Where to show it', 'liaison-vision-website-security-badge' ); ?></th>
					<td>
						<?php
						liaison_badge_radios(
							'place',
							__( 'Where to show it', 'liaison-vision-website-security-badge' ),
							array(
								'footer' => __( 'At the bottom of every page, with a link to its page on liaison.vision', 'liaison-vision-website-security-badge' ),
								'manual' => __( 'Only where I put the shortcode [liaison_badge]', 'liaison-vision-website-security-badge' ),
							),
							$s['place']
						);
						?>
						<p class="description"><?php esc_html_e( 'If Liaison hasn’t confirmed this website is yours yet, the badge has to be on your home page.', 'liaison-vision-website-security-badge' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Shape', 'liaison-vision-website-security-badge' ); ?></th>
					<td>
						<?php
						liaison_badge_radios(
							'shape',
							__( 'Shape', 'liaison-vision-website-security-badge' ),
							array(
								'wide'  => __( 'Wide (264 × 64)', 'liaison-vision-website-security-badge' ),
								'stamp' => __( 'Round (160 × 216)', 'liaison-vision-website-security-badge' ),
							),
							$s['shape']
						);
						?>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Colour', 'liaison-vision-website-security-badge' ); ?></th>
					<td>
						<?php
						liaison_badge_radios(
							'theme',
							__( 'Colour', 'liaison-vision-website-security-badge' ),
							array(
								'dark'  => __( 'Dark', 'liaison-vision-website-security-badge' ),
								'light' => __( 'Light, for white footers', 'liaison-vision-website-security-badge' ),
							),
							$s['theme']
						);
						?>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Position in the footer', 'liaison-vision-website-security-badge' ); ?></th>
					<td>
						<?php
						liaison_badge_radios(
							'align',
							__( 'Position in the footer', 'liaison-vision-website-security-badge' ),
							array(
								'left'   => __( 'Left', 'liaison-vision-website-security-badge' ),
								'center' => __( 'Centre', 'liaison-vision-website-security-badge' ),
								'right'  => __( 'Right', 'liaison-vision-website-security-badge' ),
							),
							$s['align']
						);
						?>
					</td>
				</tr>
			</table>
			<?php submit_button(); ?>
		</form>

		<?php if ( '' !== $s['domain'] ) : ?>
			<h2><?php esc_html_e( '3. Check that it works', 'liaison-vision-website-security-badge' ); ?></h2>
			<p><?php esc_html_e( 'If you use a cache plugin, clear its cache first. The badge stays invisible until your website has passed its first check.', 'liaison-vision-website-security-badge' ); ?></p>
			<p>
				<?php if ( '' !== $s['code'] ) : ?>
					<a class="button" href="<?php echo esc_url( LIAISON_BADGE_HOST . '/api/badge/prove?d=' . $s['domain'] . '&k=' . $s['code'] ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Ask Liaison to look for the badge', 'liaison-vision-website-security-badge' ); ?></a>
				<?php endif; ?>
				<a class="button" href="<?php echo esc_url( LIAISON_BADGE_HOST . '/verify/' . $s['domain'] ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'See my badge’s page', 'liaison-vision-website-security-badge' ); ?></a>
			</p>
		<?php endif; ?>
	</div>
	<?php
}
