<?php 
	// This is the tips checkout page
	require('rezgo/include/page_header.php');
	// start a new instance of RezgoSite
	$site = new RezgoSite('secure');
	$company = $site->getCompanyDetails();
	$cart_total = (float)$site->cart_total;
	$billing_address = (int)$company->billing_address ?? 0;

	if ($cart_total <= 0 && !$billing_address) {
		$prepend = '';
		if(REZGO_WORDPRESS && !empty($_REQUEST['wp_slug'])) {
			$prepend = '/'.$_REQUEST['wp_slug'];
		}
		$site->sendTo($prepend.'/checkout/payment'); 
	}

	if (isset($_REQUEST['parent_url'])) {
		$site->base = '/' . $site->requestStr('parent_url');
	}
	$complete_booking_total = 0;
?>

<?php echo $site->getTemplate('frame_header'); ?>

<?php echo $site->getTemplate('checkout/billing'); ?>

<?php echo $site->getTemplate('frame_footer'); ?>