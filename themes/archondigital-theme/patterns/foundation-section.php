<?php
/**
 * Title: Foundation Surface Section
 * Slug: archondigital-theme/foundation-section
 * Categories: archondigital
 * Description: Kerangka section dasar menggunakan palet warna dan tipografi ArchonDigital.
 *
 * @package ArchonDigital\Theme
 */

defined( 'ABSPATH' ) || exit;
?>
<!-- wp:group {"style":{"spacing":{"padding":{"top":"var:preset|spacing|50","right":"var:preset|spacing|50","bottom":"var:preset|spacing|50","left":"var:preset|spacing|50"}},"border":{"width":"1px","radius":"8px"}},"borderColor":"border","backgroundColor":"surface","layout":{"type":"constrained"}} -->
<div class="wp-block-group has-border-color has-border-border-color has-surface-background-color has-background" style="border-width:1px;border-radius:8px;padding-top:var(--wp--preset--spacing--50);padding-right:var(--wp--preset--spacing--50);padding-bottom:var(--wp--preset--spacing--50);padding-left:var(--wp--preset--spacing--50)">
	<!-- wp:heading {"level":2} -->
	<h2 class="wp-block-heading"><?php echo esc_html__( 'Kerangka Section ArchonDigital', 'archondigital-theme' ); ?></h2>
	<!-- /wp:heading -->

	<!-- wp:paragraph {"textColor":"slate"} -->
	<p class="has-slate-color has-text-color"><?php echo esc_html__( 'Pola blok struktural untuk menguji tipografi Manrope/Inter dan palet warna ArchonDigital di Gutenberg.', 'archondigital-theme' ); ?></p>
	<!-- /wp:paragraph -->
</div>
<!-- /wp:group -->
