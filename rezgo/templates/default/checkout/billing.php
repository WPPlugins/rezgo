<?php 
	$billing_address = (int)$company->billing_address;
	$company = $site->getCompanyDetails();
	$cart_payment_block = $site->getPaymentBlock();
	$companyCountry = $company->country;
	$tips_enabled = in_array('fe', (array)$company->tips->present->value) ? 1 : 0;
?>

<div id="rezgo-checkout-billing-wrp" class="container-fluid rezgo-container" role="main">

	<div class="tab-content">
		<div id="rezgo-book-step-one" class="tab-pane active">
			<div class="jumbotron rezgo-booking">

			<?php include ('breadcrumb.php'); ?>
			
			<?php if ($cart) { ?>

				<?php include ('cart_calculations.php'); ?>

				<div class="flex-container book-page-container">

					<div class="checkout-billing order-summary">

						<form id="rezgo-billing-form" role="form" method="post" target="rezgo_content_frame">

						<?php if ($billing_address) { ?> 
							<h3 class="checkout-page-title">Billing Information</h3>
							<!-- BILLING INFO -->
							<div class="rezgo-billing-wrp">
								<div class="row">
									<div class="col-12">
										<div class="form-group">
											<label for="tour_address_1" class="control-label">Address</label>

											<div class="rezgo-form-input col-12">
												<input type="text" class="form-control required" id="tour_address_1" name="tour_address_1" placeholder="Address 1" value="<?php echo $cart_payment_block->tour_address_1 ?? ''; ?>">
											</div>
											<div class="rezgo-form-input col-12">
												<input type="text" class="form-control" id="tour_address_2" name="tour_address_2" placeholder="Address 2 (optional)" value="<?php echo $cart_payment_block->tour_address_2 ?? ''; ?>">
											</div>
										</div>

										<div class="form-group">
											<div class="rezgo-form-row row">
												<div class="col-12 col-lg-6 rezgo-form-input">
													<label for="tour_city" class="control-label col-sm-8 col-12 rezgo-form-label">City</label>
													<input type="text" class="form-control required" id="tour_city" name="tour_city" placeholder="City" value="<?php echo $cart_payment_block->tour_city ?? ''; ?>">
												</div>
												<div class="col-12 col-lg-6 rezgo-form-input">
													<label for="tour_postal_code" class="control-label col-12 d-xl-block rezgo-form-label">Zip/Postal</label>
													<input type="text" class="form-control required" id="tour_postal_code" name="tour_postal_code" placeholder="Zip/Postal Code" value="<?php echo $cart_payment_block->tour_postal_code ?? ''; ?>">
												</div>

											</div>
										</div>
								
										<div class="form-group">
											<div class="rezgo-form-row row">
												<div class="col-12 col-lg-6 rezgo-form-input">
													<label for="tour_country" class="control-label rezgo-form-label">Country</label>
													<select class="form-select required" name="tour_country" id="tour_country">
														<option value=""></option>
														<?php foreach ($site->getRegionList() as $iso => $name) { ?>
															<option value="<?php echo esc_attr($iso); ?>" <?php echo (($iso == $companyCountry) ? 'selected' : ''); ?>><?php echo ucwords(esc_html($name)); ?></option>
														<?php } ?>
													</select>
												</div>
												<div class="col-12 col-lg-6 rezgo-form-input">
													<div class="rezgo-form-row">
														<label for="tour_stateprov" class="control-label col-12 rezgo-form-label">State/Prov</label>
													</div>
													<select class="form-select" id="tour_stateprov" style="display:<?php echo (($companyCountry != 'ca' && $companyCountry != 'us' && $companyCountry != 'au') ? 'none' : ''); ?>;"></select>
													<input id="tour_stateprov_txt" class="form-control" name="tour_stateprov" type="text" value="" style="display:<?php echo (($companyCountry != 'ca' && $companyCountry != 'us' && $companyCountry != 'au') ? '' : 'none'); ?>;" />
												</div>
											</div>
										</div>

										<div class="form-group">
											<div class="rezgo-form-row">
												<div class="col-12 rezgo-form-input">
													<label for="tour_phone_number" class="control-label rezgo-form-label">Phone</label>
													<input type="text" class="form-control required" id="tour_phone_number" name="tour_phone_number" placeholder="Phone" value="<?php echo $cart_payment_block->tour_phone_number ?? ''; ?>">
												</div>
											</div>
										</div>
									</div>
								</div>
								<hr>
							</div>
						<?php } // if ($billing_address) ?>

							<!-- TIPS -->
							<?php
								if ($tips_enabled && $cart_total > 0) {
									require($site->path.'/tips.php');
									echo '<hr id="rezgo-tips-hr">';
								}
							?>

							<?php if ($cart_total > 0) { ?>
								<div id="rezgo-billing-gift-card-use" class="rezgo-form-group">
									<h3 id="checkout-gift-card-title" class="checkout-page-title"><span>Do you have a Gift Card?</span></h3>
									<!-- GIFT CARD -->
									<div id="rezgo-gift-card-use">
										<div class="row">
											<div class="col-12">
												<?php require('gift_card_redeem.php'); ?>
												<input type="hidden" name="gift_card">
											</div>
										</div>
									</div>
								</div>
								<hr>
							<?php } ?>
						</form>

						<div id="rezgo-book-errors" class="alert-danger rezgo-book-errors-bottom">
							<span>Some required fields are missing. Please complete the highlighted fields.</span>
						</div>

						<div id="rezgo-bottom-cta">
							<span class="btn-check"></span>
							<button id ="rezgo-checkout-billing-btn" class="btn rezgo-btn-book btn-lg btn-block rezgo-book-step-btn-continue">
								<span>Continue to Payment <i class="far fa-arrow-right"></i></span>
							</button>
							<a href="<?php echo esc_attr($site->base); ?>/checkout/<?php echo $waiver ? 'sign_waiver' : 'details' ;?>" class="underline-link back-cta-btn">
								<span>Back to <?php echo $waiver ? 'Waiver' : 'Details'; ?></span>
							</a>
						</div>
					</div>
					
					<script>
						var form_symbol = '$';
						var form_decimals = '2';
						var form_separator = ',';

						// MONEY FORMATTING
						const currency = '<?php echo $company->currency_symbol; ?>';
						
						Number.prototype.formatMoney = function(decPlaces, thouSeparator, decSeparator) {
							var n = this,
							decPlaces = isNaN(decPlaces = Math.abs(decPlaces)) ? form_decimals : decPlaces,
							decSeparator = decSeparator == undefined ? "." : decSeparator,
							thouSeparator = thouSeparator == undefined ? form_separator : thouSeparator,
							sign = n < 0 ? "-" : "",
							i = parseInt(n = Math.abs(+n || 0).toFixed(decPlaces)) + "",
							j = (j = i.length) > 3 ? j % 3 : 0;

							var dec;
							var out = sign + (j ? i.substr(0, j) + thouSeparator : "") + i.substr(j).replace(/(\d{3})(?=\d)/g, "$1" + thouSeparator);
							if(decPlaces) dec = Math.abs(n - i).toFixed(decPlaces).slice(2);
							if(dec) out += decSeparator + dec;
							return out;
						};
						
						let ca_states = <?php echo json_encode( $site->getRegionList('ca') ); ?>;
						let us_states = <?php echo json_encode( $site->getRegionList('us') ); ?>;
						let au_states = <?php echo json_encode( $site->getRegionList('au') ); ?>;
						
						jQuery.validator.setDefaults({
							highlight: function(element) {
								if (jQuery(element).attr("type") == "checkbox") {
									jQuery(element).closest('.rezgo-form-checkbox').addClass('has-error');
								} else if (jQuery(element).attr("name")=="waiver") {
									jQuery(element).parent().find('.error').show();
								} else if (jQuery(element).attr("type") == "radio") {
									jQuery(element).closest('.rezgo-input-radio').addClass('has-error');
								} else {
									jQuery(element).closest('.rezgo-form-input').addClass('has-error');
								}

								jQuery(element).closest('.form-group').addClass('has-error');
							},
							unhighlight: function(element) {
								if ( jQuery(element).attr("type") == "checkbox" ) {
									jQuery(element).closest('.rezgo-form-checkbox').removeClass('has-error');
								} else if (jQuery(element).attr("type") == "radio") {
									jQuery(element).closest('.rezgo-input-radio').addClass('has-error');
								} else {
									jQuery(element).closest('.rezgo-form-input').removeClass('has-error');
								}

								jQuery(element).closest('.form-group').removeClass('has-error');
							},
							focusInvalid: false,
							errorElement: 'span',
							errorClass: 'help-block',
							errorPlacement: function(error, element) {
								if (jQuery(element).attr("name") == "name" || jQuery(element).attr("name") == "pan" || jQuery(element).attr("name") == "cvv" || jQuery(element).attr("name") == "waiver") {
									error.hide();
								} else if (jQuery(element).attr("type") == "radio") {
									error.insertAfter(element.parent().parent());
								} else if (jQuery(element).attr("name") == "agree_terms") {
									error.insertAfter(element.parent().parent());
								} else if (jQuery(element).attr("type") == "checkbox") {
									error.insertAfter(element.siblings('.rezgo-form-comment'));
								} else {
									error.insertAfter(element);
								}
							}
						});

						jQuery('#rezgo-billing-form').validate({
							rules: {
								tour_email_address: {
									validate_domain: true,
								}
							},
							messages: {
								tour_address_1: {
									required: "Enter your address"
								},
								tour_city: {
									required: "Enter your city"
								},
								tour_postal_code: {
									required: "Enter postal code"
								},
								tour_phone_number: {
									required: "Enter your phone number"
								},
							}
						});

						jQuery('#tour_country').change(function() {
							var country = jQuery(this).val();
							jQuery('#tour_stateprov').removeOption(/.*/);

							switch (country) {
								case 'ca':
									jQuery('#tour_stateprov_txt').hide();
									jQuery('#tour_stateprov').addOption(ca_states, false).show();
									jQuery('#tour_stateprov_txt').val(jQuery('#tour_stateprov').val());
									break;
								case 'us':
									jQuery('#tour_stateprov_txt').hide();
									jQuery('#tour_stateprov').addOption(us_states, false).show();
									jQuery('#tour_stateprov_txt').val(jQuery('#tour_stateprov').val());
									break;
								case 'au':
									jQuery('#tour_stateprov_txt').hide();
									jQuery('#tour_stateprov').addOption(au_states, false).show();
									jQuery('#tour_stateprov_txt').val(jQuery('#tour_stateprov').val());
									break;
								default:
									jQuery('#tour_stateprov').hide();
									jQuery('#tour_stateprov_txt').val('');
									jQuery('#tour_stateprov_txt').show();
									break;
							}
						});

						jQuery('#tour_stateprov').change(function() {
							var state = jQuery(this).val();
							jQuery('#tour_stateprov_txt').val(state);
						});

						<?php if (in_array($companyCountry, array('ca', 'us', 'au'))) { ?>
							jQuery('#tour_stateprov').addOption(<?php echo esc_html($companyCountry); ?>_states, false);
							jQuery('#tour_stateprov_txt').val(jQuery('#tour_stateprov').val());
						<?php } ?>

						<?php if ($cart_payment_block->tour_country) { ?>
						jQuery('#tour_country').val('<?php echo $cart_payment_block->tour_country; ?>').trigger('change');
						<?php } ?>

						<?php if ($cart_payment_block->tour_country) { ?>
							jQuery('#tour_stateprov').val('<?php echo $cart_payment_block->tour_stateprov; ?>').trigger('change');
							jQuery('#tour_stateprov_txt').val('<?php echo $cart_payment_block->tour_stateprov; ?>');
						<?php } ?>

						jQuery('#rezgo-checkout-billing-btn').click(function(){
							if (jQuery('#rezgo-billing-form').length){
								let validate_check = jQuery('#rezgo-billing-form').valid();

								if (!validate_check) {
									jQuery('#rezgo-book-errors').fadeIn();
									setTimeout(function(){
										jQuery('#rezgo-book-errors').hide();
									}, 8000);
								} else {

									jQuery('#rezgo-billing-form').ajaxSubmit({
										type: 'POST',
										url: '<?php echo admin_url('admin-ajax.php'); ?>' + '?action=rezgo&method=book_ajax',
										data: { rezgoAction: 'update_billing' },
										success: function(data){
											<?php echo LOCATION_WINDOW; ?>.location.href='<?php echo $site->base; ?>/checkout/payment';
										},
										error: function(error) {
											console.log(error);
										}
									});
								}
							} 
						});
					</script>

					<?php if ($cart) { 
						require('fixed_cart.php');
					} ?>

				</div> <!-- flex container -->
			<?php } ?>
		</div>
	</div>
</div>