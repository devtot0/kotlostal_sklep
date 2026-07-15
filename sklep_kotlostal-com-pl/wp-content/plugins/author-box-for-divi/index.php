<?php
/*
Plugin Name: Author Box WP Lens
Plugin URI: https://wordpress.org/plugins/author-box-for-divi/
Description: A plugin which provides an author box for your WordPress blog.
Version: 2.1.6
Text Domain: author-box-for-divi
Domain Path: /languages
Author: Netrr
Author URI: https://netrr.com
*/

class ABFD
{
	static $social_networks;
	static $is_pro = false;

	static function load()
	{
		self::$social_networks = include 'social-networks.php';

		// activate hook
		register_activation_hook(__FILE__, array('ABFD', 'activate'));

		add_action('init', function () {
			global $allowedtags;
			$allowedtags['a']['target'] = true;
		}, 0);

		add_action('plugins_loaded', array('ABFD', 'plugins_loaded'));
		add_filter('plugin_action_links_' . plugin_basename(__FILE__), array('ABFD', 'plugin_action_links'));
		add_action('admin_notices', array('ABFD', 'admin_notice'));
		add_action('wp_ajax_abfd_dismiss_notice', array('ABFD', 'dismiss_notice'));
		add_action('wp_ajax_abfd_dismiss_notice_rating', array('ABFD', 'dismiss_notice_rating'));

		if (is_admin()) {
			add_action('admin_init', array('ABFD', 'admin_init'));
			add_action('admin_menu', array('ABFD', 'admin_menu'));
			add_action('admin_enqueue_scripts', array('ABFD', 'wp_admin_enqueue_scripts'));
			add_action('personal_options_update', array('ABFD', 'abfd_user_save'));
			add_action('edit_user_profile_update', array('ABFD', 'abfd_user_save'));
			add_action('show_user_profile', array('ABFD', 'abfd_user_page'));
			add_action('edit_user_profile', array('ABFD', 'abfd_user_page'));
			// add ajax action abfd_preview to admin
			add_action('wp_ajax_abfd_preview', array('ABFD', 'abfd_refresh_preview'));
		} else {
			add_action('wp_enqueue_scripts', array('ABFD', 'wp_enqueue_scripts'));
			add_action('the_content', array('ABFD', 'the_content'), PHP_INT_MAX);
		}
		add_action('wp_head', array('ABFD', 'wp_head'), PHP_INT_MAX);
		add_action('admin_head', array('ABFD', 'wp_head'), PHP_INT_MAX);
	}

	// activate function just to reset the dismiss notice option
	static function activate()
	{
		delete_option('abfd-dismiss-notice');
		delete_option('abfd-dismiss-notice-rating');
	}

	static function plugins_loaded()
	{
		// use ABWLPro::is_pro if class exists, otherwise return false
		self::$is_pro = class_exists('ABWLPro') ? ABWLPro::is_pro() : false;

		load_plugin_textdomain('author-box-for-divi', false, dirname(plugin_basename(__FILE__)) . '/languages');

		// migrate old networks
		$has_migrated = get_option('abfd-option-migrate-old-networks', false);
		if (!$has_migrated) {
			self::migrate_old_networks();
			update_option('abfd-option-migrate-old-networks', true);
		}
	}

	/**
	 * License tab debug block. Enable in wp-config.php: define('ABFD_LICENSE_DEBUG', true);
	 *
	 * @return bool
	 */
	static function license_debug_enabled()
	{
		return current_user_can('manage_options') && defined('ABFD_LICENSE_DEBUG') && ABFD_LICENSE_DEBUG;
	}

