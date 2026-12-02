<?php
/**
 * Unified Auth template adapter for logged-out My Account routes (`?auth=register|forgot|reset|verify`).
 *
 * @package ArchonDigital\ClientPortal
 */

defined( 'ABSPATH' ) || exit;

// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Output escaped inside AuthViews.
echo ( new \ArchonDigital\ClientPortal\Views\AuthViews() )->render( false );
