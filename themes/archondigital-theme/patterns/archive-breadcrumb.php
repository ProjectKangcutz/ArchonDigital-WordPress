<?php
/**
 * Title: Breadcrumb Arsip & Pencarian
 * Slug: archondigital-theme/archive-breadcrumb
 * Categories: archondigital
 * Inserter: false
 *
 * @package ArchonDigital\Theme
 */

defined( 'ABSPATH' ) || exit;
?>
<!-- wp:html -->
<nav class="ad-breadcrumb" aria-label="<?php echo esc_attr__( 'Breadcrumb', 'archondigital-theme' ); ?>">
	<a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php echo esc_html__( 'Beranda', 'archondigital-theme' ); ?></a>
	<span aria-hidden="true">/</span>
	<a href="<?php echo esc_url( home_url( '/articles/' ) ); ?>"><?php echo esc_html__( 'Artikel', 'archondigital-theme' ); ?></a>
	<span aria-hidden="true">/</span>
	<span><?php echo esc_html__( 'Arsip', 'archondigital-theme' ); ?></span>
</nav>
<!-- /wp:html -->