	/**
	 * Lines for copy-paste support (keys masked).
	 *
	 * @return string[]
	 */
	static function get_license_debug_lines()
	{
		$key = (string) get_option('abfd-option-license-key', '');
		$enddate = (string) get_option('abfd-option-license-enddate', '');
		$key_len = strlen($key);
		if ($key_len === 0) {
			$masked = '(empty)';
		} elseif ($key_len <= 8) {
			$masked = str_repeat('*', $key_len) . ' (len=' . $key_len . ')';
		} else {
			$masked = substr($key, 0, 4) . '…' . substr($key, -4) . ' (len=' . $key_len . ')';
		}

		$ts_end = $enddate !== '' ? strtotime($enddate) : false;
		$lines = array(
			'ABFD::$is_pro (set on plugins_loaded): ' . (self::$is_pro ? 'true' : 'false'),
			'class_exists(ABWLPro): ' . (class_exists('ABWLPro') ? 'true' : 'false'),
		);

		if (class_exists('ABWLPro')) {
			$lines[] = 'ABWLPro::is_pro() (current): ' . (ABWLPro::is_pro() ? 'true' : 'false');
			if (ABWLPro::$debug_is_pro_at_load === null) {
				$lines[] = 'ABWLPro::$debug_is_pro_at_load: null (unexpected — define ABFD_LICENSE_DEBUG before Pro load?)';
			} else {
				$lines[] = 'ABWLPro::$debug_is_pro_at_load: ' . (ABWLPro::$debug_is_pro_at_load ? 'true' : 'false');
			}
		}

		$lines[] = 'option abfd-option-license-key: ' . $masked;
		$lines[] = 'option abfd-option-license-enddate (raw): ' . ($enddate === '' ? '(empty)' : $enddate);
		$lines[] = 'strtotime(enddate): ' . ($ts_end === false ? 'false' : (string) (int) $ts_end);
		$lines[] = 'current_time(timestamp): ' . (string) (int) current_time('timestamp');
		$lines[] = 'current_time(mysql): ' . current_time('mysql');
		$tz = function_exists('wp_timezone_string') ? wp_timezone_string() : '';
		$lines[] = 'wp_timezone_string: ' . ($tz !== '' ? $tz : '(default)');
		$lines[] = 'timezone_string option: ' . ((string) get_option('timezone_string', '') !== '' ? (string) get_option('timezone_string', '') : '(empty)');
		$lines[] = 'gmt_offset option: ' . (string) get_option('gmt_offset', '0');

		$home = home_url();
		$site = site_url();
		$lines[] = 'home_url: ' . $home;
		$lines[] = 'home host: ' . (string) parse_url($home, PHP_URL_HOST);
		$lines[] = 'site_url: ' . $site;
		$lines[] = 'site host (used as domain in Pro validate_license): ' . (string) parse_url($site, PHP_URL_HOST);
		$lines[] = 'is_ssl: ' . (is_ssl() ? 'true' : 'false');

		$lines[] = 'wp_using_ext_object_cache: ' . (wp_using_ext_object_cache() ? 'true' : 'false');
		$lines[] = 'PHP_VERSION: ' . PHP_VERSION;
		$lines[] = 'WordPress: ' . get_bloginfo('version');

		$free_file = __FILE__;
		$free_data = get_file_data($free_file, array('Version' => 'Version'), 'plugin');
		$lines[] = 'Author Box (free) plugin version: ' . (isset($free_data['Version']) ? $free_data['Version'] : '?');

		$pro_file = dirname($free_file) . '/../author-box-wp-lens-pro/index.php';
		if (is_readable($pro_file)) {
			$pro_data = get_file_data($pro_file, array('Version' => 'Version'), 'plugin');
			$lines[] = 'Author Box Pro plugin file version: ' . (isset($pro_data['Version']) ? $pro_data['Version'] : '?');
		} else {
			$lines[] = 'Author Box Pro plugin file: (not found at sibling author-box-wp-lens-pro/index.php)';
		}

		$lines[] = 'is_multisite: ' . (is_multisite() ? 'true' : 'false');
		if (is_multisite()) {
			$lines[] = 'current_blog_id: ' . (string) get_current_blog_id();
		}

		$lines[] = 'active_plugins (order): ' . implode(', ', (array) get_option('active_plugins', array()));

		$lines[] = '';
		$lines[] = '---';
		$lines[] = 'Note: pre_set_site_transient_update_plugins may call check_license_validity() with source=cron;';
		$lines[] = 'AJAX validate uses source=settings. Both use parse_url(site_url(), PHP_URL_HOST) for domain.';

		return $lines;
	}

