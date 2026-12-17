<?php 
	// This is the gift card page
	require('rezgo/include/page_header.php');

	// start a new instance of RezgoSite
	global $site;
	$site = new RezgoSite();
?>

<?php echo $site->getTemplate('gift_card_print'); ?>