<?php
/**
 * Dependencies and version of the script of the block in the editor ( index.js ), read by register_block_type().
 *
 * @package StyleSwitch
 */

defined( 'ABSPATH' ) || exit;

return array(
	'dependencies' => array( 'wp-block-editor', 'wp-blocks', 'wp-components', 'wp-element', 'wp-i18n', 'wp-server-side-render' ),
	'version'      => \StyleSwitch\VERSION,
);
