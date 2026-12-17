<?php 
	// This is the order level waiver checkout page
	require('rezgo/include/page_header.php');
	// start a new instance of RezgoSite
	$site = new RezgoSite('secure');
	$company = $site->getCompanyDetails();
    $cart = $site->getCart(1); // get the cart, remove any dead entries 
	$complete_booking_total = 0;

	if (isset($_REQUEST['parent_url'])) {
		$site->base = '/' . $site->requestStr('parent_url');
	}
?>

<?php echo $site->getTemplate('frame_header'); ?>

<?php echo $site->getTemplate('checkout/waiver'); ?>

<?php echo $site->getTemplate('frame_footer'); ?>