	static function migrate_old_networks()
	{
		global $wpdb;
		$old_networks = array(
			'facebook' => 'facebook-f',
			'twitter' => 'x-twitter',
			'linkedin' => 'linkedin-in',
			'pinterest' => 'pinterest-p',
			'vimeo' => 'vimeo-v'
		);

		foreach ($old_networks as $old => $new) {
			// Get all user IDs where the old network key exists and the new network key does not
			$user_ids = $wpdb->get_col($wpdb->prepare(
				"SELECT user_id FROM $wpdb->usermeta WHERE meta_key = %s AND meta_value != '' AND user_id NOT IN (
					SELECT user_id FROM $wpdb->usermeta WHERE meta_key = %s
				)",
				'abfd-user-social-networks-' . $old,
				'abfd-user-social-networks-' . $new
			));

			// update all keys old to new for all user_ids using a single query
			if (!empty($user_ids)) {
				$wpdb->query($wpdb->prepare(
					"UPDATE $wpdb->usermeta SET meta_key = %s WHERE meta_key = %s AND user_id IN (" . implode(',', $user_ids) . ")",
					'abfd-user-social-networks-' . $new,
					'abfd-user-social-networks-' . $old
				));
			}
		}
	}

	static function admin_menu()
	{
		add_menu_page(__('Author Box WP Lens', 'author-box-for-divi'), __('Author Box WP Lens', 'author-box-for-divi'), 'manage_options', 'abfd', array('ABFD', 'abfd_menu_page'));

		if (!self::$is_pro) {
			add_submenu_page(
				'abfd',
				__('Settings', 'author-box-for-divi'),
				__('Settings', 'author-box-for-divi'),
				'manage_options',
				'abfd',
				array('ABFD', 'abfd_menu_page')
			);
			add_submenu_page(
				'abfd',
				__('Upgrade to Pro', 'author-box-for-divi'),
				'<span style="color: #1abc9c; font-weight: bold;">' . __('Upgrade to Pro', 'author-box-for-divi') . '</span>',
				'manage_options',
				'abfd-upgrade',
				function() {
				}
			);
		}
	}

	static function plugin_action_links($links)
	{
		$settings_link = '<a href="' . admin_url('admin.php?page=abfd') . '">' . __('Settings', 'author-box-for-divi') . '</a>';
		array_unshift($links, $settings_link);
		if (!self::$is_pro) {
			$upgrade_link = '<a href="https://wplens.com" style="color: #1abc9c; font-weight: bold;">' . __('Upgrade to Pro', 'author-box-for-divi') . '</a>';
			array_unshift($links, $upgrade_link);
		}
		return $links;
	}

	static function admin_notice()
	{
		if (!self::$is_pro && !get_option('abfd-dismiss-notice')) {
			?>
			<div class="notice notice-info is-dismissible" id="abfd-notice">
				<p>
					<?php _e('Author Box WP Lens is a free plugin. For more features and customization options, check out the Pro version.', 'author-box-for-divi'); ?>
					<a href="https://wplens.com" target="_blank"><?php _e('Upgrade to Pro', 'author-box-for-divi'); ?></a>
				</p>
			</div>
			<script>
				jQuery(document).on('click', '#abfd-notice .notice-dismiss', function() {
					jQuery.post(ajaxurl, {
						action: 'abfd_dismiss_notice'
					});
				});
			</script>
			<?php
		}

		if (!self::$is_pro && !get_option('abfd-dismiss-notice-rating')) {
			?>
			<div class="notice notice-info is-dismissible" id="abfd-notice-rating">
    <p>
        <?php
            printf(
                __('Do you enjoy using the Author Box WP Lens plugin? A %s5-star rating on WordPress.org%s would be great!', 'author-box-for-divi'),
                '<a href="https://wordpress.org/support/plugin/author-box-for-divi/reviews/?filter=5#new-post" target="_blank">', '</a>'
            );
        ?>
    </p>
</div>
			<script>
				jQuery(document).on('click', '#abfd-notice-rating .notice-dismiss', function() {
					jQuery.post(ajaxurl, {
						action: 'abfd_dismiss_notice_rating'
					});
				});
			</script>
			<?php
		}
	}

	static function dismiss_notice()
	{
		update_option('abfd-dismiss-notice', true);
		wp_die();
	}

	static function dismiss_notice_rating()
	{
		update_option('abfd-dismiss-notice-rating', true);
		wp_die();
	}

	static function sanitize_bool_option($value)
	{
		if (is_array($value)) {
			return false;
		}
		return empty($value) || $value === 'false' ? false : 1;
	}

	static function sanitize_absint_option($value)
	{
		if (is_array($value)) {
			return 0;
		}
		return absint($value);
	}

	static function sanitize_color_option($value)
	{
		if (is_array($value)) {
			return '';
		}
		$value = sanitize_text_field(stripslashes((string) $value));
		return sanitize_hex_color($value) ?: '';
	}

	static function sanitize_font_option($value)
	{
		if (is_array($value)) {
			return '';
		}
		$value = sanitize_text_field(stripslashes((string) $value));
		return preg_match('/^[A-Za-z0-9 \-]+$/', $value) ? $value : '';
	}

	static function sanitize_rel_options($values)
	{
		$allowed = array('nofollow', 'noopener', 'noreferrer', 'sponsored', 'ugc', 'alternate', 'author', 'bookmark', 'external', 'help', 'license', 'next', 'prev', 'search', 'tag');
		$values = is_array($values) ? $values : array();
		return array_values(array_intersect(array_map('sanitize_key', $values), $allowed));
	}

	static function sanitize_post_type_options($values)
	{
		$values = is_array($values) ? $values : array();
		$public_post_types = get_post_types(array('public' => true), 'names');
		return array_values(array_intersect(array_map('sanitize_key', $values), $public_post_types));
	}

	static function sanitize_category_options($values)
	{
		$values = is_array($values) ? $values : array();
		return array_values(array_filter(array_map('absint', $values)));
	}

	static function sanitize_select_option($value, $allowed, $default)
	{
		if (is_array($value)) {
			return $default;
		}
		$value = sanitize_key($value);
		return in_array($value, $allowed, true) ? $value : $default;
	}

	static function sanitize_settings_option($key, $value)
	{
		$scalar_value = is_array($value) ? '' : $value;

		switch ($key) {
			case 'abfd-option-profile-picture-link':
			case 'abfd-option-author-name-link':
				return esc_url_raw(stripslashes((string) $scalar_value));
			case 'abfd-option-disable-on-post-types':
				return self::sanitize_post_type_options($value);
			case 'abfd-option-exclude-categories':
				return self::sanitize_category_options($value);
			case 'abfd-option-link-attributes':
				return self::sanitize_rel_options($value);
			case 'abfd-option-new-tab':
			case 'abfd-option-email-icon':
			case 'abfd-option-website-icon':
			case 'abfd-option-social-icon-as-original':
			case 'abfd-option-hyperlink-author-page':
			case 'abfd-option-guest-authors':
			case 'abfd-option-multiple-authors':
			case 'abfd-option-author-posts-page-link':
				return self::sanitize_bool_option($value);
			case 'abfd-option-border-radius':
			case 'abfd-option-border-size':
			case 'abfd-option-font-size':
			case 'abfd-option-profile-picture-border':
				return self::sanitize_absint_option($scalar_value);
			case 'abfd-option-text-color':
			case 'abfd-option-background-color':
			case 'abfd-option-border-color':
			case 'abfd-option-icon-color':
			case 'abfd-option-hyperlink-color':
			case 'abfd-option-profile-picture-border-color':
				return self::sanitize_color_option($scalar_value);
			case 'abfd-option-author-box-position':
				return self::sanitize_select_option($scalar_value, array('top', 'bottom'), 'bottom');
			case 'abfd-option-profile-picture-position':
				return self::sanitize_select_option($scalar_value, array('left', 'center', 'right'), 'left');
			case 'abfd-option-profile-picture-shape':
			case 'abfd-option-icon-shape':
				return self::sanitize_select_option($scalar_value, array('icon', 'square', 'circle'), 'icon');
			case 'abfd-option-font':
				return self::sanitize_font_option($scalar_value);
			case 'abfd-option-name-prefix':
				return sanitize_text_field(stripslashes((string) $scalar_value));
		}

		return null;
	}

	static function get_settings_option_keys()
	{
		return array(
			'abfd-option-name-prefix',
			'abfd-option-disable-on-post-types',
			'abfd-option-exclude-categories',
			'abfd-option-author-box-position',
			'abfd-option-new-tab',
			'abfd-option-link-attributes',
			'abfd-option-email-icon',
			'abfd-option-website-icon',
			'abfd-option-hyperlink-author-page',
			'abfd-option-profile-picture-link',
			'abfd-option-author-name-link',
			'abfd-option-multiple-authors',
			'abfd-option-guest-authors',
			'abfd-option-author-posts-page-link',
			'abfd-option-background-color',
			'abfd-option-border-color',
			'abfd-option-border-size',
			'abfd-option-border-radius',
			'abfd-option-profile-picture-position',
			'abfd-option-profile-picture-shape',
			'abfd-option-profile-picture-border-color',
			'abfd-option-profile-picture-border',
			'abfd-option-font',
			'abfd-option-font-size',
			'abfd-option-text-color',
			'abfd-option-hyperlink-color',
			'abfd-option-icon-shape',
			'abfd-option-icon-color',
			'abfd-option-social-icon-as-original',
		);
	}

	static function link_attrs_html($open_new_tab, $rel_values = array())
	{
		$attrs = '';
		if ($open_new_tab) {
			$attrs .= ' target="_blank"';
		}

		$rel_values = self::sanitize_rel_options($rel_values);
		if (!empty($rel_values)) {
			$attrs .= ' rel="' . esc_attr(implode(' ', $rel_values)) . '"';
		}

		return $attrs;
	}

	static function admin_init() {
		// Check if the current user has the required capability and if the request is for the abfd-upgrade page
		if (isset($_GET['page']) && $_GET['page'] == 'abfd-upgrade') {
			// Redirect to the plugin page
			wp_redirect('https://wplens.com');
			exit;
		}

		// save settings
		if (!empty($_POST['abfd-submit']) && isset($_POST['abfd-settings-nonce']) && wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['abfd-settings-nonce'])), 'abfd-settings')) {
			if (!current_user_can('manage_options')) {
				return;
			}

			$clear_when_absent = array(
				'abfd-option-disable-on-post-types',
				'abfd-option-exclude-categories',
				'abfd-option-link-attributes',
				'abfd-option-new-tab',
				'abfd-option-email-icon',
				'abfd-option-website-icon',
				'abfd-option-social-icon-as-original',
				'abfd-option-hyperlink-author-page',
				'abfd-option-guest-authors',
				'abfd-option-multiple-authors',
				'abfd-option-author-posts-page-link',
				'abfd-option-profile-picture-link',
				'abfd-option-author-name-link',
			);

			foreach (self::get_settings_option_keys() as $key) {
				if (!isset($_POST[$key]) && !in_array($key, $clear_when_absent, true)) {
					continue;
				}

				$value = isset($_POST[$key]) ? $_POST[$key] : '';
				$value = self::sanitize_settings_option($key, $value);

				if ($value === null) {
					continue;
				}

				if (!empty($value) || $value === 0 || $value === '0' || $value === false || is_array($value)) {
					update_option($key, $value);
				} else {
					delete_option($key);
				}
			}
		}
	}

	static function abfd_menu_page()
	{
		if (!empty($_POST['abfd-submit']) && current_user_can('manage_options') && isset($_POST['abfd-settings-nonce']) && wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['abfd-settings-nonce'])), 'abfd-settings')) {
			?>

			<div class="notice notice-success">
				<p>
					<?php _e('Settings Saved.', 'author-box-for-divi'); ?>
				</p>
			</div>
			<?php
		}

		$google_fonts = array(
			'Open Sans',
			'Roboto',
			'Lato',
			'Montserrat',
			'Oswald',
			'Poppins',
			'Raleway',
			'PT Sans',
			'Alegreya',
			'Source Sans Pro',
			'--',
			'Abel',
			'Alegreya Sans',
			'Alfa Slab One',
			'Amiri',
			'Anton',
			'Arimo',
			'Arvo',
			'Armata',
			'Assistant',
			'Asap',
			'Baloo 2',
			'Barlow',
			'Barlow Condensed',
			'Bebas Neue',
			'Bangers',
			'Bitter',
			'Cabin',
			'Cairo',
			'Catamaran',
			'Chakra Petch',
			'Chewy',
			'Cinzel',
			'Comfortaa',
			'Cormorant Garamond',
			'Crimson Text',
			'Dosis',
			'DM Sans',
			'Eczar',
			'Exo',
			'Exo 2',
			'Fira Mono',
			'Fira Sans',
			'Fjalla One',
			'Fredoka One',
			'Gothic A1',
			'Hammersmith One',
			'Heebo',
			'Hind',
			'IBM Plex Sans',
			'Inconsolata',
			'Istok Web',
			'Josefin Sans',
			'Kanit',
			'Karla',
			'Libre Baskerville',
			'Libre Franklin',
			'Lobster',
			'Lora',
			'Manrope',
			'Maven Pro',
			'Merriweather',
			'Mukta',
			'Muli',
			'Nanum Gothic',
			'Noto Sans',
			'Noto Sans JP',
			'Noto Sans KR',
			'Noto Serif',
			'Nunito',
			'Oxygen',
			'Pacifico',
			'Padauk',
			'Pathway Gothic One',
			'Playfair Display',
			'Prompt',
			'Public Sans',
			'Questrial',
			'Quicksand',
			'Rajdhani',
			'Rokkitt',
			'Rubik',
			'Saira',
			'Sarabun',
			'Secular One',
			'Signika',
			'Slabo 27px',
			'Sora',
			'Spectral',
			'Tajawal',
			'Teko',
			'Titillium Web',
			'Ubuntu',
			'Varela Round',
			'Vollkorn',
			'Work Sans',
			'Yanone Kaffeesatz',
			'Yeseva One',
			'Zilla Slab'
	);

		// include templates/settings.php
		include plugin_dir_path( __FILE__ ) . 'templates/settings.php';
	}

	static function abfd_user_page($profileuser)
	{
		$disable = get_user_meta($profileuser->ID, 'abfd-user-disable', true);

		// include templates/settings.php
		include plugin_dir_path( __FILE__ ) . 'templates/user_page.php';
	}

	static function abfd_user_save($user_id)
	{
		if (!isset($_POST['abfd-user-nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['abfd-user-nonce'])), 'abfd-user-profile')) {
			return;
		}

		if (!current_user_can('edit_user', $user_id)) {
			return;
		}

		if (isset($_POST['abfd-user-nonce'])) {
			foreach ($_POST as $key => $value) {
				if (strstr($key, 'abfd-user-') !== false) {
					$key = sanitize_key($key);
					if ($key === 'abfd-user-nonce') {
						continue;
					}

					if (is_array($value)) {
						continue;
					}

					if ($key == 'abfd-user-photograph' || strpos($key, 'abfd-user-social-networks-') === 0) {
						$value = esc_url_raw(stripslashes($value));
					} else {
						$value = sanitize_text_field(stripslashes($value));
					}

					if (!empty($value) || $value === 0 || $value === '0') {
						update_user_meta($user_id, $key, $value);
					} else {
						delete_user_meta($user_id, $key);
					}
				}
			}
		}
	}

	static function wp_enqueue_scripts()
	{
		wp_enqueue_style('abfd-author', plugin_dir_url( __FILE__ ) . 'css/author.css');
		// enqueue fontwesome free brands from cdn
		wp_enqueue_style('abfd-font-awesome', 'https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css');
	}

	static function wp_admin_enqueue_scripts($hook)
	{
		// Ensure that these scripts are only loaded on the abfq admin page and on posts
		$current_screen = get_current_screen();
		if (
			(isset($_GET['page']) && $_GET['page'] == 'abfd') ||
			($current_screen && ($current_screen->base === 'post' || $current_screen->base === 'post-new'))
		) {
			wp_enqueue_style('abfd-author', plugin_dir_url( __FILE__ ) . 'css/author.css');
			// Load the color picker
			wp_enqueue_style('wp-color-picker');
			wp_enqueue_script('wp-color-picker');
			// enqueue fontwesome free brands from cdn
			wp_enqueue_style('abfd-font-awesome', 'https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css');
		}

		// Enqueue select2 for Profile and Edit User pages
		if ($hook == 'profile.php' || $hook == 'user-edit.php' || $hook == 'post-new.php' || $hook == 'post.php') {
			wp_enqueue_media();
			wp_enqueue_style('abfd-author', plugin_dir_url( __FILE__ ) . 'css/author.css');
			wp_enqueue_style('select2', 'https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css');
			wp_enqueue_script('select2', 'https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js', array('jquery'));
			// enqueue fontwesome free brands from cdn
			wp_enqueue_style('abfd-font-awesome', 'https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css');
		}
	}

	static function the_content($content)
	{
		// if on Divi Builder, return the content
		if (is_admin() && isset($_GET['et_fb']) && $_GET['et_fb'] == '1') {
			return $content;
		}

		$html = self::get_current_page_author_box_html();

		if (!$html) {
			return $content;
		}

		// if is pro version, check the abfd-option-author-box-position option
		if (self::$is_pro) {
			$position = get_option('abfd-option-author-box-position', 'bottom');
			if ($position == 'top') {
				$content = $html . $content;
			} else {
				$content .= $html;
			}
		} else {
			$content .= $html;
		}

		return $content;
	}

	static function get_current_page_author_box_html( $users = false, $bypass_checks = false )
	{
		if( ! $bypass_checks && ! is_single() && ! is_page() ) {
			return false;
		}

		global $post;
		$user_id = $post->post_author;

		if( ! $bypass_checks ) {
			$disable_on_post_types = (array) get_option('abfd-option-disable-on-post-types', array());

			if (in_array($post->post_type, $disable_on_post_types)) {
				return false;
			}

			$exclude_categories = (array) get_option('abfd-option-exclude-categories', array());

			foreach ($exclude_categories as $category_id) {
				if (in_category($category_id, $post->ID)) {
					return false;
				}
			}
		}

		// get list of users from a filter, defaults to array with the post author
		if( ! $users ) {
			$users = apply_filters('abfd_authors', array($user_id), $post->ID);
		}

		$html = '';
		foreach ($users as $user_id) {
			if( empty($user_id) ) {
				continue;
			}
			if (!is_array($user_id)) {
				$disable = get_user_meta($user_id, 'abfd-user-disable', true);
				if ($disable == 'yes') {
					continue;
				}
			}

			$html .= self::get_author_box_html($user_id);
		}

		return empty($html) ? false : $html;
	}

	static function get_author_box_html($user_id, $settings = array()) {
		$fields = array();

		if('demo' === $user_id) {
			// DEMO User
			$author_link = 'https://wplens.com';
			$fields['photograph'] = plugin_dir_url( __FILE__ ) . 'images/alex-sample-profile-pic.jpg';
			$user = new stdClass();
			$user->ID = 'demo';
			$user->display_name = 'Alex Richmond';
			$user->description = 'Lorem ipsum dolor sit amet, consectetur adipiscing elit. Duis semper, ligula vulputate imperdiet rutrum, purus mauris tincidunt nulla, et ultricies mauris diam sit amet neque. Curabitur sollicitudin malesuada mattis. <a href="https://wplens.com/" target="_blank">Link</a> ut vel nisi quis erat condimentum interdum.';
			$user->user_email = 'alex.richmond@mail.com';
			$user->user_url = 'https://wplens.com';

			foreach (ABFD::$social_networks as $key => $value) {
				$meta_key = 'abfd-user-social-networks-' . $key;
				$meta_value = '#';
				$fields['social-networks'][$key] = esc_url($meta_value);
			}
		} else if( is_array($user_id)) { // for guest authors
			$author_link = $user_id['author_link'];
			$fields = $user_id['fields'];
			$user = $user_id['user'];
		} else {
			// Current User
			$user = get_user_by('id', $user_id);

			$fields['photograph'] = get_user_meta($user->ID, 'abfd-user-photograph', true);
			if(empty($fields['photograph'])) {
				$fields['photograph'] = get_avatar_url($user->user_email);
			}
			if (!empty($fields['photograph'])) {
				$fields['photograph'] = esc_url($fields['photograph']);
			}

			foreach (ABFD::$social_networks as $key => $value) {
				$meta_key = 'abfd-user-social-networks-' . $key;
				$meta_value = get_user_meta($user->ID, $meta_key, true);
				if (!empty($meta_value)) {
					$fields['social-networks'][$key] = esc_url($meta_value);
				}
			}
			$author_link = get_author_posts_url($user->ID);
		}

		$name_prefix = $settings['abfd-option-name-prefix'] ?? get_option('abfd-option-name-prefix', '');
		$icon_shape = $settings['abfd-option-icon-shape'] ?? get_option('abfd-option-icon-shape', 'icon');
		$icon_color = self::sanitize_color_option($settings['abfd-option-icon-color'] ?? get_option('abfd-option-icon-color', '#000000'));
		if (empty($icon_color)) {
			$icon_color = '#000000';
		}
		$icon_original = $settings['abfd-option-social-icon-as-original'] ?? get_option('abfd-option-social-icon-as-original', true);
		$email_icon = $settings['abfd-option-email-icon'] ?? get_option('abfd-option-email-icon', false);
		$website_icon = $settings['abfd-option-website-icon'] ?? get_option('abfd-option-website-icon', false);
		$open_new_tab = $settings['abfd-option-new-tab'] ?? get_option('abfd-option-new-tab', true);
		$link_attrs_options = array();
		if (self::$is_pro) {
			$link_attrs_options = $settings['abfd-option-link-attributes'] ?? get_option('abfd-option-link-attributes', array());
		}
		$link_attrs = self::link_attrs_html($open_new_tab, $link_attrs_options);

		$hyperlink_author_page = $settings['abfd-option-hyperlink-author-page'] ?? get_option('abfd-option-hyperlink-author-page', false);
		if(!$hyperlink_author_page) {
			$author_link = "#";
		}

		// Get custom link options (Pro features)
		$profile_picture_link = $settings['abfd-option-profile-picture-link'] ?? get_option('abfd-option-profile-picture-link', '');
		$author_name_link = $settings['abfd-option-author-name-link'] ?? get_option('abfd-option-author-name-link', '');

		// Determine final links based on priority
		$final_profile_link = !empty($profile_picture_link) ? $profile_picture_link : ($hyperlink_author_page ? $author_link : '#');
		$final_name_link = !empty($author_name_link) ? $author_name_link : ($hyperlink_author_page ? $author_link : '#');

		ob_start();
		include plugin_dir_path( __FILE__ ) . 'templates/author-box.php';
		$html = ob_get_clean();

		// remove all break lines
		$html = preg_replace('/\s+/', ' ', $html);

		return $html;
	}

	static function wp_head($settings = array())
	{
		$text_color = self::sanitize_color_option($settings['abfd-option-text-color'] ?? get_option('abfd-option-text-color'));
		$background_color = self::sanitize_color_option($settings['abfd-option-background-color'] ?? get_option('abfd-option-background-color'));
		$border_color = self::sanitize_color_option($settings['abfd-option-border-color'] ?? get_option('abfd-option-border-color'));
		$border_radius = self::sanitize_absint_option($settings['abfd-option-border-radius'] ?? get_option('abfd-option-border-radius'));

		$css = '';

		if (!empty($text_color)) {
			$css .= 'color: ' . $text_color . ';' . "\n";
		}

		if (!empty($background_color)) {
			$css .= 'background-color: ' . $background_color . ';' . "\n";
		}

		if (!empty($border_color)) {
			$css .= 'border-color: ' . $border_color . ';' . "\n";
		}

		if (!empty($border_radius)) {
			$css .= 'border-radius: ' . $border_radius . 'px;' . "\n";
		}

		if (!empty($css)) {
			?>
			<style id="abfd-custom-styles" type="text/css">
				.abfd-container {
					<?php echo $css; ?>
				}
			</style>
			<?php
		}

	}

	static function abfd_refresh_preview()
	{
		if (!current_user_can('manage_options')) {
			wp_send_json_error();
		}

		// unserialize post data
		$data = isset($_POST['data']) ? wp_unslash($_POST['data']) : '';
		parse_str($data, $settings);
		if (!isset($settings['abfd-settings-nonce']) || !wp_verify_nonce(sanitize_text_field($settings['abfd-settings-nonce']), 'abfd-settings')) {
			wp_send_json_error();
		}

		$html = self::get_author_box_html('demo', $settings);
		// get css from the custom styles
		ob_start();
		self::wp_head($settings);
		$css = ob_get_clean();
		// if pro, get the css from the custom styles
		$css_pro = '';
		if (self::$is_pro) {
			ob_start();
			ABWLPro::wp_head($settings);
			$css_pro = ob_get_clean();
		}

		$response = array(
			'html' => $html,
			'css' => $css,
			'css_pro' => $css_pro
		);

		wp_send_json($response);
		wp_die();
	}
}

ABFD::load();

