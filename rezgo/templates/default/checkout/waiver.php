<link rel="stylesheet" href="<?php echo $site->path; ?>/css/signature-pad.css" />
<style>
	@media print {
		#rezgo-fixed-cart, .rezgo-breadcrumb, #rezgo-bottom-cta,
		.checkout-page-title, .msg.intro, #rezgo-sign-nav, .undo-btn-wrapper{
			display: none;
		} 

		.order-summary {
			width: 100%;
		}
	}
</style>
<?php if (!REZGO_WORDPRESS) { ?>
<script src="<?php echo $site->path; ?>/js/jquery.form.js?v=<?=REZGO_VERSION?>"></script>
<?php } ?>

<div id="rezgo-checkout-waiver-wrp" class="container-fluid rezgo-container" role="main">
	<div class="tab-content">
		<div id="rezgo-book-step-one" class="tab-pane active">
			<div class="jumbotron rezgo-booking">

			<?php include ('breadcrumb.php'); ?>

			<?php if ($cart) { ?>

				<?php include ('cart_calculations.php'); ?>

				<div class="flex-container book-page-container">
					<?php if ($waiver >= 1) { ?>
						<div id="rezgo-waiver-use" class="order-summary">

							<h3 class="checkout-page-title">Sign Waiver</h3>
							<div class="msg intro">
								<span>You must read and sign the liability waiver below before proceeding.</span>
							</div>

							<div id="rezgo-waiver-checkout-container" class="rezgo-form-group rezgo-booking">

								<div class="col-12">
									<form id="rezgo-checkout-waiver-form" role="form" method="post" target="rezgo_content_frame">
										<div id="rezgo-waiver-info" class="col-12">
											<div class="checkout-status-div checkout-waiver-success" style="display:none;">
												<div class="row align-items-center">
													<div class="col-lg-6 col-md-6">
														<span class="status-header">Waiver Signed.</span>
														<span class="status-note">Note: Re-signing the waiver will prompt to save a new waiver signature.</span>
													</div>

													<div id="rezgo-waiver-signature" class="col-xs-5 col-lg-5 flex-column">
														<img class="signature" style="display:none">
														<a id="resign" class="underline-link">
															<span id="rezgo-sign-nav-txt"> <i class="fa fa-pencil"></i> Re-sign Waiver</span>
														</a>
													</div>
												</div>
											</div>

											<div class="msg error" style="display:none">
												<i class="fa fa-times" aria-hidden="true"></i>
												<span>Waiver signature is required.</span>
											</div>
										</div>

										<div class="row">
											
											<div id="waiver_checkout_content" style="display:none;"></div>

											<div id="waiver_checkout_sign" style="display:none;">
												<div class="tab-sign">
													<div id="signature-pad">
														<div class="flex-row justify-between align-center">
															<p>Please sign in the space below</p>
															<div class="undo-btn-wrapper">
																<a id="undo" data-action="undo" class="underline-link">
																	<i class="far fa-undo"></i>
																	<span>Undo</span>
																</a>
															</div>
														</div>
														<div class="body">
															<canvas></canvas>
														</div>

														<div id="rezgo-waiver-errors" class="waiver-error-message row ms-auto">
															<span class="rezgo-waiver-error">Some required fields are missing. Please complete the highlighted fields.</span>
														</div>
														
														<div class="footer row">
															<div id="rezgo-sign-nav" class="row align-items-center">
																<div class="col col-6">
																	<span class="btn-check"></span>
																	<a id="sign" class="btn rezgo-btn-default btn-block">
																		<i class="fa fa-pencil"></i>
																		<span id="rezgo-sign-nav-txt"> Save Waiver</span>
																	</a>
																</div>

																<div class="col col-6">
																	<span class="btn-check"></span>
																	<a id="print" class="btn rezgo-btn-default btn-block">
																		<i class="fa fa-print"></i>
																		<span> Print Waiver</span>
																	</a>
																</div>
															</div>
														</div>
													</div>
												</div>
											</div>
										</div>

										<input id="rezgo-waiver-input" name="waiver" type="text" value="" required />
										<span id="append_initial_inputs"></span>
									</div>
								</form>
							</div>
							<hr>

							<div id="rezgo-book-errors" class="alert-danger rezgo-book-errors-bottom">
								<span>Some required fields are missing. Please complete the highlighted fields.</span>
							</div>

							<div id="rezgo-bottom-cta">
								<span class="btn-check"></span>
								<button id="rezgo-checkout-waiver-btn" class="btn rezgo-btn-book btn-lg btn-block rezgo-book-step-btn-continue">
									<span>Add Billing Info <i class="far fa-arrow-right"></i></span>
								</button>
								<a href="<?php echo esc_attr($site->base); ?>/checkout/details" class="underline-link back-cta-btn">
									<span>Back to Details</span>
								</a>
							</div>
						</div>

						<?php if (!REZGO_WORDPRESS) { ?>
						<script src="<?php echo $site->path; ?>/js/signature_pad.min.js"></script>
						<?php } ?>
						<script>
							let userAgent = navigator.userAgent;
							let isMobile = (/Android|iPhone/i.test(navigator.userAgent)) ? 1 : 0;

							var 
							signature = document.getElementById('rezgo-waiver-input').value,
							signButton = document.getElementById('sign'),
							reSignButton = document.getElementById('resign'),
							signBtnTxt = document.getElementById('rezgo-sign-nav-txt'),
							printButton = document.getElementById('print'),
							saveButton = document.getElementById('save'),
							signaturePad = document.getElementById('signature-pad'),
							undoButton = signaturePad.querySelector('[data-action=undo]'),
							canvas = signaturePad.querySelector('canvas'),
							waiverSignArea = document.getElementById('signature-area'),
							waiverSignImg = document.getElementById('signature-img'),
							signaturePad = new SignaturePad(canvas);

							function resizeCanvas() {
								var ratio =  Math.max(window.devicePixelRatio || 1, 1);
								canvas.width = canvas.offsetWidth * ratio;
								canvas.height = canvas.offsetHeight * ratio;
								canvas.getContext("2d").scale(ratio, ratio);
								canvas.style.visibility = "visible";
								signaturePad.clear();
							}

							function showWaiverContent() {
								jQuery('#rezgo-waiver-input').val('');
								jQuery.ajax({
									url: '<?php echo admin_url('admin-ajax.php'); ?>' + '?action=rezgo&method=waiver_ajax',
									context: document.body,
									data : {
										type: 'order',
										option_id: '<?php echo rtrim(esc_attr($waiver_ids), ','); ?>',
										waiver_action: 'get_waiver',
										cart: "<?php echo $site->cart_token; ?>"
									},
									success: function(data) {
										jQuery('#waiver_checkout_content').show().html(data); 
										jQuery('#waiver_checkout_sign').show(); 

										jQuery('#resign').hide();
										jQuery('.checkout-waiver-success').hide();
										jQuery('.msg.intro').show();
										resizeCanvas();
									}
								});
							}
							
							function printWaiver(e) {
								setTimeout(function() { 
									window.focus(); 
									window.print(); 
								}, 200);
							}

							function undoSignature(e) {
								let data = signaturePad.toData();
								if (data) {
									data.pop(); // remove the last dot or line
									signaturePad.fromData(data);
								}
							}

							function saveSignatureOrder(e) {

								valid_initial = true;
								jQuery('.hidden-initial-inputs').each(function(){
									if (jQuery(this).val() == ''){ 
										
										// grab id from input id
										let id = jQuery(this).attr('id').substr(11);
										// show error
										jQuery('#initial_' + id + '_validation').show();

										jQuery('.rezgo-waiver-error').html('Some required fields are missing. Please complete the highlighted fields');
										valid_initial = false;
									}
								})
								if (!valid_initial) {
									jQuery('#rezgo-waiver-errors').fadeIn();
									setTimeout(function(){
										jQuery('#rezgo-waiver-errors').hide();
									}, 8000);

									jQuery('.waiver-initial-prompt').each(function(){
										if (jQuery(this).css('display') != 'none'){
											let id = jQuery(this).attr('id');
											jQuery('#' + id).get(0).scrollIntoView({ behavior: 'smooth' });
											return false;
										}
									})
									return false;
								}

								let waiver_trace = Date.now();

								let log_data = {
									user_agent: userAgent,
									is_mobile: isMobile,
									item_id: '<?php echo ($item_id == '' ? esc_attr($booking->item_id) : esc_attr($item_id)); ?>',
								};

								if (signaturePad.isEmpty()) {
									alert("Please provide a signature first.");
								} else {
									e.preventDefault();
									canvas.style.visibility = 'hidden';
									
									data_url = signaturePad.toDataURL();

									// get raw base 64 string
									const getDataPart = (dataUrl) => dataUrl.split(',', 2)[1];
									let raw_base_64 = getDataPart(data_url);

									function safeBase64Encode(string) {
										try {
											// If it's encoded, it will look the same in atob(btoa()) and btoa(atob())
											let isEncoded = btoa(atob(string)) == atob(btoa(string))
											if ( isEncoded ) {
												// return string;
											}
										} catch (err) {
											// If we get an error like it's not a valid encoding,
											// return btoa(string);
										}
									}
									safeBase64Encode(raw_base_64);

									// save waiver signatures 
									jQuery.ajax({
										url: '<?php echo admin_url('admin-ajax.php'); ?>' + '?action=rezgo&method=waiver_ajax', 
										type: 'POST',
										data: { 
											waiver_action: 'save_signature',
											item_id: '<?php echo ($item_id == '' ? esc_attr($booking->item_id) : esc_attr($item_id)); ?>',
											signature: data_url,
										},
										success: function(response) {
											response = JSON.parse(response);
											
											if (response.signature_url) {
												jQuery('#waiver_checkout_content').hide();
												jQuery('#waiver_checkout_sign').hide(); 

												jQuery('#resign').show();
												jQuery('.checkout-waiver-success').show();
												jQuery('.msg.intro').hide();

												jQuery('img.signature').attr('src', data_url);
												jQuery('img.signature').show();

												jQuery('.msg.intro').hide();
												jQuery('.checkout-waiver-success').show();

												jQuery('#rezgo-waiver-input').val(String(response.signature_url));

												// SCROLL TOP
												top.window.scrollTo(0,0);
											}
										},
										error: function(response) {
											console.log(response);
										}
									})
								}
							}

							signButton.addEventListener('click', saveSignatureOrder);
							printButton.addEventListener('click', printWaiver);
							undoButton.addEventListener('click', undoSignature);
							reSignButton.addEventListener('click', showWaiverContent);

							// check for signature in cart
							let waiver_filled = <?php echo $site->cart_waiver ? 1 : 0; ?>;
							if (waiver_filled) {
								jQuery('img.signature').attr('src', '<?php echo $site->cart_waiver; ?>');
								jQuery('img.signature').show();

								jQuery('.msg.intro').hide();
								jQuery('.checkout-waiver-success').show();

								// refill inputs with saved data
								jQuery('#rezgo-waiver-input').val(String('<?php echo $site->cart_waiver; ?>'));
								<?php if ($site->cart_initials) { 
									$index = 0;
									foreach ((array)$site->cart_initials as $k => $v) { ?>
										jQuery('#append_initial_inputs').append('<input class="hidden-initial-inputs" type="hidden" name="waiver_url_'+ <?php echo REZGO_CID;?> + '_' +<?php echo $index; ?> +'" id="waiver_url_'+ <?php echo REZGO_CID;?> + '_' +<?php echo $index; ?> +'" value="<?php echo $v; ?>">');
									<?php $index++; }
								} ?>

							} else {
								showWaiverContent();
							}

							jQuery('#rezgo-checkout-waiver-btn').click(function(){
								if (!jQuery('#rezgo-waiver-input').val()) {
									jQuery('#rezgo-book-errors').fadeIn();
									setTimeout(function(){
										jQuery('#rezgo-book-errors').hide();
									}, 8000);
								} else {
									jQuery('#rezgo-checkout-waiver-form').ajaxSubmit({
										type: 'POST',
										url: '<?php echo admin_url('admin-ajax.php'); ?>' + '?action=rezgo&method=book_ajax',
										data: { 
											rezgoAction: 'update_waiver'
										},
										success: function(data){
											<?php echo LOCATION_WINDOW; ?>.location.href='<?php echo $site->base; ?>/checkout/billing';
										},
										error: function(error) {
											console.log(error);
										}
									});
								}
							});
								
						</script>

					<?php } ?>

					<?php if ($cart) { 
						require('fixed_cart.php');
					} ?>

				</div> <!-- flex container -->
			<?php } ?>
		</div>
	</div>
</div>
