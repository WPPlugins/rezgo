            <div id="rezgo-fixed-cart" class="fixed-cart <?php if ( ($_REQUEST['mode'] == 'page_book') && ($_REQUEST['step'] == 2) ){ ?> 
				fixed-last-step	<?php } ?>">

				<?php $final_steps = $_REQUEST['mode'] == 'page_book' && $_REQUEST['step'] == 2 || $_REQUEST['mode'] == 'checkout_billing' || $_REQUEST['mode'] == 'checkout_waiver' ?? 0; ?>

				<?php foreach ($cart as $item){
					$currency_base = (string)$cart_item->currency_base;
					$rule_name = (string)$item->discount_rules->rule;
					$cart_total += (float)$cart_item->overall_total;
					$cart_subtotal_analytics += ($cart_item->package ? $cart_item->package_item_after_discount : $cart_item->sub_total);

					if ($site->exists($item->deposit) ) {
						$deposit = $item->deposit_full_enabled ? (float) $item->deposit_full : (float) $item->deposit_value;
						$step_one_total += $deposit; 
					} else {
						$step_one_total += (float) $item->overall_total;
					}

					if ($site->exists($item->package)) {
						$summary_cart_package_uids[] .= $item->cart_package_uid; 
					} else {
						$summary_non_package_items[] = $item; 
					}
				} unset($item); 
				
				$summary_unique_package_uids = is_array($summary_cart_package_uids) ? array_unique($summary_cart_package_uids) : '';
				$summary_cart_count = (int)count((is_countable($summary_unique_package_uids))?$summary_unique_package_uids:[]) + (int)count((is_countable($summary_non_package_items))?$summary_non_package_items:[]) ; ?>

					<div id ="rezgo-show-content-toggle" class="cart-summary-dropdown">
						<div>
							<h4 class="title text-nowrap"><i class="far fa-shopping-cart"></i>
							<span id="hide-show-text">Show </span> Order <span class="d-none d-sm-inline-block">Summary</span> <i class="far fa-angle-down"></i> </h4>
						</div>
						<div>

						<?php if ($final_steps) { ?>
							<span id="summary_total_value" rel="<?php echo esc_attr($complete_booking_total); ?>"><?php echo esc_html($site->formatCurrency($complete_booking_total)); ?></span>
						<?php } else { ?>
							<span id="summary_total_value" data-total="<?php echo esc_attr($step_one_total); ?>" rel="<?php echo esc_attr($step_one_total); ?>"><?php echo esc_html($site->formatCurrency($step_one_total)); ?></span>
						<?php } ?>

						</div>
					</div> <!-- rezgo-show-content-toggle -->

				<div class="cart-summary">
					<div class="toggle-content">
						<div class="line-items">

							<?php $summary_count = 1; ?>
							<?php $cart_count = 1; ?>
							<?php $total_savings; ?>

							<?php foreach ($cart as $item){ ?>
								
								<?php $line_items = $site->getTourLineItems($item); ?>

									<?php // bundle savings
									foreach($line_items as $line) {	
										if ($line->source == 'bundle') { 
											// echo $line->label . ' bundle : ';
											// echo $line->amount;
											// echo '<br>';
											$bundle_savings += $line->amount;
										}
									} ?>

									<?php foreach($site->getTourPrices($item) as $price) { ?>
										
										<?php if($item->{$price->name.'_num'}) {

											$count = (int) $price->count;
											$strike_price = (float) $price->strike * $count;
											$base_price = (float) $price->base * $count;
											$current_price = (float) $price->price * $count;
											
											if ( ($site->exists($price->strike)) && ($site->exists($price->base)) )  {

												$show_this = max($strike_price, $base_price);
												$discount_savings = $show_this - $current_price; 
												$total_discount += $discount_savings;

											} else if($site->exists($price->strike)) {

												// check if strike price higher than set price
												if ($strike_price > $current_price){
													$discount_savings = $strike_price - $current_price;
													$total_discount += $discount_savings;
												}

											} else if($site->exists($price->base)) { 

												$discount_savings = $base_price - $current_price;
												$total_discount += $discount_savings;
											
											} ?>

										<?php } ?>
									<?php } ?>

							<?php 
								if ($site->exists($item->package_item_total)){
								$first = (int)$item->package_item_index === 1 ? 1 : '';
								$last = (int)$item->package_item_index === (int)$item->package_item_total ? 1 : ''; 
								$cart_package_uid = (int)$item->cart_package_uid; ?>

								<?php 
									// add up item totals
									// $summary_package_sub_total[$cart_package_uid] += $item->sub_total; 
									// $summary_package_overall_total[$cart_package_uid] += $item->overall_total; 
									// $summary_package_deposit_value[$cart_package_uid] += $item->deposit_value;
								?>

								<?php if ($first){ ?>
									<div class="package-icon-wrapper">
										<span class="summary-count"> <?php echo esc_html($cart_count); ?> of <?php echo esc_html($summary_cart_count); ?></span>
										<div class="count-icon-container">
											<i class="fad fa-layer-group package-icon"></i>
											<span class="summary-package-item-count"><?php echo (int) esc_html($item->package_item_total); ?> items </span>
										</div>
									</div>
								<?php } ?> 

								<div class="item packaged-item">
									<h4 class="single-item">
										<span class="rezgo-summary-item-name"><?php echo esc_html($item->item); ?></span>
										<br> 
										<span class="rezgo-summary-option-name"><?php echo esc_html($item->option); ?></span>
									</h4>

									<?php if($site->exists($item->deposit)) { ?>

										<?php $deposit = $item->deposit_full_enabled ? ($total_value[$summary_count] ?? $item->deposit_full) : $item->deposit_value; ?>

										<script>
											// override with set deposit 
											setTimeout(function () {
												jQuery('#summary_price_<?php echo esc_html($summary_count); ?>').html('<?php echo esc_html($site->formatCurrency($deposit)); ?>');
											}, 1000);
										</script>
										
										<div class="price-container fixed-cart-deposit-<?php echo esc_attr($summary_count); ?>">
											<h4 class="price"> 
												<span class="summary_deposit_value">
													<span rel="<?php echo esc_attr($deposit); ?>" id="summary_price_<?php echo esc_attr($summary_count); ?>">
													</span>
												</span>
												<span class="deposit <?php echo $item->deposit_full_enabled ? 'd-none' : ''; ?>">(Deposit)</span>
											</h4>
										</div>
										
									<?php } else { ?>

										<div class="price-container">
											<h4 class="price">
												<span class="summary_total_value">
												<?php if (!$final_steps){ ?>
													<span rel="<?php echo esc_attr($item->overall_total); ?>" id="summary_price_<?php echo esc_attr($summary_count); ?>">
														<?php echo esc_html($site->formatCurrency($item->overall_total)); ?>
													</span>
												<?php } else { ?>
													<span rel="<?php echo esc_attr($total_value[$summary_count]); ?>" id="summary_price_<?php echo esc_attr($summary_count); ?>">
														<?php echo esc_html($site->formatCurrency($total_value[$summary_count])); ?>
													</span>
												</span>
												<?php } ?>
											</h4>
										</div>
									<?php } ?>

								</div>

								<?php 
									if ($last) {
										echo '<hr>'; 
										$cart_count++; 
									} $summary_count++;
								?>

							<?php } else { ?>

								<span class="summary-count"> <?php echo esc_html($cart_count); ?> of <?php echo esc_html($summary_cart_count); ?></span>
									<div class="item">
										<h4 class="single-item">
											<span class="rezgo-summary-item-name"><?php echo esc_html($item->item); ?></span>
											<br> 
											<span class="rezgo-summary-option-name"><?php echo esc_html($item->option); ?></span>
										</h4>

										<?php if($site->exists($item->deposit)) { ?>
											
											<?php $deposit = $item->deposit_full_enabled ? ($total_value[$summary_count] ?? $item->deposit_full) : $item->deposit_value; ?>
											<script>
												// override with set deposit 
												setTimeout(function () {
													jQuery('#summary_price_<?php echo esc_html($summary_count); ?>').html('<?php echo esc_html($site->formatCurrency($deposit)); ?>');
												}, 1000);
											</script>
											
											<div class="price-container fixed-cart-deposit-<?php echo esc_attr($summary_count); ?>">
												<h4 class="price"> 
													<span class="summary_deposit_value">
														<span rel="<?php echo esc_attr($deposit); ?>" id="summary_price_<?php echo esc_attr($summary_count); ?>">
														</span>
													</span>
													<span class="deposit <?php echo $item->deposit_full_enabled ? 'd-none' : ''; ?>">(Deposit)</span>
												</h4>
											</div>

										<?php } else { ?>

											<div class="price-container">
												<h4 class="price">
													<span class="summary_total_value">
													<?php if (!$final_steps){ ?>
														<span rel="<?php echo esc_attr($item->overall_total); ?>" id="summary_price_<?php echo esc_attr($summary_count); ?>">
															<?php echo esc_html($site->formatCurrency($item->overall_total)); ?>
														</span>
													<?php } else { ?>
														<span rel="<?php echo esc_attr($total_value[$summary_count]); ?>" id="summary_price_<?php echo esc_attr($summary_count); ?>">
															<?php echo esc_html($site->formatCurrency($total_value[$summary_count])); ?>
														</span>
													</span>
													<?php } ?>
												</h4>
											</div>
										<?php } ?>

									</div>
								<hr>

							<?php $summary_count++; $cart_count++; } // if ($site->exists($item->package_item_total))

							} // end foreach ($cart as $item)

							// make sure to return a positive value
							$bundle_savings = abs($bundle_savings);
							$total_discount = abs($total_discount);
							
							$total_savings += $bundle_savings; 
							$total_savings += $total_discount; 
							?>
						</div> <!-- // line-items -->

						<?php 
							$promo_url = $site->base.'/order/';
							$promo_concat = strpos($promo_url, '?') !== false ? '&promo=' : '?promo=';
							$hidden = '';
							$disabled = '';
							if ($_REQUEST['mode'] != 'page_order'){$hidden = 'd-none'; $disabled = 'disabled'; }
						?>

							<div id="rezgo-order-promo-code-wrp" class="row rezgo-form-group-short">

									<?php $trigger_code = $site->cart_trigger_code ?>
									<?php if ( (!$trigger_code) || ($trigger_code == '') ) { ?>

										<?php if ($_REQUEST['mode'] == 'page_order') { ?>

                                            <span id="rezgo-promo-form-memo fixed-cart"></span>

                                            <form class="form-inline rezgo-promo-form" id="rezgo-promo-form" role="form">
												<div class="rezgo-promo-input">
													<div class="input-group <?php echo $hidden; ?>">
														<input type="text" class="form-control" id="rezgo-promo-code" name="promo" aria-label="Enter Promo Code" placeholder="Enter Promo Code" value="<?php echo ($trigger_code ? $trigger_code : ''); ?>" required>

														<span id="promo-error-msg"></span>

														<div class="input-group-btn">
															<span class="btn-check"></span>
															<button class="btn rezgo-btn-default" target="_parent" type="submit">
																<span>Apply</span>
															</button>
														</div>
													</div>
												</div>
                                            </form>

										<?php } ?>
									
								<?php } else { ?>
							
									<span class="rezgo-booking-discount <?php echo esc_attr($disabled); ?> rezgo-promo-label">
										<span class="rezgo-discount-span">Promo applied:</span> 
											<span id="rezgo-promo-value">
												<?php echo esc_html($trigger_code); ?>
											</span>

											<?php if (REZGO_LITE_CONTAINER) { ?>
												<button id="rezgo-promo-clear" class="btn <?php echo $hidden; ?>"
												onclick="window.parent.location.replace('<?php echo $promo_url.$promo_concat; ?>');"><i class="fa fa-times"></i></button>
											<?php } else { ?>
												<button id="rezgo-promo-clear" class="btn <?php echo $hidden; ?>" onclick="<?php echo LOCATION_HREF; ?>='<?php echo esc_attr($site->base); ?>/checkout/order/?promo='" target="_parent"><i class="fa fa-times"></i></button>
											<?php } ?>  
										<hr>
									</span>
									
							<?php } ?>
							</div> <!-- // rezgo-order-promo-code-wrp -->

							<script>
								jQuery('#rezgo-promo-form').submit( function(e){
									e.preventDefault();

									<?php if (REZGO_LITE_CONTAINER) { ?>
										window.parent.location.replace('<?php echo $promo_url.$promo_concat; ?>' + jQuery('#rezgo-promo-code').val());
											<?php } else { ?>
										<?php echo LOCATION_HREF; ?>='<?php echo esc_attr($site->base); ?>/checkout/order?promo=' + jQuery('#rezgo-promo-code').val();
									<?php } ?>
								});
							</script>
		
						<div class="row">
							<?php if ($total_savings > 0) { ?>
								<div class="col-12 rezgo-savings">
									<span id="rezgo-savings-description">You saved</span> &nbsp; &nbsp;
									<span id="total_savings"><?php echo esc_html($site->formatCurrency($total_savings)); ?></span>
								</div>
							<?php } ?>

							<div class="col-12 rezgo-summary-order-total">

								<?php if ($final_steps) { ?>
									<div class="rezgo-summary-tips-container">
										<span id="rezgo_summary_tips"></span>
									</div>

									<div class="rezgo-total-container">
										<h5>Total Due</h5> &nbsp; &nbsp;
										<span id="total_value" rel="<?php echo esc_attr($complete_booking_total); ?>"><?php echo $site->formatCurrency($complete_booking_total); ?></span>
									</div>
								<?php } else { ?>
									<div class="rezgo-total-container">
										<h5>Subtotal</h5> &nbsp; &nbsp;
										<span id="total_value" data-total="<?php echo esc_attr($step_one_total); ?>" rel="<?php echo esc_attr($step_one_total); ?>"><?php echo esc_html($site->formatCurrency($step_one_total)); ?></span>
									</div>
								<?php } ?>

							</div>
						</div>
					</div><!-- // toggle-content -->
				</div> <!-- // cart summary -->
			 </div><!-- // fixed cart -->
			 
