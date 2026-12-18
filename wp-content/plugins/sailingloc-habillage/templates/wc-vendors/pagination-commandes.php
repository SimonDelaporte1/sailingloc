<?php
/**
 * Tableau de bord des propriétaires, liste des commandes : pagination (à la place de
 * partials/order/wcvendors-order-table-pagination.php de WC Vendors 2.7.3, voir
 * Sailingloc_Habillage_Pagination).
 *
 * Mêmes pages et mêmes liens que WC Vendors, sans ses liens « première page » et « dernière page »
 * (icônes d'une police absente). Inclus dans une méthode de WCV_Order_Controller : $this et
 * $pagination_wrapper sont les siens.
 *
 * @package Sailingloc_Habillage
 */

defined( 'ABSPATH' ) || exit;

if ( $this->max_num_pages <= 1 ) {
	return;
}

$sailingloc_page = min( max( 1, (int) get_query_var( 'paged' ) ), (int) $this->max_num_pages );
?>
<div class="all-100 small-100 wcv-order-table-pagination-center">
	<?php
	echo wp_kses_post( $pagination_wrapper['wrapper_start'] );
	echo wp_kses_post(
		paginate_links(
			// Filtre de WC Vendors, gardé pour les autres extensions.
			apply_filters(
				'wcv_order_pagination_args',
				Sailingloc_Habillage_Pagination::texts(
					array(
						'base'      => add_query_arg( 'paged', '%#%' ),
						'format'    => 'paged=%#%',
						'current'   => $sailingloc_page,
						'total'     => $this->max_num_pages,
						'prev_next' => true,
						'type'      => 'list',
						'end_size'  => 2,
						'mid_size'  => 2,
					)
				)
			)
		)
	);
	echo wp_kses_post( $pagination_wrapper['wrapper_end'] );
	?>
</div>
