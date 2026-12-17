<?php 
	$gc_page = $_REQUEST['mode'] == 'gift_card_payment' ? 1 : 0;
	$payment_page = $_REQUEST['mode'] == 'page_book' ? 1 : 0;
	$pr_page = $_REQUEST['mode'] == 'page_payment' ? 1 : 0;
?>
	
	<input type="hidden" name="tour_card_token" id="tour_card_token" value="" />
	<input type="hidden" name="payment_id" id="payment_id" value="" />

	<script>
		
		let gc_page = <?php echo $gc_page; ?> 
		let payment_page = <?php echo $payment_page; ?> 
		let pr_page = <?php echo $pr_page; ?> 

	<?php if ($gateway_id == 'stripe_connect') { ?>
		<?php if (!REZGO_WORDPRESS) { ?>
			let base_url = 'https://<?php echo esc_js($domain . '.' . $role . 'rezgo.com'); ?>' + '<?php echo REZGO_LITE_CONTAINER ? '/lite/'.$site->cart_token : ''; ?>';
		<?php } else { ?>
			let base_url = 'https://<?php echo $_SERVER['HTTP_HOST'].$site->base; ?>';
		<?php } ?>

		let rezgoSource, type_id, return_url;
		if (gc_page) {
			rezgoSource = 'GC';
			type_id = '<?php echo $card_num ?>';
			return_url = base_url + '/gift-card-payment/' + '<?php echo $_REQUEST['gcParam']; ?>';
		} else if(payment_page) {
			rezgoSource = 'CO';
			type_id = '<?php echo $site->cart_token; ?>';
			return_url = base_url + '/checkout/payment';
		} else if(pr_page) {
			rezgoSource = 'PR';
			type_id = '<?php echo $payment_num; ?>';
			return_url = base_url + '/payment/' + '<?php echo $_REQUEST['payment_num']; ?>';
		}
	<?php } ?>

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
		jQuery(document).ready(function() {
			jQuery('#tour_card_token').val('');
		});

		// create stripe initial error state because we use this to validate the form
		let stripe_error = 0;
		let square_error = 0;
	</script>

	<div class="form-group" id="payment_methods">
		<?php
		$card_fa_logos = array(
			'visa' => 'fa-cc-visa',
			'mastercard' => 'fa-cc-mastercard',
			'american express' => 'fa-cc-amex',
			'discover' => 'fa-cc-discover'
		);
		$pmc = 1; // payment method counter 1

		$pm = $site->getPaymentMethods();
		foreach ($pm as $pay) {
			if ($pay['name'] == 'Credit Cards') {
				$set_name = $pay['name'];
		?>

				<div class="rezgo-input-radio" style="<?php echo $gateway_id == 'stripe_connect' ? 'display:none;' : '';?>">
					<input type="radio" name="payment_method" id="payment_method_credit" class="rezgo-payment-method required" value="Credit Cards" checked>

					<label for="payment_method_credit" class="payment-label no-box-shadow" style="<?php echo $gateway_id == 'stripe_connect' ? 'display:none;' : '';?>">
						<i class="fas fa-credit-card payment-icon"></i>
						<span class="payment-label">Card</span>
						<div id="icon-container" class="icon-container">
							<?php foreach ($site->getPaymentCards() as $card) { ?>
								<i class="fab <?php echo esc_attr($card_fa_logos[$card]); ?>"></i>
							<?php } ?>
						</div>
					</label>
				</div>

				<div id="payment_cards" class="payment_method_container <?php echo $gateway_id == 'stripe_connect' ? 'no-padding' : 'add-box-shadow';?>">
					<!-- <h4 class="payment-method-header">Credit Card Details</h4> -->

					<?php if (!$billing_address && $billing_country_required) { ?>
						<div class="form-group country-required-form-group">
							<div class="rezgo-form-row">
								<div class="col-12 rezgo-form-input">
									<label for="tour_country" class="control-label rezgo-form-label">Country</label>
									<select class="form-select required" name="tour_country" id="tour_country">
										<option value=""></option>
										<?php foreach ($site->getRegionList() as $iso => $name) { ?>
											<option value="<?php echo esc_attr($iso); ?>" <?php echo (($iso == $companyCountry) ? 'selected' : ''); ?>><?php echo ucwords(esc_html($name)); ?></option>
										<?php } ?>
									</select>
								</div>
							</div>
						</div>
					<?php } ?>

					<?php if ($gateway_id == 'stripe_connect') { ?>

						<script src="https://js.stripe.com/dahlia/stripe.js"></script>

						<form id="payment-form">
							<div id="payment-element">
								<!--Stripe.js injects the Payment Element-->
							</div>
						</form>

						<script>
							// visually hiding payment method label UI for stripe, autoselecting 'Credit Card' option to disable validation 
							jQuery('#payment_method_credit').prop('checked', true);

							let stripe = Stripe('<?php echo $company->stripe_public_key; ?>', {stripeAccount: '<?php echo $company->public_gateway_token; ?>'});
							let clientSecret, paymentElement, elements;

							// no need to create PI on return_url or if booking total is 0
							<?php if (!$stripe_return_url && $complete_booking_total != 0) { ?> 
								// check if cart has gift card / tip attached, we have to wait for the FE to recalculate the total w/ tip and GC before initializing payment element 
								<?php if (!$cart_payment_block->gift_card && !$cart_payment_block->tip) { ?>
									initializeStripe(<?php echo $complete_booking_total; ?>);
								<?php } else { ?>

									<?php if ($cart_payment_block->gift_card) { ?>
										const gcInterval = setInterval(async () => {
											if (gc_loaded) {
												clearInterval(gcInterval);

												let total_value = jQuery('#total_value').attr('rel');
												initializeStripe(total_value);
											}
										}, 1500); 
									<?php } else { ?>
										setTimeout(() => {
											let total_value = jQuery('#total_value').attr('rel');
											initializeStripe(total_value);
										}, 4000);
									<?php } ?>

								<?php } ?> 
							<?php } ?> 

							// Fetches a payment intent and captures the client secret
							async function initializeStripe(amount) {
								if (amount > 0) {

									const appearance = {
										rules: {
											'.AccordionItem': {
												color: 'var(--colorText)',
												border: '2px solid #E0E6EB',
												borderRadius: '6px',
											},

											'.AccordionItem:hover': {
												color: 'var(--colorText)',
												borderColor: '#ccc',
												boxShadow: 'rgba(0, 0, 0, 0.12) 0px 3px 6px 0px',
											},

											'.AccordionItem--selected': {
												borderColor: '#ccc',
												boxShadow: 'rgba(0, 0, 0, 0.12) 0px 3px 6px 0px',
											},

											// See all supported class names and selector syntax below
										},
										inputs: 'condensed',
										labels: 'auto'	
									}

									const createClientSecret = async (extraParams = "") => {
										const res = await fetch("<?php echo admin_url('admin-ajax.php'); ?>" + "?action=rezgo&method=gateways_stripe&rezgoAction=stripe_create&amount=" + amount +
											"&rezgoSource=" + rezgoSource +
											"&type_id=" + type_id + extraParams,
											{
												method: "POST",
												headers: { "Content-Type": "application/json" },
											}
										).then(r => r.json());

										return res.client_secret;
									};

									if (!payment_page) {
										// try retrieving payment intent before initializing elements
										const retrieveClientSecret = await fetch(
											"<?php echo admin_url('admin-ajax.php'); ?>" + "?action=rezgo&method=gateways_stripe&rezgoAction=get_client_secret_id&rezgoSource=" + rezgoSource + "&type_id=" + type_id
										).then(r => r.json());

										// check if transaction data contains client_secret_id
										if (retrieveClientSecret.transaction_data.hasOwnProperty("client_secret_id")) {
											clientSecret = retrieveClientSecret.transaction_data.client_secret_id;
										} else {
											clientSecret = await createClientSecret('<?php echo $pr_page ? '&trans_num='.(string)($payment->trans_num ?? $payment->id_num) : ''; ?>');

											// save client_secret_id to verify_transactions table
											await fetch("<?php echo admin_url('admin-ajax.php'); ?>" + "?action=rezgo&method=gateways_stripe&" +  new URLSearchParams({
													rezgoAction: 'save_client_secret_id',
													type_id: type_id,
													rezgoSource: rezgoSource,
													client_secret_id: clientSecret,
												}).toString()
											).then(r => r.json());
										}
									} else {
										clientSecret = await createClientSecret();
									}

									elements = stripe.elements({ clientSecret, appearance });

									const paymentElementOptions = {
										layout: {	
											type: 'accordion',
											defaultCollapsed: false,
										},
										paymentMethodOrder: ['card', 'apple_pay', 'google_pay'],
										wallets: {
											'applePay': 'auto', 
											'googlePay' : 'auto',
											'link' : 'never',
										}
									};

									paymentElement = elements.create("payment", paymentElementOptions);
									paymentElement.mount("#payment-element");

									paymentElement.on('ready', function(event) {
										removePaymentLoader(0);
									});

									const { paymentIntent, error } = await stripe.retrievePaymentIntent(clientSecret);

									let payment_intent_id = paymentIntent.id;

									if (payment_page) {
										jQuery.ajax({
											type: 'POST',
											url: '<?php echo admin_url('admin-ajax.php'); ?>' + '?action=rezgo&method=book_ajax',
											data: { 
												rezgoAction: 'update_expected',
												expected: jQuery('#expected').val()
											},
											success: function(res){
												console.log(res);
											},
											error: function(error) {
												console.log(error);
											}
										});
									}

									// unselect all other payment methods when any of the stripe payment methods are selected
									paymentElement.on('focus', function(event) {
										jQuery('.payment_method_box').slideUp();
										jQuery('.rezgo-payment-method').prop('checked', false);
										jQuery('#payment_method_credit').prop('checked', true);
									});
								}
							}

						</script>

					<?php } elseif ($gateway_id == 'stripe_connect_old') { ?>

						<!-- Stripe Elements -->
						<script src="https://js.stripe.com/v3/"></script>
						<style>
							/* From - https://stripe.com/docs/stripe-js */
							.StripeElement {
								box-sizing: border-box;
								height: 34px;
								padding: 8px 12px;
								border: 1px solid #CCC;
								border-radius: 4px;
								background-color: white;
								box-shadow: none;
								-webkit-transition: box-shadow 150ms ease;
								transition: box-shadow 150ms ease;
							}

							.StripeElement--focus {
								border-color: #66afe9;
								outline: 0;
								-webkit-box-shadow: inset 0 1px 1px rgba(0, 0, 0, .075), 0 0 8px rgba(102, 175, 233, .6);
								box-shadow: inset 0 1px 1px rgba(0, 0, 0, .075), 0 0 8px rgba(102, 175, 233, .6);
							}

							.StripeElement--invalid {
								border-color: #fa755a;
							}

							.StripeElement--webkit-autofill {
								background-color: #fefde5 !important;
							}

							#stripe_cardholder_name {
								height: 34px;
							}

							#stripe_cardholder_name::placeholder {
								opacity: 1;
								color: #aab7c4;
								-webkit-font-smoothing: antialiased;
							}

							#stripe_cardholder_name_error {
								padding: 0 0 5px 0;
							}

							#stripe_cardholder_name,
							#card-element {
								font-family: 'Helvetica Neue', sans-serif;
								max-width: 400px;
							}

							.stripe-payment-title {
								font-size: 16px;
							}

							#card-element {
								margin-top: 5px;
							}

							#card-errors {
								padding: 5px 0;
								color: var(--error-color);
								font-size: 14px;
							}

							@media screen and (max-width: 650px) {
								#secureFrame {
									width: 100%;
									height: 400px;
								}
							}

							@media screen and (max-width: 500px) {

								#stripe_cardholder_name,
								#card-element {
									font-size: 13px;
									max-width: 350px;
								}
							}
						</style>
						<div class="form-row">

							<input id="stripe_cardholder_name" class="StripeElement form-control" name="stripe_cardholder_name" placeholder="Name on Card">
							<span id="stripe_cardholder_name_error" class="payment_method_error">Please enter the cardholder's name</span>

							<div id="card-element">
								<!-- Stripe Element will be inserted here. -->
							</div>

							<!-- Apple Pay  -->
							<div id="payment-request-button">
								<!-- A Stripe Element will be inserted here. -->
							</div>

							<!-- Used to display form errors. -->
							<div id="card-errors" role="alert"></div>

							<input type="hidden" name="client_secret" id="client_secret" value="" />

						</div>

						<script>

							var clientSecret = '';
							var paymentId = '';

							// Create a Stripe client.
							let stripe = Stripe('<?php echo $company->stripe_public_key; ?>', {stripeAccount: '<?php echo $company->public_gateway_token; ?>'});

							// Create an instance of Elements.
							var style = {
								base: {
									color: '#32325d',
									fontFamily: '"Helvetica Neue", Helvetica, sans-serif',
									fontSmoothing: 'antialiased',
									fontSize: '14px',
									'::placeholder': {
										color: '#aab7c4'
									}
								},
								invalid: {
									color: '#a94442',
									iconColor: '#a94442'
								}
							};

							var cardHolder = jQuery('#stripe_cardholder_name');
							var cardInput = document.getElementById('card-element');

							var elements = stripe.elements();

							var card = elements.create('card', {
								style: style,
								hidePostalCode: true,
								disableLink: true,
							});

							// Add an instance of the card Element into the #card-element div.
							card.mount('#card-element');

							var displayError = document.getElementById('card-errors');

							// create stripe error state to handle form error submission
							stripe_error = 1;

							// Handle real-time validation errors from the card Element.
							card.addEventListener('change', function(event) {

								if (event.error) {
									displayError.textContent = event.error.message;
									stripe_error = 1;
									cardInput.style.borderColor = '#a94442';
								} else if (event.empty) {
									displayError.textContent = 'Please enter your Credit Card details';
									stripe_error = 1;
								} else {
									displayError.textContent = '';
									stripe_error = 0;
									cardInput.style.borderColor = '#ccc';
								}
							});

							cardHolder.change(function () {
								if (jQuery(this).val() == '') {
									jQuery('#stripe_cardholder_name_error').show();
									jQuery(this).css({'borderColor': '#a94442'});
									stripe_error = 1;
								} else {
									jQuery('#stripe_cardholder_name_error').hide();
									jQuery(this).css({'borderColor': '#ccc'});
									stripe_error = 0;
								}
							});
						</script>

					<?php } elseif ($gateway_id == 'tmt') { ?>

						<h4 class="payment-method-header">You will be asked for your credit card details when completing your booking</h4>

						<script src="https://payment.tmtprotects.com/tmt-payment-modal.3.6.1.js"></script>
						
					<?php } elseif ($gateway_id == 'square') { ?>

						<script type="text/javascript" src="https://<?php echo DEBUG_STATE_SQUARE === 1 ? 'sandbox.' : '' ?>web.squarecdn.com/v1/square.js"></script>

						<div class="form-row rezgo-booking-payment-body">
							<input id="square_cardholder_name" class="form-control SquareElement" name="square_cardholder_name" placeholder="Name on Card">
							<span id="square_cardholder_name_error" class="payment_method_error">Please enter the cardholder's name</span>

							<div id="card-element">
								<!-- Stripe Element will be inserted here. -->
							</div>

							<!-- Used to display form errors. -->
							<div id="card-errors" role="alert"></div>

							<input type="hidden" name="client_secret" id="client_secret" value="" />
						</div>
						
						<style>
							/* From - https://stripe.com/docs/stripe-js */

							.rezgo-booking-payment-body {
								padding: 0 0 8px 0;
							}

							#square_cardholder_name {
								height: 48px;
								border-radius: 6px;
							}

							#square_cardholder_name:focus {
								border: 2px solid #00f;
								outline: none !important;
								box-shadow: none;
								-moz-box-shadow: none;
								-webkit-box-shadow: none;
							}


							#square_cardholder_name::placeholder {
								opacity: 1;
								color: #aab7c4;
								font-weight: 400;
							}

							#square_cardholder_name_error {
								padding: 0 0 5px 0;
							}

							#square_cardholder_name,
							#card-element {
								font-family: 'Helvetica Neue', sans-serif;
							}

							.square-payment-title {
								font-size: 16px;
							}

							#card-element {
								margin: 5px 0;
							}

							.sq-card-message {
								display: none;
							}
                            .square_threeds_iframe {
                            top: auto !important;
                            bottom: 0 !important;
                            }

							@media screen and (max-width: 650px) {
								#secureFrame {
									width: 100%;
									height: 400px;
								}
							}

							@media screen and (max-width: 500px) {

								#square_cardholder_name,
								#card-element {
									font-size: 14px;
								}
							}
						</style>

						<script>
                            // console.log(overall_total);
							// let order_total = jQuery("#expected").val() * 1;
							var cardHolder = jQuery('#square_cardholder_name');
							var cardInput = document.getElementById('card-element');
							var card;
							var square_invalid_error = 0;
							var app_id;
                            var location_id = "<?php echo DEBUG_STATE_SQUARE === 1 ? 'LFGY97FK51926' : 'LT4MS5Z8V99YC'; ?>";
							var ajax_success = false;

							square_error = 1;

							function createSquareCard() {

								jQuery.ajax({
									url: '<?php echo admin_url('admin-ajax.php'); ?>' + '?action=rezgo&method=gateways_square&amount=' + overall_total + '&currency=<?php echo $currency_base; ?>',
									context: document.body,
									dataType: "json",
									data: {
										rezgoAction: 'square_card_init'
									},
									success: function (data) {
										app_id = data.app_id;
                                        location_id = data.location_id ? data.location_id : location_id;

										// Set the flag to true indicating AJAX call success
										ajax_success = true;
										addSquareContents();                                          
									}
								});

							}
							
							/************ Styles for Square Element **************/
							const style = {
								'.input-container.is-focus': {
									borderColor: '#006AFF',
								},
								'.input-container.is-error': {
									borderColor: '#CC0000',
								},
								input: {
									fontFamily: '"Helvetica Neue", Helvetica, sans-serif',
									fontSize: '14px',
								},
								'input::placeholder': {
									color: '#808d9d',
								},
								'input.is-error': {
									color: '#CC0000',
								},

								'@media screen and (max-width: 500px)': {
									'input': {
										'fontSize': '14px',
									}
								}
							};

							/************ create square error state to handle form error submission *************/

							function displayErrors(error_message) {
								const error_div = document.getElementById('card-errors');
								error_div.textContent = error_message;
								error_div.style.visibility = 'visible';
								square_error = 1;
							}

							function clearPreviousError() {
								const error_div = document.getElementById('card-errors');
								error_div.textContent = '';
								error_div.style.visibility = 'hidden';
								square_invalid_error = 1;
								jQuery("#card-element").css('border', 'none');
							}

							/*************** Initialize square payment card ***************/
							function initializeCard(payments) {
								return payments.card({
									style: style
								}).then((card) => {

									return card.attach('#card-element').then(() => card);
								});
							}

							createSquareCard();

							/*************** Square payment card Init process ***************/
							document.addEventListener('DOMContentLoaded', function () {
								if (ajax_success) {
									addSquareContents();
								}
							});

							function addSquareContents() {
								let payments;

								if (!window.Square) {
									throw new Error('Square.js failed to load properly');
								}

								payments = window.Square.payments(app_id, location_id);

								initializeCard(payments).then((initializedCard) => {
									card = initializedCard;

									/************* Add event listener for error class added **************/
									card.addEventListener('errorClassAdded', (event) => {
										clearPreviousError();
										const errorMessage = jQuery('.sq-card-message.sq-visible').text();
										displayErrors(errorMessage);
										square_invalid_error = 1;
										square_error = 1;

									});

									card.addEventListener('focus', (event) => {
										jQuery("#card-element").css('border', 'none');  
									});

									/************* Add event listener for focus class removed **************/
									card.addEventListener('focusClassRemoved', (event) => {
										/*********  Clear any previous error messages *********/
										clearPreviousError();
										/********  Check for empty fields ********/
										if (event.detail.previousState.isEmpty) {
											displayErrors('Please fill out all required fields.');
											square_error = 1;
										} else {
											/************ Clear any previous error messages only if no square errors ***********/
											if (!event.detail.previousState.hasErrorClass) {
												clearPreviousError();
												square_error = 0;
											}
										}

									});

								}).catch((error) => {
									console.error('Initializing Card failed', error);
								});
							}

							cardHolder.change(function () {
								if (jQuery(this).val() == '') {
									jQuery('#square_cardholder_name_error').show();
									jQuery(this).css("border-color", "#a94442");
									square_error = 1;
								} else {
									jQuery('#square_cardholder_name_error').hide();
									jQuery(this).css("border-color", "#ccc");
									square_error = 0;
								}
							});
						</script>

					<?php } else { ?>

						<?php if (REZGO_WORDPRESS) { ?>
							<iframe scrolling="no" frameborder="0" name="tour_payment" id="tour_payment" src="<?php echo home_url(); ?>?rezgo=1&mode=booking_payment"></iframe>

						<?php } else { ?>
							
							<iframe scrolling="no" frameborder="0" name="tour_payment" id="tour_payment" src="<?php echo $site->base; ?>/booking_payment.php"></iframe>
						<?php } ?>

						<script type="text/javascript">
							iFrameResize({
								enablePublicMethods: true,
								scrolling: false
							}, '#tour_payment');
						</script>

					<?php } ?>

				</div> <!-- div payment_cards -->

			<?php
			} else if ($pay['name'] == 'PayPal Checkout') {
			?>

				<div class="rezgo-input-radio" id="paypal-url">
					<input type="radio" name="payment_method" id="payment_method_<?php echo esc_attr($pmc); ?>" class="rezgo-payment-method required" value="<?php echo $pay['name']; ?>" />
					<label class="no-box-shadow non-cc-method" for="payment_method_<?php echo esc_attr($pmc); ?>">
						<img class="payment-icon" src="<?php echo $site->path; ?>/img/logos/paypal_logo.png" style="height:25px; width:auto;">
						<span class="payment-label">PayPal</span>
					</label>

					<div id="payment_method_<?php echo esc_attr($pmc); ?>_box" class="payment_method_box add-box-shadow" style="display:none;">

					<div id="payment_method_<?php echo $pmc; ?>_container" class="payment_method_container">
						<h4 class="payment-method-header" id="paypal-button-header">Click to pay with PayPal</h4>
						<div id="paypal-button-container" style="max-width: 400px; margin-top:20px;"></div>

						<span id="paypal_error" class="payment_method_error">
							<br>Please proceed with PayPal before completing your booking
						</span>
					</div>

					<!-- used for validating that the user paid via paypal before submitting -->
					<input type="hidden" id="paypal_checkout_id" value="">

				</div>

				</div>

				<script>
					var paypal_checkout = '';
					function updatePaypalCheckout(complete_booking_total) {
						jQuery.ajax({
							url: '<?php echo admin_url('admin-ajax.php'); ?>' + '?action=rezgo',
							context: document.body,
							dataType: "json",
							data: { 
								method: 'gateways_paypal',
								rezgoAction: 'paypal_get_url',
								amount: complete_booking_total,
							},
							complete: function(data) {

								data = JSON.parse(data.responseText);
								let script = document.createElement('script');
								script.onload = function() {
									paypal_checkout = data.checkout;
									paypalCheckoutRender();
								};
								script.src = data.url;
								script.setAttribute('data-partner-attribution-id', 'Rezgo_STP_PPCP');
								document.head.appendChild(script);
							}
						});
					}
					updatePaypalCheckout('<?php echo $complete_booking_total; ?>');
				</script>

			<?php
			} else if ($payment_page) {

				$set_name = $pay['name']; ?>
				<div class="rezgo-input-radio">
					<input type="radio" name="payment_method" id="payment_method_<?php echo esc_attr($pmc); ?>" class="rezgo-payment-method required" value="<?php echo $pay['name']; ?>" />
					<label class="<?php echo !$pay['add'] ? 'add-border-bottom' : 'no-box-shadow'; ?> non-cc-method" for="payment_method_<?php echo esc_attr($pmc); ?>">
						<i class="far fa-money-check-edit-alt payment-icon"></i>
						<?php echo $set_name; ?>
					</label>

					<?php if ($pay['add']) { ?>
						<div id="payment_method_<?php echo esc_attr($pmc); ?>_box" class="payment_method_box add-box-shadow" style="display:none;">
							<div id="payment_method_<?php echo esc_attr($pmc); ?>_container" class="payment_method_container">
								<?php if ($pay['add']) { ?>
									<input type="text" id="payment_method_<?php echo esc_attr($pmc); ?>_field" class="form-control payment_method_field" name="payment_method_add" placeholder="<?php echo esc_attr($pay['add']); ?>" value="" disabled="disabled" />
									<span id="payment_method_<?php echo esc_attr($pmc); ?>_error" class="payment_method_error">Please enter a value</span>
								<?php } ?>
							</div>
						</div>
					<?php } ?>
				</div>
				
		<?php

			}

			$pmc++;
		} // end foreach($site->getPaymentMethods()
		?>

		<!-- show only when payment is not required -->
		<div class="rezgo-input-radio no-payment" style="display:none;">
			<input type="radio" name="payment_method" id="no_payment_required" class="rezgo-payment-method required" value="None">
			<label class="add-border-bottom non-cc-method">
				<i class="far fa-check-circle payment-icon"></i>
				No payment required
			</label>
		</div>

	</div><!-- // #payment_methods -->
	
	<div class="checkout-payment-loading-container">
		<div class="payment-element-loading element-1"></div>
		<div class="payment-element-loading element-2"></div>
		<div class="payment-element-loading element-3"></div>
		<div class="payment-element-loading element-4"></div>
	</div>

	<div class="modal fade" tabindex="-1" role="dialog" aria-labelledby="scaModal" aria-hidden="true" id="sca_modal" style="bottom:0 !important; top:auto !important;">
		<div class="modal-dialog modal-md" style="top: calc(100% - 700px);">
			<div class="modal-content">
				<div class="modal-header">
					<h4 class="modal-title" style="position:relative; top:3px; float:left;">Card Validation</h4>
					<button type="button" class="close" data-bs-dismiss="modal" aria-label="Close" style="width:50px; text-decoration:none; background: 0; border: 0; right: 20px; position:absolute; padding: 0;">
						<span aria-hidden="true" style="font-size:32px;">&times;</span>
					</button>
					<div class="clearfix"></div>
				</div>
				<div class="modal-body" id="sca_modal_content" style="height:640px;">
					<iframe style="border:0; width:100%; height:100%;" name="sca_modal_frame" id="sca_modal_frame"></iframe>
				</div>
			</div>
		</div>
	</div>
	
	<div id="lockout-dialog" style="display:none;">
		<div class="lockout-msg-container">
			<i class="fad fa-circle-notch fa-spin"></i>
			<p class="lockout-msg">Please wait while your booking is completed</p>
		</div>
	</div>

	<script>

		var response; // needs to be global to work in timeout
		let scaModal = new bootstrap.Modal(document.getElementById('sca_modal'));

		var ca_states = <?php echo json_encode( $site->getRegionList('ca') ); ?>;
        var us_states = <?php echo json_encode( $site->getRegionList('us') ); ?>;
        var au_states = <?php echo json_encode( $site->getRegionList('au') ); ?>;

		let payment_action, payment_url;
		if (pr_page) {
			payment_url = 'payment_ajax';
			payment_action = 'add_payment';
		} else if (gc_page) {
			payment_url = 'gift_card_ajax';
			payment_action = 'addGiftCard';
		}

		function removePaymentLoader(timeOut) {
			setTimeout(() => {
				jQuery('#payment_info').css('min-height', 'auto');
				jQuery('.checkout-payment-loading-container').fadeOut();
			}, timeOut);
		}

		<?php if ($gateway_id != 'stripe_connect' || $complete_booking_total == 0) { ?>
			removePaymentLoader(1500);
		<?php } ?>

		function paymentLockout() {
			jQuery('#rezgo-order-wrp').addClass('payment-lockout');
			jQuery('#rezgo-book-wrp').addClass('payment-lockout');
			jQuery('#lockout-dialog').show();
		}

		function removePaymentLockout() {
			setTimeout(() => {
				jQuery('#rezgo-order-wrp').removeClass('payment-lockout');
				jQuery('#rezgo-book-wrp').removeClass('payment-lockout');
				jQuery('#lockout-dialog').hide();
			}, 1000);
		}	

		function analytics_purchase(order_code) {

			<?php if ($analytics_ga4) { ?>
				// gtag purchase
				gtag("event", "purchase", {
					transaction_id: order_code,
					value: parseFloat(<?php echo $cart_subtotal_analytics; ?>),
					tax: <?php echo abs($overall_taxes); ?>,
					currency: "<?php echo esc_html($company->currency_base); ?>",
					<?php echo isset($_COOKIE['rezgo_promo']) ? 'coupon: ' .'"'.esc_html($_COOKIE['rezgo_promo'] ?? $site->cart_trigger_code).'"' . ',': ''; ?>
					<?php echo array_sum($cart_discount) > 0 ? 'discount: ' .esc_html((float)array_sum($cart_discount)). ',': ''; ?>
					items: [
						<?php $tag_index = 1;
							foreach ($cart as $ga4_item){ 
							$new_ga4_price = $ga4_item->package ? $ga4_item->package_item_after_discount : $ga4_item->sub_total;
						?>
						{
							item_id: "<?php echo esc_html($ga4_item->uid); ?>",
							item_name: "<?php echo esc_html(htmlentities(trim($ga4_item->item))); ?>",
							item_category: "<?php echo esc_html(htmlentities(trim($ga4_item->option))); ?>",
							<?php echo isset($_COOKIE['rezgo_promo']) ? 'coupon: ' .'"'.esc_html($_COOKIE['rezgo_promo'] ?? $site->cart_trigger_code).'"' . ',': ''; ?>
							<?php echo $cart_discount[$tag_index] > 0 ? 'discount: ' .esc_html((float)$cart_discount[$tag_index]). ',': ''; ?>
							price: Number(parseFloat(<?php echo esc_html((float) ($new_ga4_price / $ga4_item->pax)); ?>).toFixed(2)),
							affiliation: 'Rezgo',
							quantity: <?php echo esc_html($ga4_item->pax); ?>,
							index: <?php echo esc_html($tag_index); ?>,
						},
					<?php $tag_index++; } unset($tag_index); ?>
					]
				});
			<?php } ?>

			<?php if ($analytics_gtm) { ?>
				// tag manager purchase
				window.dataLayer = window.dataLayer || []; // Check the dataLayer is exists and an array
				window.dataLayer.push({ ecommerce: null });  // Clear the previous ecommerce object.
				window.dataLayer.push({
					event: "purchase",
					ecommerce: {
						transaction_id: order_code,
						value: parseFloat(<?php echo $cart_subtotal_analytics; ?>),
						tax: <?php echo abs($overall_taxes); ?>,
						currency: "<?php echo esc_html($company->currency_base); ?>",
						<?php echo isset($_COOKIE['rezgo_promo']) ? 'coupon: ' .'"'.esc_html($_COOKIE['rezgo_promo'] ?? $site->cart_trigger_code).'"' . ',': ''; ?>
						<?php echo array_sum($cart_discount) > 0 ? 'discount: ' .esc_html((float)array_sum($cart_discount)). ',': ''; ?>
						items: [
							<?php $tag_index = 1;
								foreach ($cart as $gtm_item){ 
								$new_gtm_price = $gtm_item->package ? $gtm_item->package_item_after_discount : $gtm_item->sub_total;
							?>
							{
								item_id: "<?php echo esc_html($gtm_item->uid); ?>",
								item_name: "<?php echo esc_html(htmlentities(trim($gtm_item->item))); ?>",
								item_category: "<?php echo esc_html(htmlentities(trim($gtm_item->option))); ?>",
								price: Number(parseFloat(<?php echo esc_html((float) ($new_gtm_price / $gtm_item->pax)); ?>).toFixed(2)),
								affiliation: 'Rezgo',
								quantity: <?php echo esc_html($gtm_item->pax); ?>,
								<?php echo isset($_COOKIE['rezgo_promo']) ? 'coupon: ' .'"'.esc_html($_COOKIE['rezgo_promo'] ?? $site->cart_trigger_code).'"' . ',': ''; ?>
								<?php echo $cart_discount[$tag_index] > 0 ? 'discount: ' .esc_html((float)$cart_discount[$tag_index]). ',': ''; ?>
								index: <?php echo esc_html($tag_index); ?>,
							},
							<?php $tag_index++; } unset($tag_index); ?>
						]
						},
						user_data: {
							email: '<?php echo $lead_passenger['email'] ?: ''; ?>',                     
							phone_number: jQuery('#tour_phone_number').val() ? jQuery('#tour_phone_number').val() : '',      
							address: {
								first_name: '<?php echo $lead_passenger['first_name'] ?: ''; ?>',
								last_name:'<?php echo $lead_passenger['last_name'] ?: ''; ?>',
								street:  jQuery('#tour_address_1').val() ? jQuery('#tour_address_1').val() : '',
								city: jQuery('#tour_city').val() ? jQuery('#tour_city').val() : '',
								region: jQuery('#tour_stateprov').val() ? jQuery('#tour_stateprov').val() : '',
								postal_code: jQuery('#tour_postal_code').val() ? jQuery('#tour_postal_code').val() : '',
								country: jQuery('#tour_country').val() ? jQuery('#tour_country').val().toUpperCase() : ''
							}
						}
					});
			<?php } ?>
			
			<?php if ($meta_pixel) { ?>
				fbq('track', 'Purchase', { 
					value: parseFloat(<?php echo $cart_subtotal_analytics; ?>),
					currency: "<?php echo esc_html($company->currency_base); ?>",
					contents: [
						<?php $tag_index = 1;
							foreach ($cart as $pixel_item){ 
							$new_pixel_price = $pixel_item->package ? $pixel_item->package_item_after_discount : $pixel_item->sub_total;
						?>
						{
							"id": "<?php echo esc_html($pixel_item->uid); ?>",
							"name": "<?php echo esc_html(htmlentities(trim($pixel_item->item) . ' - ' . trim($pixel_item->option))); ?>",
							"coupon": "<?php echo isset($_COOKIE['rezgo_promo']) ? esc_html($_COOKIE['rezgo_promo']) : esc_html($site->cart_trigger_code); ?>",
							"price": Number(parseFloat(<?php echo esc_html((float) ($new_pixel_price / $pixel_item->pax)); ?>).toFixed(2)),
							"quantity": <?php echo esc_html($pixel_item->pax); ?>,
						},
						<?php $tag_index++; } unset($tag_index); ?>
						]
					}
				);
			<?php } ?>
		}

		async function pollPaymentStatus() {
			const interval = setInterval(async () => {
				const res = await fetch("<?php echo admin_url('admin-ajax.php'); ?>" + "?action=rezgo&method=gateways_stripe&" + 
					new URLSearchParams({ 
						rezgoAction: 'verify_transaction',
						type_id: type_id,
						rezgoSource: rezgoSource,
					}).toString()
				).then(r => r.json());

				// keep the cart on hold while polling
				if (payment_page) cartHold();

				if (res.transaction_data.status == 1) {
					stripePaymentCompleted = 1;

					if (payment_page && res.transaction_data.txid) {

						analytics_purchase(res.transaction_data.order_code);
						
						<?php if (REZGO_LITE_CONTAINER) { ?>
							let base_url = 'https://<?php echo esc_js($domain . '.' . $role . 'rezgo.com'); ?>/lite/cart/complete/thank-you/' + res.transaction_data.txid;
						<?php } else { ?>
							let base_url = '<?php echo esc_js($site->base); ?>/complete/thank-you/' + res.transaction_data.txid;
						<?php } ?>

							<?php echo LOCATION_WINDOW; ?>.location.replace(base_url);
							return true; // stop the html replace

						} else if (gc_page || pr_page) {

							jQuery('#payment_id').val(1); // needed to trigger the validate step on commit
							jQuery("input[name='payment_method']").val('Stripe Webhook'); // modify this so we know that the API can recognize the new stripe integration

							jQuery('#rezgo-payment-form').ajaxSubmit({
								url: '<?php echo admin_url('admin-ajax.php'); ?>' + '?action=rezgo',
								data: {
									method: payment_url,
									rezgoAction: payment_action
								},
								success: delay_response,
								error: function() {
									var body = 'Sorry, the system has suffered an error that it can not recover from.<br />Please try again later.<br />';
									reset_payment(body);
								}
							});
						}
						clearInterval(interval);
				} 
			}, 3000); // check every 3 seconds

			// Stop polling after 30 seconds
			setTimeout(() => clearInterval(interval), 30000);
		}

		// when user is returned to the URL after off site authentication with stripe
		<?php if ($stripe_return_url) { ?> 
			setTimeout(() => {
				<?php echo LOCATION_WINDOW; ?>.scrollTo(0, document.body.scrollHeight);
			}, 1200);

			let stripePaymentCompleted = 0;
			paymentLockout();
			pollPaymentStatus();

			// check after 31 seconds, if nothing, present an error to the user
			setTimeout(() => {
				if (!stripePaymentCompleted) {
					reset_payment('Sorry, an unknown error has occurred. If this keeps happening, please contact <?php echo addslashes($company->company_name); ?>.');

					// clean URI 
					const url = new URL(<?php echo LOCATION_WINDOW; ?>.location.href);
					const searchParams = new URLSearchParams(url.search);

					url.searchParams.delete('payment_intent');
					url.searchParams.delete('payment_intent_client_secret');
					url.searchParams.delete('redirect_status');

					// replace the current URL without refreshing
					<?php echo LOCATION_WINDOW; ?>.history.replaceState({}, '', url.toString());

					// re-initialize stripe client
					initializeStripe();
				}
			}, 31000);

		<?php } ?>

		function toggleCard() {

            let id = jQuery('input[name=payment_method]:checked').attr('id');
            let animateSpeed = 250;

			setTimeout(() => {
            	jQuery('.rezgo-billing-wrp').fadeIn(animateSpeed);
			}, 150);

            //reset stripe_error to allow form to be submitted
            stripe_error = 0;
            square_error = 0;

			<?php if ($gateway_id == 'stripe_connect') { ?>
				// clear values and collapse element
				if (paymentElement) { 
					paymentElement.clear();
					paymentElement.collapse();
				}
			<?php } else { ?>
				if (id != 'payment_method_credit') {
					jQuery('#payment_cards').slideUp(animateSpeed);
				} 
			<?php } ?>

            jQuery('.payment_method_box').slideUp(animateSpeed);
            jQuery('.payment_method_field').attr('disabled', 'disabled');

            jQuery('#terms_other').hide();
            jQuery('#terms_credit_card').hide();

            jQuery(this).addClass('selected');

			<?php if (!$billing_address && $billing_country_required) { ?>
				jQuery('#tour_country').attr('disabled', true);
			<?php } ?>

            if (jQuery('input[name=payment_method]:checked').val() == 'Credit Cards') {

                <?php if ($gateway_id == 'stripe_connect_old') { ?>
                    // re enable stripe_error
                    stripe_error = 1;
                <?php }else if ($gateway_id == 'square') { ?>
                    square_error = 1;
                <?php } ?>

				jQuery('#payment_cards').slideDown(animateSpeed);

                jQuery('#terms_credit_card').show();

				<?php if (!$billing_address && $billing_country_required) { ?>
					jQuery('#tour_country').attr('disabled', false);
				<?php } ?>

            } else if (jQuery('input[name=payment_method]:checked').val() == 'PayPal') {

                jQuery('#terms_other').show();

            } else if (jQuery('input[name=payment_method]:checked').val() == 'PayPal Checkout') {

                jQuery('#terms_other').show();

                jQuery('#' + id + '_box').fadeIn(animateSpeed);
                jQuery('#' + id + '_field').attr('disabled', false);

            } else if (jQuery('input[name=payment_method]:checked').val() == 'None') {

                jQuery('#terms_other').show();

                jQuery('#' + id + '_box').fadeIn(animateSpeed);
                jQuery('#' + id + '_field').attr('disabled', false);

                jQuery('#rezgo-complete-payment').html('Complete Booking');

            } else {

                jQuery('#terms_other').show();

                jQuery('#' + id + '_box').fadeIn(animateSpeed);
                jQuery('#' + id + '_field').attr('disabled', false);

            }

        }

        let payment_count = jQuery("input[name='payment_method']").length;
		// no_payment_method is counted towards 'payment_count'
		if (payment_count === 2) {
            jQuery("input[name='payment_method']").eq(0).prop("checked", true);
            toggleCard();
        }

		jQuery('.rezgo-payment-method').click(function() {
			toggleCard();
		});

		function paypalCheckoutRender() {

			paypal.Buttons({
				style: {
					label: 'checkout'
				},
				fundingSource: paypal.FUNDING.PAYPAL,
				createOrder: function() { return paypal_checkout; },
				onApprove: function(data, actions) {

					jQuery('#payment_id').val(data.orderID);

					// used to flag this account as "added" for checkout
					// if we use payment_id, it might get caught from a stripe card input
					jQuery('#paypal_checkout_id').val(1);
					
					return actions.order.get().then(function(details) {

						console.log('order lookup response');

						jQuery('#paypal-button-header').hide();
						jQuery('#paypal-button-container').hide()
						
						setTimeout(function() {
							jQuery('#paypal-button-header').html('<span style="color:#003087;">Paying with <img src="<?php echo $site->path; ?>/img/logos/paypal.png" style="height:25px; width:auto; position:relative; top:-5px; left:5px;"></span>').fadeIn();
							jQuery('#paypal-button-container')
								.html('<label>' + details.payer.name.given_name + ' ' + details.payer.name.surname + '<br>' + details.payer.email_address + '</label><br><br><p>Your PayPal account will be charged when you complete your payment.</p>')
								.css('max-width', '100%').delay(500).fadeIn();	
						}, 500);
						
						let country = details.purchase_units[0].shipping.address.country_code;
						country = country.toLowerCase();
						
						if(details.payer.name.given_name) jQuery('#tour_first_name').val(details.payer.name.given_name);
						if(details.payer.name.surname) jQuery('#tour_last_name').val(details.payer.name.surname);
						
						if(details.purchase_units[0].shipping.address.address_line_1) jQuery('#tour_address_1').val(details.purchase_units[0].shipping.address.address_line_1);
						if(details.purchase_units[0].shipping.address.address_line_2) jQuery('#tour_address_2').val(details.purchase_units[0].shipping.address.address_line_2);
						
						if(details.purchase_units[0].shipping.address.admin_area_2) jQuery('#tour_city').val(details.purchase_units[0].shipping.address.admin_area_2);
						if(details.purchase_units[0].shipping.address.postal_code) jQuery('#tour_postal_code').val(details.purchase_units[0].shipping.address.postal_code);
						
						if(details.purchase_units[0].shipping.address.admin_area_1) jQuery('#tour_stateprov').val(details.purchase_units[0].shipping.address.admin_area_1).trigger('change');
						if(country) jQuery('#tour_country').val(country);
						
						jQuery('#paypal_error').hide();

						validate_form();
						
					});
					
				}
			}).render('#paypal-button-container');
			
		}

		// FORM SUBMIT functions
		function error_payment() {
			jQuery('#rezgo-book-errors').show();

			setTimeout(function(){
				jQuery('#rezgo-book-errors').hide();
			}, 8000);
		}

		function reset_payment(error_message) {
			console.log('error_message ' + error_message);

			removePaymentLockout();
			jQuery('#rezgo-complete-payment').removeAttr('disabled');
			payment_wait(false);

			jQuery('#rezgo-book-message').fadeIn();
			jQuery('#rezgo-book-message-body').html(error_message);
			jQuery('#rezgo-book-message-body').addClass('alert alert-warning');
		}

		function creditConfirm(token) {
			// the credit card transaction was completed, give us the token
			jQuery('#tour_card_token').val(token);
		}

		function payment_wait(wait) {
			if (wait) {
				jQuery('#rezgo-book-message-wait').show();
			} else {
				jQuery('#rezgo-book-message-body').html('');
				jQuery('#rezgo-book-message-wait').hide();
			}
		}

		// SCA passthrough data
    let passthrough = '';

    // show the sca challenge window if the gateway requires it
    function sca_window(mode, url, data, pass) {

		if(pass) passthrough = pass;

		if(mode == 'direct') {
			
			jQuery('.sca-direct-area').remove();
			jQuery('body').append('<div class="sca-direct-area">' + data + '</div>');
			
		}

		if(mode == 'iframe') {
			
			scaModal.show();
			setTimeout(() => {
				window.parent.scrollTo({ top:document.body.scrollHeight, left:0, behavior: "instant"} );
			}, 600);

			let content = data ? JSON.parse(data) : null;
			
			if(content) {
				
				// post content to 3DS frame
				let form = '<form action="' + url + '" method="post" target="sca_modal_frame" id="sca_post">';

				jQuery.each(content, function(index, value) {
					form += '<input type="hidden" name="' + index + '" value="' + value + '">';
				});
				
				form += '</form>';

				jQuery('body').append(form);
			
				jQuery('#sca_post').submit().remove();
				
			} else {
				
				// no post content, load directly into frame
				// this is needed to avoid frame-ancestors restrictions on some gateways like stripe
				jQuery('#sca_modal_frame').attr('src', url);
				
			}
			
		}

	}

    // called by the sca challenge window callback URL
    function sca_callback(code) {

        if(!code) return false;

        jQuery('#sca_modal').modal('hide');

        if(passthrough) {
            let data = JSON.parse(code); // parse data sent back from 3DS
            data.pass = passthrough; // add the passthrough data to the array
            code = JSON.stringify(data);
        }

        jQuery('#tour_card_token').val(code);
        jQuery('#payment_id').val(1); // needed to trigger the validate step on commit

        jQuery('#rezgo-book-message-body').html('Please wait one moment ...');
        jQuery('#rezgo-complete-payment').attr('disabled','disabled');
        jQuery('#rezgo-book-message').fadeIn();
        payment_wait(true);

		if (payment_page) {
			<?php if (REZGO_CAPTCHA_PUB_KEY) { ?>
				grecaptcha_submit();
			<?php } else { ?>
				regular_submit();
			<?php } ?>

		} else if (pr_page) {

			jQuery('#rezgo-payment-form').ajaxSubmit({
				url: '<?php echo admin_url('admin-ajax.php'); ?>' + '?action=rezgo',
				data: {
					method: payment_url,
					rezgoAction: payment_action
				},
				success: delay_response,
				error: function () {
					var body = 'Sorry, the system has suffered an error that it can not recover from.<br />Please try again later.<br />';
					jQuery('#rezgo-book-message-body').html(body);
					jQuery('#rezgo-book-message-body').addClass('alert alert-warning');
				}
			});

		} else if (gc_page) {

			// Submit the card token request and wait for a response
			jQuery('#rezgo-gift-payment').contents().find('#payment').submit();

			check_card_token();
		}

    }

	function validate_form() {
		return jQuery('#rezgo-payment-form').valid();
	}

	function log_action(log_action, payment_method, response) {
		jQuery.ajax({
			type: 'POST',
			url: '<?php echo admin_url('admin-ajax.php'); ?>' + '?action=rezgo&method=book_ajax',
			data: { 
				rezgoAction: 'log_action',
				log_action: log_action,
				payment_method: payment_method,
				response: response,
			},
			success: function(data){},
			error: function(error){}
		});
	}
	
	function getCookie(cname) {
		var name = cname + "=";
		var decodedCookie = decodeURIComponent(document.cookie);
		var ca = decodedCookie.split(';');
		for(var i = 0; i <ca.length; i++) {
			var c = ca[i];
			while (c.charAt(0) == ' ') {
				c = c.substring(1);
			}
			if (c.indexOf(name) == 0) {
				return c.substring(name.length, c.length);
			}
		}
		return "";
	}

    function submit_payment() {

		if (gc_page) { 
			<?php if($site->exists(REZGO_CAPTCHA_PUB_KEY)) { ?>	
			verifyRecaptcha();
			<?php } ?>
		}
    
        let validate_check = validate_form();
        let payment_method = jQuery('input:radio[name=payment_method]:checked').val();

        jQuery('#rezgo-complete-payment').attr('disabled','disabled');
        jQuery('#rezgo-book-message-body').removeClass('alert alert-warning');
        jQuery('#rezgo-book-message-body').html('');
        jQuery('#rezgo-book-terms').fadeIn();

        // if we set a card token via a SCA challenge, clear it for a potential new one
        if(passthrough) {
            jQuery('#tour_card_token').val('');
            jQuery('#payment_id').val('');
        }
    
        // only activate on actual form submission, check payment info
        if(overall_total > 0) {

			log_action('submit payment', payment_method);

            var force_error = 0;

			if (payment_method == 'Credit Cards') {

				<?php if ($gateway_id == 'stripe_connect') { ?>

					if (validate_check) {
						// add a hold to the cart items and check cart status before payment on the checkout flow
						if (payment_page) {
							jQuery.ajax({
								url: '<?php echo admin_url('admin-ajax.php'); ?>' + '?action=rezgo&method=book_ajax',
								type: 'POST',
								data: { rezgoAction: 'initiate_checkout'},
								success: function(res){
									res = JSON.parse(res);
									if (res.status == 1) {
										if ( !getCookie('cart_status')) {
											// no errors, proceed as usual
											removePaymentLockout();
											handleStripe();
										} else {
											// there is a cart status error, restart the checkout process 
											<?php $order_url = REZGO_LITE_CONTAINER ? $site->base . '/checkout/order' : $site->base . '/checkout/order/' . $site->cart_token; ?>
											<?php echo LOCATION_WINDOW; ?>.location.replace('<?php echo $order_url; ?>');
										}
									} else {
										removePaymentLockout();
										reset_payment('This cart is no longer valid.');
									}
								},
								error: function(error){}
							});
						} else {
							// else just go through with payment as usual
							handleStripe();
						}
					}

					// clear the existing credit card token, just in case one has been set from a previous attempt
					jQuery('#tour_card_token').val('');

					async function handleStripe(e) {
						const { error } = await stripe.confirmPayment({
							elements,
							confirmParams: {
								// redirect back to payment page, and check for payment intent status there
								return_url: return_url,
							},
							redirect: 'if_required'
						});

						// This point will only be reached if there is an immediate error when
						// confirming the payment. Otherwise, your customer will be redirected to
						// your `return_url`. For some payment methods like iDEAL, your customer will
						// be redirected to an intermediate site first to authorize the payment, then
						// redirected to the `return_url`.
						if (error) {
							setTimeout(() => {
								//payment page
								target_elem = document.getElementById("rezgo-book-step-two-nav");

								//gift card payment page
								if(target_elem == null) {
									target_elem = document.getElementById("rezgo-payment-form");
								}
								
								//payment request page
								if(target_elem == null) {
									target_elem = document.getElementById("rezgo-book-wrp");
								}
								
								if(target_elem != null) {
									target_elem.scrollIntoView(false);
								}
							}, 1200);
							if (error.code === "payment_intent_authentication_failure" || error.code == 'payment_intent_unexpected_state' || error.type === "card_error" || error.type === "validation_error") {
								reset_payment(error.message);
							} else {
								reset_payment("An unexpected error occurred. Please try again.");
							}

						} else {

							let stripePaymentCompleted = 0;
							paymentLockout();
							pollPaymentStatus();

							// check after 31 seconds, if nothing, present an error to the user (this only applies to booking payment page)
							if (payment_page) {
								setTimeout(() => {
									if (!stripePaymentCompleted) {
										reset_payment('Sorry, an unknown error has occurred. If this keeps happening, please contact <?php echo addslashes($company->company_name); ?>.');

										// clean URI 
										const url = new URL(<?php echo LOCATION_WINDOW; ?>.location.href);
										const searchParams = new URLSearchParams(url.search);

										url.searchParams.delete('payment_intent');
										url.searchParams.delete('payment_intent_client_secret');
										url.searchParams.delete('redirect_status');

										// replace the current URL without refreshing
										<?php echo LOCATION_WINDOW; ?>.history.replaceState({}, '', url.toString());

										// re-initialize stripe client
										initializeStripe();
									}
								}, 31000);
							}
						}
					}

				<?php } else if ($gateway_id == 'stripe_connect_old') { ?>

					// catch empty fields on stripe
					if (jQuery('#card-element').hasClass('StripeElement--empty')) {
						jQuery('#card-element').css('border-color', '#a94442');
						jQuery('#card-errors').text('Please enter your Credit Card details');
						stripe_error = 1;
					}
					if (jQuery('#stripe_cardholder_name').val() == '') {
						jQuery(this).css({
							'borderColor': '#a94442'
						});
						jQuery('#stripe_cardholder_name_error').show();
						stripe_error = 1;
					}
				<?php } elseif ($gateway_id == 'square') { ?>
					let tokenized_square_card = false;
					if (cardHolder.val() == '') {

						jQuery('#square_cardholder_name').css("border-color", "#a94442");
						jQuery('#square_cardholder_name_error').show();
						square_error = 1;
					} else if(!validate_check){
                        jQuery('#rezgo-complete-payment').removeAttr('disabled');
			            return error_payment();
                    } else {
						try {
							let sq_billing_details = {};
							if (payment_page) {
								sq_billing_details = {
									givenName: '<?php echo $lead_passenger['first_name'] ?: 'First'; ?>',
                                    familyName: '<?php echo $lead_passenger['last_name'] ?: 'Last'; ?>',
                                    email: '<?php echo $lead_passenger['email'] ?: 'email@address.com'; ?>',
								}
							} else if(gc_page) {
								sq_billing_details = {
									givenName: jQuery('#billing_first_name').val() ? jQuery('#billing_first_name').val() : 'First',
                                    familyName: jQuery('#billing_last_name').val() ? jQuery('#billing_last_name').val() : 'Last',
                                    email: jQuery('#billing_email').val() ? jQuery('#billing_email').val() : 'email@address.com',
								}
							}

                            const verification_details = {
                                amount: Number(overall_total).toFixed(2),
                                currencyCode: '<?php echo $currency_base; ?>',
                                intent: 'CHARGE',
                                customerInitiated: true,
                                sellerKeyedIn: false,
                                billingContact: sq_billing_details
                            };

                            card.tokenize(verification_details).then(token_result => {
								jQuery('#tour_card_token').val();
								// console.log(token_result);
								if (token_result.status === 'OK') {
									jQuery('#tour_card_token').val(token_result.token);
									console.log(square_error);
									tokenized_square_card = true;

								} else {

									let error_message = `Tokenization failed with status: ${token_result.status}`;
									if (token_result.errors) {
										error_message += ` and errors: ${JSON.stringify(
											token_result.errors
										)}`;
									}
									square_error = 1;
									console.log(error_message);
									reset_payment(error_message);
								}
							}).catch(error => {
								// console.log("An error occurred during tokenization:", error);
								reset_payment("Payment Declined");
                                console.error("tokenize threw:", error);
							});
						} catch (error) {
							// console.log("Something went wrong during Tokenization");
							square_error = 1;
						}
					}
					if(!tokenized_square_card && square_error){
						jQuery('#card-element').css("border-radius", "6px");
						jQuery('#card-element').css("border", "#a94442 solid 1px");
						displayErrors('Please fill out all required fields.');
					}
				<?php } elseif ($gateway_id == 'tmt') { ?>

				<?php } else { ?>

					if (!jQuery('#tour_payment').contents().find('#payment').valid()) {
						force_error = 1;
					}

				<?php } ?>

			} else if (payment_method == 'PayPal Checkout') {

				if (!jQuery('#paypal_checkout_id').val()) {
					force_error = 1;
					jQuery('#paypal_error').show();
				}

			} else {
				// other payment methods need their additional fields filled
				var id = jQuery('input:radio[name=payment_method]:checked').attr('id');
				if (jQuery('#' + id + '_field').length != 0 && !jQuery('#' + id + '_field').val()) {
					// this payment method has additional data that is empty
					force_error = 1;

					jQuery('#' + id + '_field').css('border-color', '#a94442');
					jQuery('#' + id + '_error').show();
				}
			}
		} else if (overall_total <= 0) {
			stripe_error = 0;
			square_error = 0;
		}

		if (force_error || !validate_check || stripe_error || square_error) {

			jQuery('#rezgo-complete-payment').removeAttr('disabled');
			return error_payment();

		} else {

			log_action('passed all error checks', payment_method);

			<?php if ($analytics_ga4) { ?>
				// gtag add_payment_info
				gtag("event", "add_payment_info", {
					currency: "<?php echo esc_html($company->currency_base); ?>",
					value: parseFloat(<?php echo $cart_subtotal_analytics; ?>),
					payment_type: payment_method == 'None' && jQuery('input[name="gift_card"]').val() ? 'Gift Card' : payment_method,
					<?php echo isset($_COOKIE['rezgo_promo']) ? 'coupon: ' .'"'.esc_html($_COOKIE['rezgo_promo'] ?? $site->cart_trigger_code).'"' . ',': ''; ?>
					<?php echo array_sum($cart_discount) > 0 ? 'discount: ' .esc_html((float)array_sum($cart_discount)). ',': ''; ?>
					items: [
						<?php $tag_index = 1;
						foreach ($cart as $ga4_item) { 
								$new_ga4_price = $ga4_item->package ? $ga4_item->package_item_after_discount : $ga4_item->sub_total;
							?>
							{
								item_id: "<?php echo esc_html($ga4_item->uid); ?>",
								item_name: "<?php echo esc_html(htmlentities(trim($ga4_item->item))); ?>",
								item_category: "<?php echo esc_html(htmlentities(trim($ga4_item->option))); ?>",
								price: Number(parseFloat(<?php echo esc_html((float) ($new_ga4_price / $ga4_item->pax)); ?>).toFixed(2)),
								affiliation: 'Rezgo',
								quantity: <?php echo esc_html($ga4_item->pax); ?>,
								<?php echo isset($_COOKIE['rezgo_promo']) ? 'coupon: ' .'"'.esc_html($_COOKIE['rezgo_promo'] ?? $site->cart_trigger_code).'"' . ',': ''; ?>
								<?php echo $cart_discount[$tag_index] > 0 ? 'discount: ' .esc_html((float)$cart_discount[$tag_index]). ',': ''; ?>
								index: <?php echo $tag_index; ?>,
							},
						<?php $tag_index++; } unset($tag_index); ?>
					]
				});
			<?php } ?>

			<?php if ($analytics_gtm){ ?>
				// tag manager add_payment_info
				window.dataLayer = window.dataLayer || []; // Check the dataLayer is exists and an array
				window.dataLayer.push({ ecommerce: null });  // Clear the previous ecommerce object.
				window.dataLayer.push({
					event: "add_payment_info",
					ecommerce: {
						currency: "<?php echo esc_html($company->currency_base); ?>",
						value: parseFloat(<?php echo $cart_subtotal_analytics; ?>),
						payment_type: payment_method == 'None' && jQuery('input[name="gift_card"]').val() ? 'Gift Card' : payment_method,
						<?php echo isset($_COOKIE['rezgo_promo']) ? 'coupon: ' .'"'.esc_html($_COOKIE['rezgo_promo'] ?? $site->cart_trigger_code).'"' . ',': ''; ?>
						<?php echo array_sum($cart_discount) > 0 ? 'discount: ' .esc_html((float)array_sum($cart_discount)). ',': ''; ?>
						items: [
							<?php $tag_index = 1;
							foreach ($cart as $gtm_item) { 
								$new_gtm_price = $gtm_item->package ? $gtm_item->package_item_after_discount : $gtm_item->sub_total;
							?>
							{
								item_id: "<?php echo esc_html($gtm_item->uid); ?>",
								item_name: "<?php echo esc_html(htmlentities(trim($gtm_item->item))); ?>",
								item_category: "<?php echo esc_html(htmlentities(trim($gtm_item->option))); ?>",
								price: Number(parseFloat(<?php echo esc_html((float) ($new_gtm_price / $gtm_item->pax)); ?>).toFixed(2)),
								affiliation: 'Rezgo',
								quantity: <?php echo esc_html($gtm_item->pax); ?>,
								<?php echo isset($_COOKIE['rezgo_promo']) ? 'coupon: ' .'"'.esc_html($_COOKIE['rezgo_promo'] ?? $site->cart_trigger_code).'"' . ',': ''; ?>
								<?php echo $cart_discount[$tag_index] > 0 ? 'discount: ' .esc_html((float)$cart_discount[$tag_index]). ',': ''; ?>
								index: <?php echo $tag_index; ?>,
							},
							<?php $tag_index++; } unset($tag_index); ?>
						]
					}
				});
			<?php } ?>

			<?php if ($meta_pixel) { ?>
				// meta_pixel AddPaymentInfo
				fbq('track', 'AddPaymentInfo', { 
					currency: "<?php echo esc_html($company->currency_base); ?>",
					value: parseFloat(<?php echo $cart_subtotal_analytics; ?>),
					<?php echo isset($_COOKIE['rezgo_promo']) ? 'coupon: ' .'"'.esc_html($_COOKIE['rezgo_promo'] ?? $site->cart_trigger_code).'"' . ',': ''; ?>
					payment_type: payment_method,
					contents: [
							<?php $tag_index = 1;
								foreach ($cart as $pixel_item){ 
								$new_pixel_price = $pixel_item->package ? $pixel_item->package_item_after_discount : $pixel_item->sub_total;
							?>
							{
								"id": "<?php echo esc_html($pixel_item->uid); ?>",
								"name": "<?php echo esc_html(htmlentities(trim($pixel_item->item))); ?>",
								"currency": "<?php echo esc_html($company->currency_base); ?>",
								<?php echo isset($_COOKIE['rezgo_promo']) ? '"coupon": ' .'"'.esc_html($_COOKIE['rezgo_promo'] ?? $site->cart_trigger_code).'"' . ',': ''; ?>
								"price": Number(parseFloat(<?php echo esc_html((float) ($new_pixel_price / $pixel_item->pax)); ?>).toFixed(2)),
								"quantity": <?php echo esc_html($pixel_item->pax); ?>,
							},
							<?php } ?>
						]
					}
				);
			<?php } ?>
			if (payment_method == 'Credit Cards' && overall_total > 0) {

				<?php if ($gateway_id == 'stripe_connect') { ?>

					paymentLockout();

				<?php } else if ($gateway_id == 'stripe_connect_old') { ?>
					let cardholder_name = jQuery('#stripe_cardholder_name').val();
					jQuery('#rezgo-book-message-body').html('Please wait one moment ...');
					jQuery('#rezgo-complete-payment').attr('disabled','disabled');
					jQuery('#rezgo-book-message').fadeIn

					payment_wait(true);
					
					if(stripe_error != 1) {
	
						card.update({
							value: { postalCode: jQuery('#tour_postal_code').val() }
						});
	
						jQuery('#rezgo-book-message-body').html('Please wait one moment ...');
		
						jQuery('#rezgo-book-terms').fadeOut().promise().done(function () {
							jQuery('#rezgo-book-message').fadeIn();
						});
		
						// clear the existing credit card token, just in case one has been set from a previous attempt
						jQuery('#tour_card_token').val('');
		
						stripe.createPaymentMethod({
							type: 'card',
							card: card,
							billing_details: {
								name: jQuery('#stripe_cardholder_name').val(),
							},
						}).then((result) => {
							
							if (result.error) {
								console.log(result);

								card.clear();
								reset_payment(result.error.message);

							} else {

								jQuery('#tour_card_token').val(result.paymentMethod.id);

								if (payment_page) {
									<?php if (REZGO_CAPTCHA_PUB_KEY) { ?>
										grecaptcha_submit();
									<?php } else { ?>
										regular_submit();
									<?php } ?>
								} else if (gc_page || pr_page) {
									check_card_token();
								}
							}

						}).catch((error) => {

							console.error(error);

							card.clear();
							reset_payment(error);

						});
						
					}
					
				<?php } elseif ($gateway_id == 'tmt') { ?>

					jQuery('#rezgo-complete-payment').removeAttr('disabled');

					<?php if (REZGO_LITE_CONTAINER) {
						$local_referrer = parse_url($_SERVER['HTTP_REFERER']);
						$local_referring_host = $local_referrer['host'];

						$path = "'" . (string) $local_referring_host . "," . (string) $site->referrer . "'";
					} ?>

					<?php
						$booked_for_date =  date("Y-m-d", max($booking_dates));

						$booking_items = implode(" | ", $booking_items);
						$booking_items = substr($booking_items, 0, 1020);
					?>
					
					function initTmt(overall_total, recaptcha=0, token='') {
						jQuery.ajax('<?php echo admin_url('admin-ajax.php'); ?>' + '?action=rezgo&method=gateways_tmt&amount='+ overall_total +'&recaptcha_response=' + token).done(function(result) {
							
							if(!result) {

								jQuery('#rezgo-book-message').show();
								response = '{"status":3, "message":"There was an error processing your payment"}';
								show_response();

							} else {

								let tmt_data = JSON.parse(result);
								let tmt_firstname, tmt_lastname, tmt_email;

								if (payment_page) {
									tmt_firstname = '<?php echo $lead_passenger['first_name'] ?: 'First'; ?>';
									tmt_surname = '<?php echo $lead_passenger['last_name'] ?: 'Last'; ?>';
									tmt_email = '<?php echo $lead_passenger['email'] ?: 'email@address.com'; ?>';
								} else if (pr_page) {
									tmt_firstname = $('#tour_first_name').val() ? $('#tour_first_name').val() : 'First';
									tmt_surname = $('#tour_last_name').val() ? $('#tour_last_name').val() : 'Last';
									tmt_email = $('#tour_email_address').val() ? $('#tour_email_address').val() : 'email@address.com';
								}

								const tmtPaymentModal = new parent.tmtPaymentModalSdk({
									path: tmt_data.path,
									<?php if (REZGO_LITE_CONTAINER) echo "origin: " . $path . ","; ?>
									environment: tmt_data.account_mode,
									transactionType: 'authorize',
									data: {
										// Booking Data
										booking_id: "0",
										channels: tmt_data.channel,
										date: "<?php echo esc_html($booked_for_date); ?>",
										currencies: decodeURIComponent('<?php echo rawurlencode((string) $company->currency_base); ?>'),
										total: (overall_total * 100),
										description: "Rezgo Order: <?php echo esc_html($booking_items); ?>",
										// Authentication
										booking_auth: tmt_data.auth_string,
										// Lead Traveller
										firstname: tmt_firstname,
										surname: tmt_surname,
										email: tmt_email,
										country: '<?php echo strtoupper($company->country); ?>',
										// Payment details
										payee_name: tmt_firstname + ' ' + tmt_surname,
										payee_email: tmt_email,
										payee_address: jQuery('#tour_address_1').val() || '<?php echo esc_js(($cart_payment_block->tour_address_1 ?? '') ?: 'Address'); ?>',
										payee_city: jQuery('#tour_city').val() || '<?php echo esc_js(($cart_payment_block->tour_city ?? '') ?: 'City'); ?>',
										payee_country: (jQuery('#tour_country').val() || '<?php echo esc_js($cart_payment_block->tour_country ?? ''); ?>' || '<?php echo esc_js($company->country ?? ''); ?>' || 'US').toUpperCase(),
										payee_postcode: jQuery('#tour_postal_code').val() || '<?php echo esc_js(($cart_payment_block->tour_postal_code ?? '') ?: '0000'); ?>'
									}
								});
						
								let lock = 0;
								
								// successful transaction
								tmtPaymentModal.on("transaction_logged", function(data) {
									if (lock == 1) return;
									lock = 1;
									
									jQuery('#rezgo-book-message-body').html('Please wait one moment ...');
									jQuery('#rezgo-complete-payment').attr('disabled', 'disabled');
									jQuery('#rezgo-book-message').fadeIn();

									payment_wait(true);

									tmtPaymentModal.closeModal();

									jQuery('#tour_card_token').val(data.id);
									jQuery('#payment_id').val(1); // tmt doesn't need this value, but it is needed to trigger the validate API
									
									<?php if (REZGO_CAPTCHA_PUB_KEY) { ?>
										grecaptcha_submit();
									<?php } else { ?>
										regular_submit();
									<?php } ?>
								});
				
								tmtPaymentModal.on("transaction_failed", function (data) {

									if(lock == 1) return;
									lock = 1;
									
									tmtPaymentModal.closeModal();

									jQuery('#rezgo-book-message').show();
									
									response = '{"status":3, "message":"Payment Declined"}';
									show_response();
								});
							}	
                       });
					}

					<?php if (REZGO_CAPTCHA_PUB_KEY) { ?>
						grecaptcha.execute('<?php echo REZGO_CAPTCHA_PUB_KEY; ?>', {action: 'submit'}).then(function(token) {
							initTmt(overall_total, 1, token);
                        });
					<?php } else { ?>
						initTmt(overall_total, 0);
					<?php } ?>

				<?php } else { ?>

					payment_wait(true);
	
					jQuery('#rezgo-book-message-body').html('Please wait one moment ...');
	
					jQuery('#rezgo-book-terms').fadeOut().promise().done(function () {
						jQuery('#rezgo-book-message').fadeIn();
					});
	
					// clear the existing credit card token, just in case one has been set from a previous attempt
					jQuery('#tour_card_token').val('');
	
					// submit the card token request and wait for a response
					jQuery('#tour_payment').contents().find('#payment').submit();
	
					// wait until the card token is set before continuing (with throttling)
					function check_card_token() {
						var card_token = jQuery('#tour_card_token').val();
	
						if (card_token == '') {
							// card token has not been set yet, wait and try again
							setTimeout(function () {
								check_card_token();
							}, 200);
						} else {

							// the field is present? submit normally
							if (payment_page) { 
								<?php if (REZGO_CAPTCHA_PUB_KEY) { ?>
									grecaptcha_submit();
								<?php } else { ?>
									regular_submit();
								<?php } ?>

							} else if (pr_page || gc_page) {

								jQuery('#rezgo-payment-form').ajaxSubmit({
									url: '<?php echo admin_url('admin-ajax.php'); ?>' + '?action=rezgo',
									data: {
										method: payment_url,
										rezgoAction: payment_action
									},
									success: delay_response,
									error: function() {
										var body = 'Sorry, the system has suffered an error that it can not recover from.<br />Please try again later.<br />';
										reset_payment(body);
									}
								});
							}
						}
					}
	
					check_card_token();
	
				<?php } ?>
			
			} else {

				payment_wait(true);

				jQuery('#rezgo-book-message').show();
				jQuery('#rezgo-book-message-body').html('Please wait one moment ...');

				// not a credit card payment (or $0) and everything checked out, submit normally
				if (payment_page) { 
					<?php if (REZGO_CAPTCHA_PUB_KEY) { ?>
						grecaptcha_submit();
					<?php } else { ?>
						regular_submit();
					<?php } ?>
				} else if (pr_page || gc_page) {

					jQuery('#rezgo-payment-form').ajaxSubmit({
						url: '<?php echo admin_url('admin-ajax.php'); ?>' + '?action=rezgo',
						data: {
							method: payment_url,
							rezgoAction: payment_action
						},
						success: delay_response,
						error: function() {
							var body = 'Sorry, the system has suffered an error that it can not recover from.<br />Please try again later.<br />';
							reset_payment(body);
						}
					});
				}
			}

			// return false to prevent normal browser submit and page navigation
			return false;
		}
    }

	function check_card_token() {
		let card_token = jQuery('#tour_card_token').val();
		let action, url;
		
		if(card_token == '') {
			// card token has not been set yet, wait and try again
			setTimeout(function () {
				check_card_token();
			}, 200);
		} else {
			// the field is present? submit normally
			// alert('3DS flow token : ' + jQuery('#tour_card_token').val() );

			jQuery('#rezgo-payment-form').ajaxSubmit({
				url: '<?php echo admin_url('admin-ajax.php'); ?>' + '?action=rezgo',
				data: {
					method: payment_url,
					rezgoAction: payment_action
				},
				success: delay_response,
				error: function() {
					var body = 'Sorry, the system has suffered an error that it can not recover from.<br />Please try again later.<br />';
					reset_payment(body);
				}
			});
		}
	}

	// this function delays the output so we see the loading graphic
	function delay_response(responseText) {
		response = responseText;
		if(response.debug) {
			//console.log(response);
		} else {
			setTimeout(function () {
				show_response();
			}, 800);
		}
	}

	// Validation Setup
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
		ignore: ":hidden:not(#card-element)",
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

	jQuery.validator.addMethod("validate_domain", function(value, element) {
		if (/^([a-zA-Z0-9_\.\-])+\@(([a-zA-Z0-9\-])+\.)+([a-zA-Z0-9]{2,4})+$/.test(value)) {
			return true;
		} else {
			return false;
		}
	}, "Enter a valid email address");


</script>