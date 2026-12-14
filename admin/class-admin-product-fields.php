<?php
/**
 * Pro teaser: a "Lexware" product data tab with per-product and
 * per-variation supply date override, plus a custom invoice line
 * description.
 *
 * Purely visual. Every field is disabled and carries no name attribute, so
 * nothing is ever posted or saved — no product/variation meta is read or
 * written anywhere in this edition, and class-invoice-builder.php has no
 * awareness of products at all. The real feature lives only in Pro, on the
 * same "Lexware" tab.
 *
 * @package Nota_Invoice_Sync
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Nota_Inv_Admin_Product_Fields {

	/**
	 * @var Nota_Inv_Admin_Product_Fields|null
	 */
	private static $instance = null;

	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {
		add_filter( 'woocommerce_product_data_tabs', array( $this, 'add_tab' ) );
		add_action( 'woocommerce_product_data_panels', array( $this, 'render_tab_panel' ) );
		add_action( 'woocommerce_product_after_variable_attributes', array( $this, 'render_variation_teaser' ), 10, 1 );
	}

	/**
	 * Register the "Lexware" product data tab — same tab Pro uses, so the
	 * teaser sits exactly where the real fields would be.
	 *
	 * @param array $tabs Existing tabs.
	 * @return array
	 */
	public function add_tab( $tabs ) {
		$tabs['nota_inv'] = array(
			'label'    => __( 'Lexware', 'nota-invoice-sync' ),
			'target'   => 'nota_inv_product_data',
			'class'    => array( 'show_if_simple', 'show_if_variable' ),
			'priority' => 65,
		);
		return $tabs;
	}

	/**
	 * Disabled fields on the new tab, plus a single explanatory link — this
	 * is the only place the Pro link appears on this screen; variation rows
	 * just show the disabled field shape.
	 *
	 * @return void
	 */
	public function render_tab_panel() {
		echo '<div id="nota_inv_product_data" class="panel woocommerce_options_panel nota-inv-product nota-inv-locked">';

		echo '<div class="nota-inv-product-locked">';
		echo '<p><span class="nota-inv-pro-tag">PRO</span> ';
		printf(
			/* translators: %s: link to Nota Invoice Sync Pro. */
			esc_html__( 'Per-product delivery date, invoice line text, unit (kg, Liter, Stunde …), service or goods, and customs data (HS code, country of origin) — %s', 'nota-invoice-sync' ),
			'<a href="' . esc_url( Nota_Inv_Admin_Pro_Link::info_url() ) . '" target="_blank" rel="noopener">' . esc_html__( 'available in Nota Invoice Sync Pro', 'nota-invoice-sync' ) . ' →</a>'
		);
		echo '</p>';
		echo '<p>' . Nota_Inv_Admin_Pro_Link::trial_html() . '</p>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built from esc_url()/esc_html__().
		echo '</div>';

		self::locked_sections( false );

		echo '</div>';
	}

	/**
	 * The variation card in its closed state, same shape as in Pro. Every
	 * field inside is disabled and unnamed.
	 *
	 * @return void
	 */
	public function render_variation_teaser() {
		echo '<details class="nota-inv-var nota-inv-locked">';
		echo '<summary>';
		echo '<span class="dashicons dashicons-media-spreadsheet" aria-hidden="true"></span>';
		echo '<span class="nota-inv-var-title">' . esc_html__( 'Lexware', 'nota-invoice-sync' ) . '</span>';
		echo '<span class="nota-inv-pro-tag">PRO</span>';
		echo '</summary>';
		echo '<div class="nota-inv-var-body">';
		self::locked_sections( true );
		echo '</div>';
		echo '</details>';
	}

	/**
	 * The three sections of disabled fields shared by the tab and the
	 * variation card. No name attributes: nothing is ever posted.
	 *
	 * @param bool $compact True inside a variation card (no section hints).
	 * @return void
	 */
	private static function locked_sections( $compact ) {
		$sections = array(
			array(
				'media-text',
				__( 'Documents', 'nota-invoice-sync' ),
				__( 'How this product\'s line reads on invoices, delivery notes and credit notes.', 'nota-invoice-sync' ),
				array(
					array( __( 'Invoice line description', 'nota-invoice-sync' ), '<textarea rows="2" disabled="disabled"></textarea>', true ),
					array( __( 'Lexware unit', 'nota-invoice-sync' ), '<select disabled="disabled"><option>' . esc_html__( 'Default (Stück)', 'nota-invoice-sync' ) . '</option></select>', false ),
				),
			),
			array(
				'car',
				__( 'Delivery', 'nota-invoice-sync' ),
				__( 'Goods or service, and the supply date shown on the invoice.', 'nota-invoice-sync' ),
				array(
					array( __( 'Supply type', 'nota-invoice-sync' ), '<select disabled="disabled"><option>' . esc_html__( 'Automatic (virtual product = service)', 'nota-invoice-sync' ) . '</option></select>', true ),
					array( __( 'Lexware supply date (days)', 'nota-invoice-sync' ), '<input type="number" disabled="disabled" placeholder="0" />', false ),
					array( __( 'Range end (days)', 'nota-invoice-sync' ), '<input type="number" disabled="disabled" placeholder="—" />', false ),
				),
			),
			array(
				'admin-site-alt3',
				__( 'Customs', 'nota-invoice-sync' ),
				__( 'Printed on invoice and delivery note lines for shipments outside the EU.', 'nota-invoice-sync' ),
				array(
					array( __( 'HS code (customs tariff number)', 'nota-invoice-sync' ), '<input type="text" disabled="disabled" placeholder="3307 49 00" />', false ),
					array( __( 'Country of origin', 'nota-invoice-sync' ), '<select disabled="disabled"><option>' . esc_html__( '— none —', 'nota-invoice-sync' ) . '</option></select>', false ),
				),
			),
		);

		foreach ( $sections as $section ) {
			list( $icon, $title, $hint, $fields ) = $section;

			echo '<div class="nota-inv-psec">';
			echo '<div class="nota-inv-psec-head">';
			echo '<span class="nota-inv-psec-title"><span class="dashicons dashicons-' . esc_attr( $icon ) . '" aria-hidden="true"></span>' . esc_html( $title ) . '</span>';
			if ( ! $compact ) {
				echo '<span class="nota-inv-psec-hint">' . esc_html( $hint ) . '</span>';
			}
			echo '</div>';
			echo '<div class="nota-inv-psec-fields">';

			foreach ( $fields as $field ) {
				list( $label, $control, $wide ) = $field;
				echo '<div class="nota-inv-pfield' . ( $wide ? ' is-wide' : '' ) . '">';
				echo '<label>' . esc_html( $label ) . '</label>';
				echo $control; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed markup, option texts escaped above.
				echo '</div>';
			}

			echo '</div></div>';
		}
	}
}
