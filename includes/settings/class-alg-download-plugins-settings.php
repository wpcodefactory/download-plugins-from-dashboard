<?php
/**
 * Download Plugins and Themes from Dashboard - Settings Class
 *
 * @version 2.1.2
 * @since   1.2.0
 *
 * @author WPFactory
 *
 * @package WPFactory\Download_Plugins_Dashboard\Settings
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'Alg_Download_Plugins_Settings' ) ) :

	/**
	 * Alg_Download_Plugins_Settings class.
	 */
	class Alg_Download_Plugins_Settings {

		/**
		 * ID.
		 *
		 * @since 1.8.4
		 *
		 * @var string
		 */
		public $id;

		/**
		 * Constructor.
		 *
		 * @version 2.1.0
		 * @since   1.2.0
		 */
		public function __construct() {
			$this->id = 'alg_download_plugins_dashboard';
			add_action( 'admin_menu', array( $this, 'add_plugin_menu' ), 90 );
			add_action( 'admin_init', array( $this, 'save_settings' ) );
			add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_style' ) );
		}

		/**
		 * Enqueue the style of the plugin's own pages.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 */
		public function enqueue_style() {
			$page = isset( $_GET['page'] ) ? sanitize_text_field( wp_unslash( $_GET['page'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			if ( in_array( $page, apply_filters( 'alg_download_plugins_style_pages', array( 'download-plugins-dashboard' ) ), true ) ) {
				wp_enqueue_style(
					'alg-download-plugins-admin',
					alg_download_plugins()->plugin_url() . '/assets/css/alg-download-plugins-admin.css',
					array(),
					ALG_DOWNLOAD_PLUGINS_VERSION . '.' . filemtime( dirname( __DIR__, 2 ) . '/assets/css/alg-download-plugins-admin.css' ) // Caches must not serve an older file.
				);
			}
		}

		/**
		 * Add plugin menu.
		 *
		 * @version 1.9.3
		 * @since   1.2.0
		 */
		public function add_plugin_menu() {
			$admin_menu = WPFactory\WPFactory_Admin_Menu\WPFactory_Admin_Menu::get_instance();
			\add_submenu_page(
				$admin_menu->get_menu_slug(),
				__( 'Download Plugins and Themes from Dashboard', 'download-plugins-dashboard' ),
				__( 'Download plugins and Themes', 'download-plugins-dashboard' ),
				class_exists( 'WooCommerce' ) ? 'manage_woocommerce' : 'manage_options',
				'download-plugins-dashboard',
				array( $this, 'output_plugin_menu' ),
				30
			);
		}

		/**
		 * Get plugin icon.
		 *
		 * @version 2.1.0
		 * @since   2.1.0
		 */
		public function get_plugin_icon() {
			return '<img src="' . esc_url( alg_download_plugins()->plugin_url() . '/assets/images/icon.svg' ) . '" alt="" width="40" height="40">';
		}

		/**
		 * Output the bar at the top of the plugin's pages: logo, name, version and links.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @param bool $is_title Is the plugin name the title of the page?
		 */
		public function output_header( $is_title = false ) {
			$name = __( 'Download Plugins and Themes in ZIP from Dashboard', 'download-plugins-dashboard' );
			?>
			<div class="alg-dpd-header">
				<?php echo wp_kses_post( $this->get_plugin_icon() ); ?>
				<div class="alg-dpd-header__name">
					<?php if ( $is_title ) : ?>
						<h1><?php echo esc_html( $name ); ?></h1>
					<?php else : ?>
						<a href="<?php echo esc_url( admin_url( 'admin.php?page=download-plugins-dashboard' ) ); ?>"><?php echo esc_html( $name ); ?></a>
					<?php endif; ?>
					<span>
						<?php
						/* Translators: %s: Version number. */
						echo esc_html( sprintf( __( 'Version %s', 'download-plugins-dashboard' ), ALG_DOWNLOAD_PLUGINS_VERSION ) );
						?>
					</span>
				</div>
				<div class="alg-dpd-header__links">
					<a href="https://wpfactory.com/docs/download-plugins-and-themes/" target="_blank"><?php esc_html_e( 'Documentation', 'download-plugins-dashboard' ); ?></a>
					<a href="https://wpfactory.com/support/item/download-plugins-and-themes-from-dashboard-wordpress-plugin/" target="_blank"><?php esc_html_e( 'Support', 'download-plugins-dashboard' ); ?></a>
				</div>
			</div>
			<?php
		}

		/**
		 * Output plugin menu.
		 *
		 * @version 2.1.0
		 * @since   1.2.0
		 */
		public function output_plugin_menu() {
			$this->output_header( true );
			?>
			<div class="wrap alg-dpd">
				<hr class="wp-header-end">
				<?php $pro_box = apply_filters( 'alg_download_plugins_settings', $this->get_pro_box_html() ); ?>
				<div class="alg-dpd-layout<?php echo ( $pro_box ? ' has-pro-box' : '' ); ?>">
				<?php echo wp_kses_post( $pro_box ); ?>
				<form action="" method="post">
					<?php
					echo wp_kses(
						$this->get_fields_html(),
						$this->get_allowed_settings_html()
					);
					?>
					<p class="submit alg-dpd-actions">
						<input
							class="button-primary"
							type="submit"
							name="<?php echo esc_attr( $this->id ); ?>_save_settings"
							value="<?php esc_attr_e( 'Save settings', 'download-plugins-dashboard' ); ?>"
						/>
						<input
							class="button-secondary"
							type="submit"
							name="<?php echo esc_attr( $this->id ); ?>_reset_settings"
							value="<?php esc_attr_e( 'Reset settings', 'download-plugins-dashboard' ); ?>"
							onclick="return confirm('<?php echo esc_js( __( 'Are you sure?', 'download-plugins-dashboard' ) ); ?>');"
						/>
						<?php
						wp_nonce_field(
							$this->id . '_save_settings_nonce',
							$this->id . '_save_settings_nonce'
						);
						?>
					</p>
				</form>
				</div>
			</div>
			<?php
		}

		/**
		 * Get allowed settings HTML.
		 *
		 * @version 2.1.2
		 * @since   2.1.0
		 */
		public function get_allowed_settings_html() {
			$allowed_html = array_merge(
				wp_kses_allowed_html( 'post' ),
				array(

					'input'  => array(
						'type'        => true,
						'id'          => true,
						'name'        => true,
						'style'       => true,
						'class'       => true,
						'value'       => true,
						'min'         => true,
						'max'         => true,
						'step'        => true,
						'placeholder' => true,
						'maxlength'   => true,
						'disabled'    => true,
						'checked'     => true,
					),

					'label'  => array(
						'for'   => true,
						'style' => true,
					),

					'select' => array(
						'id'       => true,
						'name'     => true,
						'style'    => true,
						'class'    => true,
						'disabled' => true,
					),

					'option' => array(
						'value'    => true,
						'selected' => true,
						'disabled' => true,
					),

				)
			);

			$allowed_html['h2']['for'] = true;

			return $allowed_html;
		}

		/**
		 * Save settings.
		 *
		 * @version 2.1.2
		 * @since   1.2.0
		 */
		public function save_settings() {
			if (
				isset( $_POST[ $this->id . '_save_settings' ] ) ||
				isset( $_POST[ $this->id . '_reset_settings' ] )
			) {
				if (
					! current_user_can( 'manage_options' ) ||
					! check_admin_referer( $this->id . '_save_settings_nonce', $this->id . '_save_settings_nonce' )
				) {
					add_action( 'admin_notices', array( $this, 'admin_notice__error' ) );
					return false;
				}
				foreach ( $this->get_settings() as $field ) {
					$field_id    = $this->id . '_' . $field['id'];
					$field_value = null;
					if ( isset( $_POST[ $this->id . '_save_settings' ] ) && isset( $_POST[ $field_id ] ) ) {
						$posted_value = wp_unslash( $_POST[ $field_id ] );
						if ( is_array( $posted_value ) ) {
							$field_value = array_map( 'sanitize_text_field', $posted_value );
						} else {
							$field_value = sanitize_text_field( $posted_value );
						}
					} elseif ( isset( $_POST[ $this->id . '_reset_settings' ] ) && isset( $field['default'] ) ) {
						$field_value = $field['default'];
					}
					$prev_value = get_option( $field_id ); // Passed in the `alg_download_plugins_after_update_option` action.
					if ( null !== $field_value ) {
						update_option( $field_id, $field_value );
					}
					do_action(
						'alg_download_plugins_after_update_option',
						$field,
						$field_value,
						$prev_value
					);
				}
				add_action( 'admin_notices', array( $this, 'admin_notice__success' ) );
			}
		}

		/**
		 * Admin notice error.
		 *
		 * @version 2.1.0
		 * @since   1.6.0
		 */
		public function admin_notice__error() {
			echo '<div class="notice notice-error">' .
				'<p>' .
					esc_html__( 'Something went wrong!', 'download-plugins-dashboard' ) .
				'</p>' .
			'</div>';
		}

		/**
		 * Admin notice success.
		 *
		 * @version 2.1.0
		 * @since   1.2.0
		 */
		public function admin_notice__success() {
			echo '<div class="notice notice-success is-dismissible">' .
				'<p>' .
					esc_html__( 'Settings saved.', 'download-plugins-dashboard' ) .
				'</p>' .
			'</div>';
		}

		/**
		 * Generate custom attributes string.
		 *
		 * @see WC_Admin_Settings::output_fields()
		 *
		 * @version 1.8.9
		 * @since   1.8.9
		 *
		 * @param array $field Field.
		 *
		 * @return string
		 */
		public function generate_custom_attributes_string( $field ) {
			$custom_atts = '';
			if ( ! empty( $field['custom_attributes'] ) && is_array( $field['custom_attributes'] ) ) {
				$custom_atts = array();
				foreach ( $field['custom_attributes'] as $attribute => $attribute_value ) {
					$custom_atts[] = esc_attr( $attribute ) . '="' . esc_attr( $attribute_value ) . '"';
				}
				$custom_atts = implode( ' ', $custom_atts );
			} elseif ( ! empty( $field['custom_attributes'] ) && is_string( $field['custom_attributes'] ) ) {
				$custom_atts = $field['custom_attributes'];
			}

			return $custom_atts;
		}

		/**
		 * Get fields HTML.
		 *
		 * @version 2.1.2
		 * @since   1.2.0
		 */
		public function get_fields_html() {
			$table_data = array();
			foreach ( $this->get_settings() as $field ) {
				$field_id            = $this->id . '_' . $field['id'];
				$field_html          = '';
				$use_one_col         = false;
				$default_field_class = '';
				if ( in_array( $field['type'], array( 'text', 'textarea' ), true ) &&
					empty( $field['custom_attributes']['class'] ) ) {
					$default_field_class = ( 'textarea' === $field['type'] ? 'large-text' : 'regular-text' );
				}
				if ( 'title' != $field['type'] ) {
					$field_title  = ( in_array( $field['type'], array( 'tool', 'multiselect' ), true ) ? $field['title'] : '<label for="' . $field_id . '">' . $field['title'] . '</label>' );
					$option_value = get_option( $field_id, false );
					$field_value  = (
						is_array( $option_value ) ?
						$option_value :
						( false != $option_value ? esc_html( $option_value ) : $field['default'] )
					);
					$custom_atts = $this->generate_custom_attributes_string( $field );
					switch ( $field['type'] ) {
						case 'select_yes_no':
							// The hidden field is sent when the switch is off. Any value but "no" counts as "Yes", as in the drop-down list it replaced.
							$is_disabled = ( false !== strpos( $custom_atts, 'disabled' ) );
							$field_html  = '<input type="hidden" name="' . $field_id . '" value="no"' . disabled( $is_disabled, true, false ) . '>' .
								'<input type="checkbox" class="alg-dpd-switch" name="' . $field_id . '" id="' . $field_id . '" value="yes"' . checked( 'no' !== $field_value, true, false ) . ' ' . $custom_atts . '>';
							break;
						case 'select':
							$options = '';
							foreach ( $field['options'] as $id => $desc ) {
								$options .= '<option value="' . $id . '"' . selected( $field_value, $id, false ) . '>' . $desc . '</option>';
							}
							$field_html = '<select name="' . $field_id . '" id="' . $field_id . '"' . $custom_atts . '>' . $options . '</select>';
							break;
						case 'multiselect':
							$values     = get_option( $field_id, $field['default'] );
							$values     = is_array( $values ) ? $values : array();
							$field_html = '';
							foreach ( $field['options'] as $id => $desc ) {
								$field_html .= '<label style="display:block;margin-bottom:4px">' .
									'<input type="checkbox" name="' . $field_id . '[]" value="' . esc_attr( $id ) . '"' .
									checked( in_array( $id, $values, true ), true, false ) .
									' ' . $custom_atts . '>' .
									' ' . esc_html( $desc ) .
								'</label>';
							}
							break;
						case 'textarea':
							$field_html = '<textarea name="' . $field_id . '" id="' . $field_id . '"';
							if ( $default_field_class ) {
								$field_html .= ' class="' . esc_attr( $default_field_class ) . '"';
							}
							if ( $custom_atts ) {
								$field_html .= ' ' . $custom_atts;
							}
							$field_html .= '>' . $field_value . '</textarea>';
							break;
						case 'tool':
							$field_html = '';
							break;
						default:
							$field_html = '<input type="' . $field['type'] . '" name="' . $field_id . '" id="' . $field_id . '" value="' . $field_value . '"';
							if ( $default_field_class ) {
								$field_html .= ' class="' . esc_attr( $default_field_class ) . '"';
							}
							if ( $custom_atts ) {
								$field_html .= ' ' . $custom_atts;
							}
							$field_html .= '>';
							break;
					}
				} else {
					$use_one_col = true;
					$field_title = '<h2 style="" for="' . $field_id . '">' . $field['title'] . '</h2>';
				}
				if ( isset( $field['desc'] ) ) {
					$field_html .= ' ' . $field['desc'];
				}

				// Fields that are switched off are only in Pro.
				$is_locked = ( 'title' !== $field['type'] && false !== strpos( $this->generate_custom_attributes_string( $field ), 'disabled' ) );

				$table_data[] = array(
					'locked'  => $is_locked,
					'title'   => $field_title,
					'value'   => $field_html,
					'one_col' => $use_one_col,
				);
			}

			// One card for each section.
			$cards = array();
			foreach ( $table_data as $row ) {
				if ( $row['one_col'] || ! $cards ) {
					$cards[] = array(
						'head' => ( $row['one_col'] ? $row['title'] . $row['value'] : '' ),
						'rows' => array(),
					);
				}
				if ( ! $row['one_col'] ) {
					$cards[ count( $cards ) - 1 ]['rows'][] = $row;
				}
			}
			$html = '';
			foreach ( $cards as $card ) {
				$locked    = count( array_filter( wp_list_pluck( $card['rows'], 'locked' ) ) );
				$is_locked = ( $locked && count( $card['rows'] ) === $locked );
				if ( $is_locked ) {
					$card['head'] = str_replace( '</h2>', $this->get_pro_badge_html() . '</h2>', $card['head'] );
				} elseif ( $locked ) {
					foreach ( $card['rows'] as $i => $row ) {
						$card['rows'][ $i ]['title'] .= ( $row['locked'] ? $this->get_pro_badge_html() : '' );
					}
				}
				$html .= '<div class="alg-dpd-card' . ( $is_locked ? ' is-pro' : '' ) . '">' .
					( $card['head'] ? '<div class="alg-dpd-card__head">' . $card['head'] . '</div>' : '' ) .
					$this->get_table_html(
						$card['rows'],
						array(
							'table_heading_type' => 'vertical',
							'table_class'        => 'form-table',
						)
					) .
				'</div>';
			}
			return $html;
		}

		/**
		 * Get the URL of the Pro version.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @return string
		 */
		public function get_pro_url() {
			return 'https://wpfactory.com/item/download-plugins-and-themes-from-dashboard-wordpress-plugin/';
		}

		/**
		 * Get "Pro" badge HTML.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @return string
		 */
		public function get_pro_badge_html() {
			return ' <a class="alg-dpd-pro-badge" target="_blank" href="' . esc_url( $this->get_pro_url() ) . '">' . __( 'Pro', 'download-plugins-dashboard' ) . '</a>';
		}

		/**
		 * Get "What you get with Pro" box HTML.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @return string
		 */
		public function get_pro_box_html() {
			$features = array(
				__( 'Undo a bad update: the old version is saved before each update, and you can put it back', 'download-plugins-dashboard' ),
				__( 'Download a plugin together with its settings', 'download-plugins-dashboard' ),
				__( 'Scheduled backups of all plugins and themes', 'download-plugins-dashboard' ),
				__( 'Download selected plugins at once', 'download-plugins-dashboard' ),
				__( 'Find plugin files that were edited by hand', 'download-plugins-dashboard' ),
				__( 'WP-CLI commands', 'download-plugins-dashboard' ),
			);
			return '<div class="alg-dpd-card alg-dpd-pro-box">' .
				'<h2>' . __( 'Do more with Pro', 'download-plugins-dashboard' ) . '</h2>' .
				'<ul><li>' . implode( '</li><li>', $features ) . '</li></ul>' .
				'<a class="button button-primary" target="_blank" href="' . esc_url( $this->get_pro_url() ) . '">' . __( 'Get the Pro version', 'download-plugins-dashboard' ) . '</a>' .
			'</div>';
		}

		/**
		 * Get "available in Pro version" HTML.
		 *
		 * @version 2.1.0
		 * @since   1.9.0
		 *
		 * @return string
		 */
		public function get_available_in_pro_version_html() {
			return '<a class="button alg-dpd-pro-button" target="_blank" href="' . esc_url( $this->get_pro_url() ) . '">' .
				__( 'Unlock with Pro', 'download-plugins-dashboard' ) .
			'</a>';
		}

		/**
		 * Get settings.
		 *
		 * @version 2.1.2
		 * @since   1.2.0
		 */
		public function get_settings() {
			$period_options = array(
				''           => __( 'Do not download', 'download-plugins-dashboard' ),
				'minutely'   => __( 'Download once a minute', 'download-plugins-dashboard' ),
				'hourly'     => __( 'Download once hourly', 'download-plugins-dashboard' ),
				'twicedaily' => __( 'Download twice daily', 'download-plugins-dashboard' ),
				'daily'      => __( 'Download once daily', 'download-plugins-dashboard' ),
				'weekly'     => __( 'Download once weekly', 'download-plugins-dashboard' ),
				'four_weeks' => __( 'Download every 4 weeks', 'download-plugins-dashboard' ),
			);

			$settings = array(
				// Directory.
				array(
					'title' => __( 'Directory', 'download-plugins-dashboard' ),
					'id'    => 'general_settings_directory_title',
					'type'  => 'title',
				),
				array(
					'title'   => __( 'Add plugin directory', 'download-plugins-dashboard' ),
					'desc'    => sprintf(
						'<p class="description">%s</p>',
						__( 'Adds main plugin directory to ZIP.', 'download-plugins-dashboard' )
					),
					'id'      => 'plugins_add_main_dir',
					'type'    => 'select_yes_no',
					'default' => 'yes',
				),
				array(
					'title'   => __( 'Add theme directory', 'download-plugins-dashboard' ),
					'desc'    => sprintf(
						'<p class="description">%s</p>',
						__( 'Adds main theme directory to ZIP.', 'download-plugins-dashboard' )
					),
					'id'      => 'themes_add_main_dir',
					'type'    => 'select_yes_no',
					'default' => 'yes',
				),

				// Version.
				array(
					'title' => __( 'Version', 'download-plugins-dashboard' ),
					'id'    => 'general_settings_version_title',
					'type'  => 'title',
				),
				array(
					'title'   => __( 'Append plugin version', 'download-plugins-dashboard' ),
					'desc'    => sprintf(
						'<p class="description">%s</p>',
						__( 'Appends plugin version number to ZIP filename.', 'download-plugins-dashboard' )
					),
					'id'      => 'plugins_append_version',
					'type'    => 'select_yes_no',
					'default' => 'no',
				),
				array(
					'title'   => __( 'Append theme version', 'download-plugins-dashboard' ),
					'desc'    => sprintf(
						'<p class="description">%s</p>',
						__( 'Appends theme version number to ZIP filename.', 'download-plugins-dashboard' )
					),
					'id'      => 'themes_append_version',
					'type'    => 'select_yes_no',
					'default' => 'no',
				),
				array(
					'title'             => __( 'Version separator character', 'download-plugins-dashboard' ),
					'id'                => 'version_separator_char',
					'type'              => 'text',
					'custom_attributes' => array(
						'maxlength' => 1,
						'class'     => 'small-text',
					),
					'default'           => '.',
				),

				// Tools.
				array(
					'title' => __( 'Tools', 'download-plugins-dashboard' ),
					'id'    => 'tools_title',
					'type'  => 'title',
					'desc'  => '<p style="font-weight:400">' .
						sprintf(
							/* Translators: %1$s: URL, %2$s: Memory limit, %3$s: Memory limit. */
							__( 'Please note that if you have large number of plugins or themes, you may need to <a href="%1$s" target="_blank">increase your WP memory limits</a> to use "Download all" tools. Your current memory limits are: %2$s (standard) and %3$s (admin).', 'download-plugins-dashboard' ),
							'https://wordpress.org/support/article/editing-wp-config-php/#increasing-memory-allocated-to-php',
							WP_MEMORY_LIMIT,
							WP_MAX_MEMORY_LIMIT
						) .
					'</p>',
				),
				array(
					'title'   => __( 'Plugins', 'download-plugins-dashboard' ),
					'id'      => 'plugins_tools',
					'type'    => 'tool',
					'default' => '',
					'desc'    => (
					'<a href="' . esc_url(
						add_query_arg(
							array(
								'alg_download_plugin_all' => true,
								'_wpnonce'                => wp_create_nonce( 'alg_download_plugin_all' ),
							)
						)
					) . '" class="button">' .
						__( 'Download all', 'download-plugins-dashboard' ) .
					'</a>' .
					'<br /><p class="description">' .
						__( 'Please note that this won\'t include "Must-Use" and "Drop-in" plugins.', 'download-plugins-dashboard' ) . ' ' .
						__( 'However, you can download them from "Plugins" page directly.', 'download-plugins-dashboard' ) .
					'</p>'
				),
				),
				array(
					'title'   => __( 'Themes', 'download-plugins-dashboard' ),
					'id'      => 'themes_tools',
					'type'    => 'tool',
					'default' => '',
					'desc'    => (
					'<a href="' . esc_url(
						add_query_arg(
							array(
								'alg_download_theme_all' => true,
								'_wpnonce'               => wp_create_nonce( 'alg_download_theme_all' ),
							)
						)
					) . '" class="button">' .
						__( 'Download all', 'download-plugins-dashboard' ) .
					'</a>'
				),
				),

				// Advanced Settings.
				array(
					'title' => __( 'Advanced Settings', 'download-plugins-dashboard' ),
					'id'    => 'advanced_settings_title',
					'type'  => 'title',
				),
				array(
					'title'   => __( 'ZIP library', 'download-plugins-dashboard' ),
					'desc'    => '<p class="description">' .
						__( 'Sets which ZIP library should be used.', 'download-plugins-dashboard' ) . ' ' .
						__( 'Leave the default value if not sure.', 'download-plugins-dashboard' ) .
					'</p>',
					'id'      => 'zip_library',
					'type'    => 'select',
					'default' => ( class_exists( 'ZipArchive' ) ? 'ziparchive' : 'pclzip' ),
					'options' => array(
						'ziparchive' => 'ZipArchive',
						'pclzip'     => 'PclZip',
					),
				),
				array(
					'title'   => __( 'Temporary directory', 'download-plugins-dashboard' ),
					'desc'    => '<p class="description">' .
						sprintf(
							/* Translators: %s: Path. */
							__( 'Leave blank to use the default system temporary directory: %s.', 'download-plugins-dashboard' ),
							'<code>' . alg_download_plugins()->core->get_sys_temp_dir() . '</code>'
						) .
					'</p>',
					'id'      => 'temp_dir',
					'type'    => 'text',
					'default' => '',
				),
				array(
					'title'             => __( 'Auto-delete ZIP files', 'download-plugins-dashboard' ),
					'id'                => 'delete_zip',
					'desc'              => sprintf(
						'<p class="description">%s</p>',
						__( 'Automatically delete ZIP file from server after download.', 'download-plugins-dashboard' )
					),
					'type'              => 'select_yes_no',
					'default'           => 'no',
					'custom_attributes' => array(
						apply_filters( 'alg_download_plugins_settings', 'disabled' ) => apply_filters( 'alg_download_plugins_settings', 'disabled' ),
					),
				),

				// Download Plugin Link.
				array(
					'title' => __( 'Download Plugin Link', 'download-plugins-dashboard' ),
					'id'    => 'download_plugin_btn_title',
					'type'  => 'title',
					'desc'  => apply_filters( 'alg_download_plugins_settings', $this->get_available_in_pro_version_html() ),
				),
				array(
					'title'             => __( 'Use custom color', 'download-plugins-dashboard' ),
					'id'                => 'download_plugin_btn_use_custom_color',
					'type'              => 'select_yes_no',
					'default'           => 'no',
					'custom_attributes' => array(
						apply_filters( 'alg_download_plugins_settings', 'disabled' ) => apply_filters( 'alg_download_plugins_settings', 'disabled' ),
					),
				),
				array(
					'title'             => __( 'Custom color', 'download-plugins-dashboard' ),
					'id'                => 'download_plugin_btn_color',
					'type'              => 'color',
					'default'           => '#2271b1',
					'custom_attributes' => array(
						apply_filters( 'alg_download_plugins_settings', 'disabled' ) => apply_filters( 'alg_download_plugins_settings', 'disabled' ),
						'style' => 'width:27px;height:27px',
					),
				),
				array(
					'title'             => __( 'Font weight', 'download-plugins-dashboard' ),
					'id'                => 'download_plugin_btn_font_weight',
					'type'              => 'text',
					'default'           => '400',
					'custom_attributes' => array(
						apply_filters( 'alg_download_plugins_settings', 'disabled' ) => apply_filters( 'alg_download_plugins_settings', 'disabled' ),
						'class' => 'small-text',
					),
				),
				array(
					'title'             => __( 'Text', 'download-plugins-dashboard' ),
					'id'                => 'download_plugin_btn_text',
					'type'              => 'text',
					'default'           => __( 'Download ZIP', 'download-plugins-dashboard' ),
					'custom_attributes' => array(
						apply_filters( 'alg_download_plugins_settings', 'disabled' ) => apply_filters( 'alg_download_plugins_settings', 'disabled' ),
						'class' => 'regular-text',
					),
				),

				// Download With Settings.
				array(
					'title' => __( 'Download With Settings', 'download-plugins-dashboard' ),
					'id'    => 'with_settings_title',
					'type'  => 'title',
					'desc'  => apply_filters( 'alg_download_plugins_settings', $this->get_available_in_pro_version_html() ) .
						'<p style="font-weight:400">' .
							__( 'Download a plugin together with its settings. Upload the ZIP on another site as usual, activate the plugin, and it is already set up. The other site does not need this plugin.', 'download-plugins-dashboard' ) .
						'</p><p style="font-weight:400">' .
							__( 'This is not 100% guaranteed to work with every plugin: some keep settings in their own database tables or in posts, which are not included. You see the list of settings before the download.', 'download-plugins-dashboard' ) .
						'</p>',
				),
				array(
					'title'             => __( 'Show link', 'download-plugins-dashboard' ),
					'desc'              => sprintf(
						'<p class="description">%s</p>',
						__( 'Adds the "Download with settings" link to each plugin on the "Plugins" page.', 'download-plugins-dashboard' )
					),
					'id'                => 'with_settings_link',
					'type'              => 'select_yes_no',
					'default'           => 'yes',
					'custom_attributes' => array(
						apply_filters( 'alg_download_plugins_settings', 'disabled' ) => apply_filters( 'alg_download_plugins_settings', 'disabled' ),
					),
				),

				// Periodical Downloads - Plugins.
				array(
					'title' => __( 'Periodical Downloads - Plugins', 'download-plugins-dashboard' ),
					'id'    => 'periodical_plugins_downloads_title',
					'type'  => 'title',
					'desc'  => apply_filters( 'alg_download_plugins_settings', $this->get_available_in_pro_version_html() ),
				),
				array(
					'title'             => __( 'Download frequency', 'download-plugins-dashboard' ),
					'id'                => 'plugins_bulk_period',
					'type'              => 'select',
					'default'           => '',
					'options'           => $period_options,
					'desc'              => (
						apply_filters(
							'alg_download_plugins_settings',
							'<em>' .
								sprintf(
									/* Translators: %s: Option list. */
									__( 'Possible options: %s.', 'download-plugins-dashboard' ),
									implode(
										'; ',
										$period_options
									)
								) .
							'</em>',
							'plugins_bulk_period'
						) . ' ' .
						'<p class="description">' .
							__( 'Please note that this won\'t include "Must-Use", "Drop-in" and "Single File" plugins.', 'download-plugins-dashboard' ) . ' ' .
							__( 'However, you can download them from "Plugins" page directly.', 'download-plugins-dashboard' ) .
						'</p>'
					),
					'custom_attributes' => apply_filters( 'alg_download_plugins_settings', 'disabled' ),
				),
				array(
					'title'             => __( 'Status', 'download-plugins-dashboard' ),
					'id'                => 'plugins_status',
					'type'              => 'multiselect',
					'default'           => array( 'active', 'inactive' ),
					'options'           => array(
						'active'   => __( 'Active plugins', 'download-plugins-dashboard' ),
						'inactive' => __( 'Inactive (disabled) plugins', 'download-plugins-dashboard' ),
					),
					'desc'              => sprintf(
						'<p class="description">%s</p>',
						__( 'Selects which plugins will be included in periodical downloads.', 'download-plugins-dashboard' ) . ' ' .
						__( 'By default, all plugins are downloaded.', 'download-plugins-dashboard' )
					),
					'custom_attributes' => apply_filters( 'alg_download_plugins_settings', 'disabled' ),
				),
				array(
					'title'             => __( 'Downloads path', 'download-plugins-dashboard' ),
					'desc'              => sprintf(
						'<p class="description">%s</p>',
						__( 'Path for periodical plugins downloads.', 'download-plugins-dashboard' )
					),
					'id'                => 'plugins_bulk_dir',
					'type'              => 'text',
					'default'           => alg_download_plugins()->core->get_uploads_dir( 'plugins-archive' ),
					'custom_attributes' => apply_filters( 'alg_download_plugins_settings', 'disabled' ),
				),
				array(
					'title'             => __( 'Append date & time', 'download-plugins-dashboard' ),
					'desc'              => sprintf(
						'<p class="description">%s</p>',
						__( 'Appends download date & time to plugin ZIP filename.', 'download-plugins-dashboard' )
					),
					'id'                => 'plugins_append_date_time',
					'type'              => 'select_yes_no',
					'default'           => 'no',
					'custom_attributes' => apply_filters( 'alg_download_plugins_settings', 'disabled' ),
				),
				array(
					'title'             => __( 'Output file(s)', 'download-plugins-dashboard' ),
					'id'                => 'plugins_output_files',
					'type'              => 'select',
					'default'           => 'each',
					'options'           => array(
						'each' => __( 'Each plugin\'s zip', 'download-plugins-dashboard' ),
						'all'  => __( 'All plugins in single zip', 'download-plugins-dashboard' ),
						'both' => __( 'Each plugin\'s zip + All plugins in single zip', 'download-plugins-dashboard' ),
					),
					'desc'              => '<p class="description">' .
						sprintf(
							/* Translators: %s: Option list. */
							__( 'Possible options: %s.', 'download-plugins-dashboard' ),
							implode(
								'; ',
								array(
									__( 'Each plugin\'s zip', 'download-plugins-dashboard' ),
									__( 'All plugins in single zip', 'download-plugins-dashboard' ),
									__( 'Each plugin\'s zip + All plugins in single zip', 'download-plugins-dashboard' ),
								)
							)
						) .
					'</p>',
					'custom_attributes' => apply_filters( 'alg_download_plugins_settings', 'disabled' ),
				),
				array(
					'title'             => __( 'Single ZIP file name', 'download-plugins-dashboard' ),
					'desc'              => sprintf(
						'<p class="description">%s</p>',
						__( 'Sets the name of the single ZIP file when all plugins are downloaded in a single archive.', 'download-plugins-dashboard' )
					),
					'id'                => 'plugins_single_zip_file_name',
					'type'              => 'text',
					'default'           => 'plugins',
					'custom_attributes' => apply_filters( 'alg_download_plugins_settings', 'disabled' ),
				),
				array(
					'title'             => __( 'Keep the last N archives', 'download-plugins-dashboard' ),
					'id'                => 'plugins_keep_last_archives',
					'type'              => 'number',
					'default'           => '-1',
					'desc'              => sprintf(
						'<p class="description">%s %s</p>',
						__( 'Keeps only the last N archives in the downloads path. Set to -1 to keep all archives.', 'download-plugins-dashboard' ),
						sprintf(
							/* Translators: %1$s: Option title; %2$s: Option value; %3$s: Option title. */
							__( 'Only works when the %1$s option is set to %2$s and the %3$s option is enabled.', 'download-plugins-dashboard' ),
							'<strong>Output file(s)</strong>',
							'<code>All plugins in single zip</code>',
							'<strong>Append date & time</strong>'
						)
					),
					'custom_attributes' => apply_filters( 'alg_download_plugins_settings', 'disabled', 'plugins_keep_last_archives' ),
				),

				// Periodical Downloads - Themes.
				array(
					'title' => __( 'Periodical Downloads - Themes', 'download-plugins-dashboard' ),
					'id'    => 'periodical_themes_downloads_title',
					'type'  => 'title',
					'desc'  => apply_filters( 'alg_download_plugins_settings', $this->get_available_in_pro_version_html() ),
				),
				array(
					'title'             => __( 'Download frequency', 'download-plugins-dashboard' ),
					'id'                => 'themes_bulk_period',
					'type'              => 'select',
					'default'           => '',
					'options'           => $period_options,
					'desc'              => apply_filters(
						'alg_download_plugins_settings',
						'<em>' .
							sprintf(
								/* Translators: %s: Option list. */
								__( 'Possible options: %s.', 'download-plugins-dashboard' ),
								implode(
									'; ',
									$period_options
								)
							) .
						'</em>',
						'themes_bulk_period'
					),
					'custom_attributes' => apply_filters( 'alg_download_plugins_settings', 'disabled' ),
				),
				array(
					'title'             => __( 'Status', 'download-plugins-dashboard' ),
					'id'                => 'themes_status',
					'type'              => 'multiselect',
					'default'           => array( 'active', 'inactive' ),
					'options'           => array(
						'active'   => __( 'Active themes', 'download-plugins-dashboard' ),
						'inactive' => __( 'Inactive themes', 'download-plugins-dashboard' ),
					),
					'desc'              => sprintf(
						'<p class="description">%s</p>',
						__( 'Selects which themes will be included in periodical downloads.', 'download-plugins-dashboard' ) . ' ' .
						__( 'By default, all themes are downloaded.', 'download-plugins-dashboard' )
					),
					'custom_attributes' => apply_filters( 'alg_download_plugins_settings', 'disabled' ),
				),
				array(
					'title'             => __( 'Downloads path', 'download-plugins-dashboard' ),
					'desc'              => sprintf(
						'<p class="description">%s</p>',
						__( 'Path for periodical themes downloads.', 'download-plugins-dashboard' )
					),
					'id'                => 'themes_bulk_dir',
					'type'              => 'text',
					'default'           => alg_download_plugins()->core->get_uploads_dir( 'themes-archive' ),
					'custom_attributes' => apply_filters( 'alg_download_plugins_settings', 'disabled' ),
				),
				array(
					'title'             => __( 'Append date & time', 'download-plugins-dashboard' ),
					'desc'              => sprintf(
						'<p class="description">%s</p>',
						__( 'Appends download date & time to theme ZIP filename.', 'download-plugins-dashboard' )
					),
					'id'                => 'themes_append_date_time',
					'type'              => 'select_yes_no',
					'default'           => 'no',
					'custom_attributes' => apply_filters( 'alg_download_plugins_settings', 'disabled' ),
				),
				array(
					'title'             => __( 'Output file(s)', 'download-plugins-dashboard' ),
					'id'                => 'themes_output_files',
					'type'              => 'select',
					'default'           => 'each',
					'options'           => array(
						'each' => __( 'Each theme\'s zip', 'download-plugins-dashboard' ),
						'all'  => __( 'All themes in single zip', 'download-plugins-dashboard' ),
						'both' => __( 'Each theme\'s zip + All themes in single zip', 'download-plugins-dashboard' ),
					),
					'desc'              => '<p class="description">' .
						sprintf(
							/* Translators: %s: Option list. */
							__( 'Possible options: %s.', 'download-plugins-dashboard' ),
							implode(
								'; ',
								array(
									__( 'Each theme\'s zip', 'download-plugins-dashboard' ),
									__( 'All themes in single zip', 'download-plugins-dashboard' ),
									__( 'Each theme\'s zip + All themes in single zip', 'download-plugins-dashboard' ),
								)
							)
						) .
					'</p>',
					'custom_attributes' => apply_filters( 'alg_download_plugins_settings', 'disabled' ),
				),
				array(
					'title'             => __( 'Single ZIP file name', 'download-plugins-dashboard' ),
					'desc'              => sprintf(
						'<p class="description">%s</p>',
						__( 'Sets the name of the single ZIP file when all themes are downloaded in a single archive.', 'download-plugins-dashboard' )
					),
					'id'                => 'themes_single_zip_file_name',
					'type'              => 'text',
					'default'           => 'themes',
					'custom_attributes' => apply_filters( 'alg_download_plugins_settings', 'disabled' ),
				),
				array(
					'title'             => __( 'Keep the last N archives', 'download-plugins-dashboard' ),
					'id'                => 'themes_keep_last_archives',
					'type'              => 'number',
					'default'           => '-1',
					'desc'              => sprintf(
						'<p class="description">%s %s</p>',
						__( 'Keeps only the last N archives in the downloads path. Set to -1 to keep all archives.', 'download-plugins-dashboard' ),
						sprintf(
							/* Translators: %1$s: Option title; %2$s: Option value; %3$s: Option title. */
							__( 'Only works when the %1$s option is set to %2$s and the %3$s option is enabled.', 'download-plugins-dashboard' ),
							'<strong>Output file(s)</strong>',
							'<code>All themes in single zip</code>',
							'<strong>Append date & time</strong>'
						)
					),
					'custom_attributes' => apply_filters( 'alg_download_plugins_settings', 'disabled', 'themes_keep_last_archives' ),
				),
			);

			return apply_filters( 'alg_download_plugins_settings_fields', $settings );
		}

		/**
		 * Get table HTML.
		 *
		 * @version 2.1.0
		 * @since   1.2.0
		 *
		 * @param array $data Table data.
		 * @param array $args Table arguments.
		 */
		public function get_table_html( $data, $args = array() ) {
			$defaults    = array(
				'table_class'        => '',
				'table_style'        => '',
				'row_styles'         => '',
				'table_heading_type' => 'horizontal',
				'columns_classes'    => array(),
				'columns_styles'     => array(),
			);
			$args        = array_merge( $defaults, $args );
			$table_class = ( '' == $args['table_class'] ? '' : ' class="' . $args['table_class'] . '"' );
			$table_style = ( '' == $args['table_style'] ? '' : ' style="' . $args['table_style'] . '"' );
			$row_styles  = ( '' == $args['row_styles'] ? '' : ' style="' . $args['row_styles'] . '"' );
			$html        = '';
			$html       .= '<table' . $table_class . $table_style . '>';
			$html       .= '<tbody>';
			foreach ( $data as $row ) {
				$html              .= '<tr' . $row_styles . '>';
				$column_class_title = $this->get_column_class( $args['columns_classes'], 'title' );
				$column_class_value = $this->get_column_class( $args['columns_classes'], 'value' );
				$column_style_title = $this->get_column_style( $args['columns_styles'], 'title' );
				$column_style_value = $this->get_column_style( $args['columns_styles'], 'value' );
				if ( $row['one_col'] ) {
					$html .= '<th style="padding-top:0px;padding-bottom:10px" ' . $column_class_title . $column_style_title . ' colspan="2">' . $row['title'] . $row['value'] . '</th>';
				} else {
					$html .= '<th ' . $column_class_title . $column_style_title . '>' . $row['title'] . '</th>';
					$html .= '<td ' . $column_class_value . $column_style_value . '>' . $row['value'] . '</td>';
				}
				$html .= '</tr>';
			}
			$html .= '</tbody>';
			$html .= '</table>';

			return $html;
		}

		/**
		 * Get column class.
		 *
		 * @version 1.8.9
		 * @since   1.8.9
		 *
		 * @param array  $column_classes Column classes.
		 * @param string $type           Type.
		 *
		 * @return string
		 */
		public function get_column_class( $column_classes, $type ) {
			$column_number = 'title' === $type ? $column_number = 0 : 1;
			$column_class  = ( ! empty( $column_classes[ $column_number ] ) ? ' class="' . $column_classes[ $column_number ] . '"' : '' );

			return $column_class;
		}

		/**
		 * Get column style.
		 *
		 * @version 1.8.9
		 * @since   1.8.9
		 *
		 * @param array  $column_styles Column styles.
		 * @param string $type          Type.
		 *
		 * @return string
		 */
		public function get_column_style( $column_styles, $type ) {
			$column_number = 'title' === $type ? $column_number = 0 : 1;
			$column_style  = ( ! empty( $column_styles[ $column_number ] ) ? ' style="' . $column_styles[ $column_number ] . '"' : '' );

			return $column_style;
		}
	}

endif;

return new Alg_Download_Plugins_Settings();
