<?php
	// This is the main booking page
	require('rezgo/include/page_header.php');

	// start a new instance of RezgoSite
	$site = new RezgoSite('secure');

	if (isset($_REQUEST['parent_url'])) {
			$site->base = '/' . $site->requestStr('parent_url');
	}
?>

<?php echo $site->getTemplate('frame_header'); ?>

	<?php if ($_REQUEST['step'] == '1') { ?>

		<?php echo $site->getTemplate('checkout/details'); ?>

	<?php } else if ($_REQUEST['step'] == '2') { ?>

		<?php echo $site->getTemplate('checkout/payment'); ?>

	<?php } ?>

<?php echo $site->getTemplate('frame_footer'); ?>