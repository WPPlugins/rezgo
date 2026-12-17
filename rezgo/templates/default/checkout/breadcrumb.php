	<?php 
		$page_name = $_REQUEST['mode'];

		$order_page = $page_name == 'page_order' ?? 0;
		$details_page = $page_name == 'page_book' && $_REQUEST['step'] == 1 ?? 0;
		$waiver_page = $page_name == 'checkout_waiver' ?? 0;
		$billing_page = $page_name == 'checkout_billing' ?? 0;
		$payment_page = $page_name == 'page_book' && $_REQUEST['step'] == 2 ?? 0;

		$step_two = !$order_page && !$details_page ?? 0;
		$step_three = !$order_page && !$details_page && !$waiver_page ?? 0;
		$step_four = !$order_page && !$details_page && !$waiver_page && !$billing_page ?? 0;

		$cart_total = (float)$site->cart_total;
		$billing_address = (int)$company->billing_address ?? 0;

		$cart = $site->getCart(); 

		// check for cart token, add to order link to preserve cart data 
		$cart_token = sanitize_text_field($_COOKIE['rezgo_cart_token_'.REZGO_CID]); 
		$order_url = REZGO_LITE_CONTAINER ? $site->base . '/checkout/order' : $site->base . '/checkout/order/' . $cart_token;
		$book_url = REZGO_LITE_CONTAINER ? $site->base . '/checkout/details' : $site->base . '/checkout/details/';
		$waiver_url = REZGO_LITE_CONTAINER ? $site->base . '/checkout/sign_waiver' : $site->base . '/checkout/sign_waiver/';
		$billing_url = REZGO_LITE_CONTAINER ? $site->base . '/checkout/billing' : $site->base . '/checkout/billing/';

		// check for waiver
		$waiver = 0;
		$waiver_ids = '';
		foreach ($cart as $item) {
			if ((int) $item->waiver === 1 && (int) $item->waiver['type'] === 0) {
				$waiver++;
				$waiver_ids .= $item->uid . ',';
			}
		}
		// check if tips are enabled on the FE
		$tips_enabled = in_array('fe', (array)$company->tips->present->value) ? 1 : 0;

		if($_COOKIE['cart_status']) $cart_status =  new SimpleXMLElement($_COOKIE['cart_status']);

		if (REZGO_WORDPRESS) $site->setTimeZone();
	?>

<?php if ($cart) { ?>
	<div id="<?php echo !$payment_page ? 'rezgo-order-crumb' : 'rezgo-book-step-two-crumb'; ?>" class="row">
		<ol class="breadcrumb rezgo-breadcrumb">
			<li id="<?php $order_page ? 'rezgo-order-your-order' : 'rezgo-book-step-one-your-order'; ?>" class="rezgo-breadcrumb-order <?php echo $order_page ? 'active' : ''; ?>">
			<?php if (!$order_page) { ?>
				<a class="link" href="<?php echo esc_url($order_url); ?>">
			<?php } ?>
				<span class="default"> Order</span>
				<span class="custom"></span>
			<?php if (!$order_page) { ?>
				</a>
			<?php } ?>
			</li>

			<li id="<?php echo !$payment_page ? 'rezgo-order-info' : 'rezgo-book-step-two-info'; ?>" class="rezgo-breadcrumb-info <?php echo $details_page ? 'active' : ''; ?>">
				<?php if ($step_two) { ?>
					<a class="link" href="<?php echo esc_url($book_url); ?>">
				<?php } ?>
					<span class="default">Details</span>
					<span class="custom"></span>
				<?php if ($step_two) { ?>
					</a>
				<?php } ?>
			</li>

		<?php if ($waiver) { ?>
			<li id="<?php echo !$payment_page ? 'rezgo-order-waiver' : 'rezgo-book-step-two-waiver'; ?>" class="rezgo-breadcrumb-info <?php echo $waiver_page ? 'active' : ''; ?>">
				<?php if ($step_three) { ?>
					<a class="link" href="<?php echo esc_url($waiver_url); ?>">
				<?php } ?>
					<span class="default">Waiver</span>
					<span class="custom"></span>
				<?php if ($step_three) { ?>
					</a>
				<?php } ?>
			</li>
		<?php } ?>

		<?php if ($cart_total > 0 || $billing_address || $billing_page) { ?>
			<li id="<?php echo !$payment_page ? 'rezgo-order-billing' : 'rezgo-book-step-two-billing'; ?>" class="rezgo-breadcrumb-billing <?php echo $billing_page ? 'active' : ''; ?>">
				<?php if ($step_four) { ?>
					<a class="link" href="<?php echo esc_url($billing_url); ?>">
				<?php } ?>
					<span class="default">Billing</span>
					<span class="custom"></span>
				<?php if ($step_four) { ?>
					</a>
				<?php } ?>
			</li>
		<?php } ?>

			<li id="<?php echo !$payment_page ? 'rezgo-order-review' : 'rezgo-book-step-two-review'; ?>" class="rezgo-breadcrumb-review <?php echo $payment_page ? 'active' : ''; ?>">
				<span class="default">Payment</span>
				<span class="custom"></span>
			</li>
			<li id="<?php echo !$payment_page ? 'rezgo-order-confirmation' : 'rezgo-book-step-two-confirmation'; ?>" class="rezgo-breadcrumb-confirmation">
				<span class="default">Confirmation</span>
				<span class="custom"></span>
			</li>
		</ol>
	</div>
<?php } ?>

