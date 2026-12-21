<?php

declare( strict_types = 1 );

/**
 * PHPUnit bootstrap.
 *
 * @package OldPostNotice
 */

if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', __DIR__ . '/../' );
}

if ( ! defined( 'OLD_POST_NOTICE_PLUGIN_BASENAME' ) ) {
	define( 'OLD_POST_NOTICE_PLUGIN_BASENAME', 'old-post-notice/old-post-notice.php' );
}

if ( ! defined( 'OLD_POST_NOTICE_PLUGIN_DIR_PATH' ) ) {
	define( 'OLD_POST_NOTICE_PLUGIN_DIR_PATH', dirname( __DIR__ ) . '/' );
}

if ( ! defined( 'OLD_POST_NOTICE_PLUGIN_DIR_URL' ) ) {
	define( 'OLD_POST_NOTICE_PLUGIN_DIR_URL', 'http://example.com/wp-content/plugins/old-post-notice/' );
}

if ( ! defined( 'OLD_POST_NOTICE_PLUGIN_VERSION' ) ) {
	define( 'OLD_POST_NOTICE_PLUGIN_VERSION', '2.4.0' );
}

require_once dirname( __DIR__ ) . '/vendor/autoload.php';
