<?php
/**
 * The base configuration for WordPress
 *
 * The wp-config.php creation script uses this file during the installation.
 * You don't have to use the website, you can copy this file to "wp-config.php"
 * and fill in the values.
 *
 * This file contains the following configurations:
 *
 * * Database settings
 * * Secret keys
 * * Database table prefix
 * * ABSPATH
 *
 * @link https://developer.wordpress.org/advanced-administration/wordpress/wp-config/
 *
 * @package WordPress
 */

// ** Database settings - You can get this info from your web host ** //
/** The name of the database for WordPress */
define( 'DB_NAME', 'netvisionkst_sklep-kotlostal' );

/** Database username */
define( 'DB_USER', 'netvisionkst_sklep-kotlostal' );

/** Database password */
define( 'DB_PASSWORD', 'Fcp123!@#!@#' );

/** Database hostname */
define( 'DB_HOST', 'mariadb118.netvisionkst.nazwa.pl' );

/** Database charset to use in creating database tables. */
define( 'DB_CHARSET', 'utf8mb4' );

/** The database collate type. Don't change this if in doubt. */
define( 'DB_COLLATE', '' );

/**#@+
 * Authentication unique keys and salts.
 *
 * Change these to different unique phrases! You can generate these using
 * the {@link https://api.wordpress.org/secret-key/1.1/salt/ WordPress.org secret-key service}.
 *
 * You can change these at any point in time to invalidate all existing cookies.
 * This will force all users to have to log in again.
 *
 * @since 2.6.0
 */
define( 'AUTH_KEY',         '6^C38G0W9;;0efUe7MRlK%Mt{8Y6Ygu=2QkQ7s8@`rny<V nqi!5}G.C63s<fe!1' );
define( 'SECURE_AUTH_KEY',  ' FaPPL@R^Dfb=ESL< lN_Pf}-,1Pd(hmf5B@l(zg)5!BS,l1g_Emk%f4iiqsd`g(' );
define( 'LOGGED_IN_KEY',    'UAF>]&wPy;b|$5A1!aHR={]161teOWB%(20G`T}ZS=oH$-_,B;H(xS-dTq<^/,!9' );
define( 'NONCE_KEY',        'c@XT8mm y  Z04am}ccd[0(xdrDG=8on{t1uDFPNPR?1W;*0!doA.`qwbBlby@wN' );
define( 'AUTH_SALT',        'XMC/N_$#M]#u%j~Z&V`XMA{=)_31lGH 33*Gmu,?$aTd@)v`jZ{]ScmWVZn}7}FJ' );
define( 'SECURE_AUTH_SALT', ']C,z3U4RA9+bov9U&[bp8XR+@YeZR:~VQrCyU/mwu$}JjU__:U83-vJ45sD&8P~_' );
define( 'LOGGED_IN_SALT',   '-RKRzgFr-mhipaQ*8kWC0tu(_I*#^hLH,:PLTN?LP<wiglO=%NN.=20a;u;RXP3s' );
define( 'NONCE_SALT',       '}D ZNnM#T&RrCLTwaOtGkTl~,G_mC!e{=w)Em.9%0PfkW~ag4aNV&U,Ze*!tKu4j' );

/**#@-*/

/**
 * WordPress database table prefix.
 *
 * You can have multiple installations in one database if you give each
 * a unique prefix. Only numbers, letters, and underscores please!
 *
 * At the installation time, database tables are created with the specified prefix.
 * Changing this value after WordPress is installed will make your site think
 * it has not been installed.
 *
 * @link https://developer.wordpress.org/advanced-administration/wordpress/wp-config/#table-prefix
 */
$table_prefix = 'wp_';

/**
 * For developers: WordPress debugging mode.
 *
 * Change this to true to enable the display of notices during development.
 * It is strongly recommended that plugin and theme developers use WP_DEBUG
 * in their development environments.
 *
 * For information on other constants that can be used for debugging,
 * visit the documentation.
 *
 * @link https://developer.wordpress.org/advanced-administration/debug/debug-wordpress/
 */
define( 'WP_DEBUG', false );

/* Add any custom values between this line and the "stop editing" line. */



/* That's all, stop editing! Happy publishing. */

/** Absolute path to the WordPress directory. */
if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', __DIR__ . '/' );
}

/** Sets up WordPress vars and included files. */
require_once ABSPATH . 'wp-settings.php';