<?php if ($cart_status){ 
	// clear promo if there is an invalid promo
	if (($cart_status->error_code == 9) || ($cart_status->error_code == 11)) $site->resetPromoCode(); ?>

	<div id="rezgo-order-error-message">
		<!-- Top level error message -->
		<span class="message">
			<span id="error-message"><?php echo esc_html($cart_status->message); ?></span>
				<?php // list items removed
					foreach ($cart_status->removed->item as $removed_item){
						$tour = $site->getTours('t=uid&q='.$removed_item->id); 
						$removed_date = $tour[0]->availability_type != 'open' ? ' ('. date((string) $company->date_format, (int) $removed_item->date) .')' : ''; ?>
						<br>
						<?php echo esc_html($tour[0]->item); ?> - <?php echo esc_html($tour[0]->option . $removed_date); ?>
					has been removed from your cart
				<?php } ?>
		</span>
		<a href="#" id="rezgo-error-dismiss" class="btn"><span><i class="fas fa-times"></i></span></i></a>
	</div>

	<script>
		// dismiss error when user navigates away or manually closes it
		function dismissError(){
			jQuery.ajax({
				type: 'POST',
				url: '<?php echo admin_url('admin-ajax.php'); ?>' + '?action=rezgo&method=book_ajax',
				data: { rezgoAction: 'reset_cart_status'},
				success: function(data){
					// console.log('reset cart status session');
				},
				error: function(error){
					console.log(error);
				}
			});
		}

		jQuery('#rezgo-error-dismiss').click(function(e){
			dismissError();
			e.preventDefault();
			jQuery('#rezgo-order-error-message').fadeOut();
		});

		setTimeout(() => {
			dismissError();
		}, 3000);

		window.onbeforeunload = dismissError();
	</script>
<?php } ?>

<?php if (!$cart) { ?>
	<div class="rezgo-order-empty-cart-wrp">
		<div class="rezgo-form-group cart_empty">
			<p class="lead">
				<span class="d-none d-sm-inline-block">There are</span><span>&nbsp;<span class="d-none d-sm-inline-block">n</span><span class="d-sm-none">N</span>o items</span><span class="d-none d-sm-inline-block">&nbsp;in your order.</span>
			</p>
		</div>

		<div class="row" id="rezgo-booking-btn">
			<div class="col-md-4 col-12 rezgo-btn-wrp">
				<span class="btn-check"></span>
				<a id="rezgo-order-book-more-btn" href="<?php echo esc_attr($site->base); ?>" class="btn rezgo-btn-default btn-lg btn-block">
					<span>Book More</span>
				</a>
			</div>
		</div>
	</div>
<?php } ?>