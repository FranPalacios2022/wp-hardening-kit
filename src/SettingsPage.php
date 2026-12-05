<?php
/**
 * Settings → Hardening screen.
 *
 * @package WPHK
 */

namespace WPHK;

/**
 * One checkbox per feature, saved through the Settings API.
 */
final class SettingsPage {

	const PAGE = 'wp-hardening-kit';

	/**
	 * Plugin options.
	 *
	 * @var Options
	 */
	private $options;

	/**
	 * Constructor.
	 *
	 * @param Options $options Plugin options.
	 */
	public function __construct( Options $options ) {
		$this->options = $options;
	}

	/**
	 * Register admin hooks.
	 */
	public function register(): void {
		add_action( 'admin_menu', array( $this, 'add_page' ) );
		add_action( 'admin_init', array( $this, 'register_setting' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( WPHK_FILE ), array( $this, 'action_links' ) );
	}

	/**
	 * Add the page under Settings.
	 */
	public function add_page(): void {
		add_options_page(
			__( 'WP Hardening Kit', 'wp-hardening-kit' ),
			__( 'Hardening', 'wp-hardening-kit' ),
			'manage_options',
			self::PAGE,
			array( $this, 'render' )
		);
	}

	/**
	 * Register the option with its sanitize callback.
	 */
	public function register_setting(): void {
		register_setting(
			self::PAGE,
			Options::OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( Options::class, 'sanitize' ),
				'default'           => Options::defaults(),
			)
		);
	}

	/**
	 * Add a "Settings" link on the Plugins screen.
	 *
	 * @param string[] $links Existing links.
	 * @return string[]
	 */
	public function action_links( array $links ): array {
		$url = admin_url( 'options-general.php?page=' . self::PAGE );

		array_unshift( $links, sprintf( '<a href="%s">%s</a>', esc_url( $url ), esc_html__( 'Settings', 'wp-hardening-kit' ) ) );

		return $links;
	}

	/**
	 * Render the settings form.
	 */
	public function render(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$values = $this->options->all();
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'WP Hardening Kit', 'wp-hardening-kit' ); ?></h1>
			<p><?php esc_html_e( 'Turn each protection on or off. All of them are on by default.', 'wp-hardening-kit' ); ?></p>
			<form method="post" action="options.php">
				<?php settings_fields( self::PAGE ); ?>
				<table class="form-table" role="presentation">
					<?php foreach ( Options::features() as $key => $feature ) : ?>
						<tr>
							<th scope="row"><?php echo esc_html( $feature['label'] ); ?></th>
							<td>
								<label>
									<input type="checkbox"
										name="<?php echo esc_attr( Options::OPTION . '[' . $key . ']' ); ?>"
										value="1" <?php checked( $values[ $key ] ); ?> />
									<?php echo esc_html( $feature['description'] ); ?>
								</label>
							</td>
						</tr>
					<?php endforeach; ?>
				</table>
				<?php submit_button(); ?>
			</form>
		</div>
		<?php
	}
}
