<?php
/**
 * Tableau de bord des propriétaires, accueil : instantané des ventes, sans le bloc « Ce mois-ci
 * jusqu'à présent » (graphique et lien vers les rapports) ; pleine largeur. À la place de
 * templates/dashboard/dashboard-tab-content-sales-snapshot.php de WC Vendors 2.7.3, même balisage
 * (voir Sailingloc_Habillage_Rapports).
 *
 * Variables de WC Vendors : $sales_snapshot, $time ($chart_data n'est plus utilisé).
 *
 * @package Sailingloc_Habillage
 */

defined( 'ABSPATH' ) || exit;

$sailingloc_items = array(
	'gross-sales'       => array( 'gross_sales', 'wcv-icon-snapshot-sales', __( 'Gross Sales', 'wc-vendors' ), true ),
	'gross-commissions' => array( 'gross_commissions', 'wcv-icon-snapshot-commissions', __( 'Gross Commissions', 'wc-vendors' ), true ),
	'total-orders'      => array( 'total_orders', 'wcv-icon-snapshot-total-orders', __( 'Total Orders', 'wc-vendors' ), false ),
);
?>
<div class="wcv-cols-group wcv-horizontal-gutters column-group ink-stacker gutters wcv-flex wcv-flex-wrap wcv-cols-group-wide">
	<div class="all-100 wcv-section-gap">
		<div class="wcv-sales-snapshot wcv-section">
			<div class="wcv-flex wcv-section-header wcv-flex-wrap">
				<h3 class="wcv-sub-heading"><?php esc_html_e( 'Sales Snapshot', 'wc-vendors' ); ?></h3>
				<a href="<?php echo esc_url( \WCV_Vendor_Dashboard::get_dashboard_page_url( 'order' ) ); ?>" class="wcv-view-more">
					<svg class="wcv-icon wcv-icon-sm">
						<use xlink:href="<?php echo esc_url( WCV_ASSETS_URL ); ?>svg/wcv-icons.svg?t=<?php echo esc_attr( $time ); ?>#wcv-icon-view"></use>
					</svg>
					<?php esc_html_e( 'View All Orders', 'wc-vendors' ); ?>
				</a>
			</div>
			<div class="wcv-sales-snapshot-content wcv-flex wcv-flex-wrap wcv-flex-space">
				<?php foreach ( $sailingloc_items as $sailingloc_class => $sailingloc_item ) : ?>
					<?php $sailingloc_data = $sales_snapshot[ $sailingloc_item[0] ]; ?>
					<div class="wcv-sales-snapshot-item <?php echo esc_attr( $sailingloc_class ); ?>">
						<div class="wcv-sales-snapshot-item-icon">
							<svg class="wcv-icon wcv-icon-lg">
								<use xlink:href="<?php echo esc_url( WCV_ASSETS_URL ); ?>svg/wcv-icons.svg?t=<?php echo esc_attr( $time ); ?>#<?php echo esc_attr( $sailingloc_item[1] ); ?>"></use>
							</svg>
						</div>
						<div class="wcv-sales-snapshot-item-value"><?php echo wp_kses_post( $sailingloc_item[3] ? wc_price( $sailingloc_data['this_month'] ) : $sailingloc_data['this_month'] ); ?></div>
						<p class="wcv-sales-snapshot-item-label"><?php echo esc_html( $sailingloc_item[2] ); ?></p>
						<div class="wcv-sales-snapshot-item-comparison <?php echo $sailingloc_data['percentage'] < 0 ? 'negative' : ''; ?>">
							<span class="wcv-sales-snapshot-item-comparison-value"><?php echo wp_kses_post( $sailingloc_data['percentage'] ); ?>&#37;</span>
							<span class="wcv-sales-snapshot-item-comparison-label"><?php esc_html_e( 'from last month', 'wc-vendors' ); ?></span>
						</div>
					</div>
				<?php endforeach; ?>
			</div>
		</div>
	</div>
</div>