<script>

// fixed summary at the side 
function getScrollTop() {
    if (typeof window.parent.pageYOffset !== "undefined" ) {
        // Most browsers
        return window.parent.pageYOffset;
    }
    var d = document.documentElement;
    if (typeof d.clientHeight !== "undefined") {
        // IE in standards mode
        return d.scrollTop;
    }
    // IE in quirks mode
    return document.body.scrollTop;
}

var cart = document.getElementById("rezgo-fixed-cart");
var container = parent.document.getElementById('rezgo_content_container');
// account for whitelabel header
var header = parent.document.getElementById('rezgo-default-header');

function toggleScroll(){
	window.parent.addEventListener('scroll', function() {
		var scroll = getScrollTop();
		var offset = container.offsetTop - 10;

		if (header){
			headerHeight = 80;
		} else {
			headerHeight = 0;
		}

		cart.style.top = (scroll - offset + headerHeight) + "px";
	});
}

// toggle order summary on mobile
var toggle_div = jQuery('#rezgo-show-content-toggle');
var toggle_content = jQuery('.toggle-content');

jQuery(window).resize(function() {
	let width = this.innerWidth;
	if (width > 992){
		toggle_content.show();
		toggle_div.find('i.fa-angle-down').addClass('active');
		toggle_div.find('span#hide-show-text').text('Hide ');

		toggleScroll();
	}
});

toggle_div.click(function(){
	toggle_content.slideToggle(250);
	jQuery(this).find('span#hide-show-text').text(function(i, text){
        return text === "Show " ? "Hide " : "Show ";
    });
	jQuery(this).find('i.fa-angle-down').toggleClass('active');
});

</script>