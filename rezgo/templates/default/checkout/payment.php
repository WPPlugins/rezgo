<?php
	$company = $site->getCompanyDetails();
	$companyCountry = $company->country;
	$analytics_ga4 = $site->exists($site->getAnalyticsGa4());
	$analytics_gtm = $site->exists($site->getAnalyticsGtm());
	$meta_pixel = $site->exists($site->getMetaPixel());
	$cart_total = (float)$site->cart_total;
	$tips_enabled = in_array('fe', (array)$company->tips->present->value) ? 1 : 0;
	$gateway_id = (string)$company->gateway_id;
	$using_paypal_checkout = $site->usingPaypalCheckout();
	$cart_payment_block = $site->getPaymentBlock();
    $gateway_flags = $company->gateway_flags;

    if(!empty($gateway_flags->square) && $gateway_flags->square->dev == 1){
        define('DEBUG_STATE_SQUARE', 1);
    } else{
        define('DEBUG_STATE_SQUARE', 0);
    }

    if (REZGO_WORDPRESS) $site->setTimeZone();

	$stripe_return_url = $_REQUEST['redirect_status'] == 'succeeded' ?? 0;
?>

<?php if (REZGO_WORDPRESS){ ?>
<script type="text/javascript" src="<?php echo $site->path; ?>/js/jquery.form.js"></script>
<script type="text/javascript" src="<?php echo $site->path; ?>/js/jquery.validate.min.js"></script>
<script type="text/javascript" src="<?php echo $site->path; ?>/js/jquery.selectboxes.js"></script>
<script type="text/javascript" src="/js/ie8.polyfils.min.js"></script>
<?php } ?>

<script>
    var overall_total = '0';
</script>

<div id="rezgo-order-wrp" class="container-fluid rezgo-container" role="main">
	<h1 class="visually-hidden">Confirm Page</h1>

    <div class="jumbotron rezgo-booking">

        <form id="rezgo-payment-form" role="form" method="post" target="rezgo_content_frame">
            <div id="rezgo-book-step-two">
                <div id="rezgo-book-step-two-anchor"></div>

				<?php include ('breadcrumb.php'); ?>

                <?php if ($cart) { ?>
                    <div class="flex-container confirm-page-container">

                		<input type="hidden" name="cart_token" value="<?php echo esc_attr($cart_token); ?>">
                        <div class="checkout-container">
                        <?php
							$complete_booking_total = 0;
                            $lead_passenger = $site->getLeadPassenger(); // get lead passenger details
							$billing_address = (int)$company->billing_address;
							$billing_country_required = in_array($gateway_id, ['tmt','square']);
                            $form_display = $site->getFormDisplay(); // get primary form addons
                            $gf_form_display = $site->getGroupFormDisplay(); // get group form addons
                            $booking_dates = array();
                            $booking_items = array();

							$item_total = array();
							$item_booking_total = array();
							$non_package_items = array();
							$cart_package_uids = array();
							$package_sub_total = array();
							$total_deposit_set = array();
							$package_overall_total = array();
							$package_deposit_value = array();
							$package_form_display = array();
							$package_gf_form_display = array();
							$pf_form_total = array();
							$gf_form_total = array(); 

                            foreach ($cart as $item) {
                                if ($site->exists($item->package)) {
                                    $cart_package_uids[] .= $item->cart_package_uid;
                                } else {
                                    $non_package_items[] = $item;
                                }
                            }
                            unset($item);

                            $unique_package_uids = array_unique($cart_package_uids);
                            $cart_count = (int)count($unique_package_uids) + (int)count($non_package_items);
							$cart_subtotal_analytics = 0;
							$cart_discount = array();
                            ?>

                            <?php
                            $c = 0; // start cart loop for each booking in the order
                            $index = 0;
                            $item_count = 1;
							$overall_taxes = 0;
                            $total_value;
                            $deposit_full_total_value;
                            $mixed_deposit_total;

                            foreach ($cart as $item) {
                                $currency_base = $item->currency_base;
                                $overall_taxes += (float)$item->tax_calc;
                                $site->readItem($item); 
								$cart_subtotal_analytics += ($item->package ? $item->package_item_after_discount : $item->sub_total);
								?>

                                <?php if (DEBUG) { ?>
                                    <div class="row">
                                        <pre style="max-height:100px; overflow-y:auto; margin:15px 0"><?php var_dump($item); ?></pre>
                                    </div>
                                <?php } ?>

								<?php if ((int) $item->availability >= (int) $item->pax_count) { ?>
                                    <?php $c++; // only increment if it's still available 
                                    ?>

                                    <?php
                                    if (in_array((string) $item->date_selection, DATE_TYPES)) {
                                        $booking_date = date("Y-m-d", (int)$item->booking_date);
                                    } else {
                                        $booking_date = 'open'; // for open availability
                                    }

									if ($gateway_id == 'tmt') {
                                        if (!in_array((string) $item->date_selection, DATE_TYPES)) {
                                            $tmt_date = ($item->expiry && ($item->expiry < strtotime('+30 days'))) ? $item->expiry : strtotime('+30 days', time());
                                        } else {
                                            $tmt_date = $item->booking_date;
                                        }
                                        array_push($booking_dates, (string)$tmt_date);
                                        array_push($booking_items, (string)$item->item . ' - ' . $item->option);
                                    }
                                    ?>

                                    <?php if ($c == 1) { ?> <h3 class="checkout-page-title">Order Summary</h3> <?php } ?>

                                    <?php
                                    if ($site->exists($item->package_item_total)) {
                                        $first = (int)$item->package_item_index === 1 ? 1 : '';
                                        $last = (int)$item->package_item_index === (int)$item->package_item_total ? 1 : '';
                                        $package_id = (int)$item->package;
                                        $cart_package_uid = (int)$item->cart_package_uid;
										$package = $site->getTours('t=com&q='.$item->package);
										$package_sub_total[$cart_package_uid] = 0;
										$package_overall_total[$cart_package_uid] = 0;
										$package_deposit_value[$cart_package_uid] = 0;
										$item_total[$cart_package_uid][$index] = 0;
										
                                        if(!isset($mixed_deposit_total[$cart_package_uid])){
                                            $mixed_deposit_total[$cart_package_uid] = 0;
                                        }

                                        if(!isset($item_deposit_total[$cart_package_uid])){
                                            $item_deposit_total[$cart_package_uid] = 0;
                                        }
									?>

                                        <?php if ($first) { ?>
											<div class="">
												<h3 class="rezgo-booking-of rezgo-booking-title">
													<div class="rezgo-sub-title">
														<span>Booking <?php echo esc_html($item_count); ?> of <?php echo esc_html($cart_count); ?></span>
													</div>
												</h3>
												<h3 class="rezgo-package-title">
													<?php $package_url = $site->base . '/details/' . $item->package . '/' . $site->seoEncode($item->package_name); ?>
													<a class="no-click" href="<?php echo esc_url($package_url); ?>">
														<i class="fad fa-layer-group fa-lg"></i>
														<span><?php echo esc_html($item->package_name); ?></span>
													</a>
												</h3>
											</div>
                                        <?php } // if ($first) 
                                        ?>

                                        <div class="package-icon-container">
                                            <i class="fad fa-circle"></i>
                                        </div>

                                         <div id="rezgo-book-step-two-item-<?php echo esc_attr($item->uid); ?>" class="rezgo-form-group single-package-order-item">

												<h3 class="rezgo-item-title"><?php echo esc_html($item->item); ?> &mdash; <?php echo esc_html($item->option); ?></h3>
												<div class="">
													<table class="rezgo-table-list" border="0" cellspacing="0" cellpadding="2">
														<?php if(in_array((string) $item->date_selection, DATE_TYPES)) { ?>
															<label>
																<span>Date: </span>
																<span class="lead"><?php echo esc_html(date((string) $company->date_format, (int) $item->booking_date)); ?></span>
															</label>
															<?php if ($site->exists($item->time)){ ?>
																<label>&nbsp; at <?php echo (string) esc_html($item->time); ?></label>
															<?php } ?> 
														<?php } else { ?>
															<label><span class="lead"> Open Availability </span></label>
														<?php } ?>

														<?php if($item->duration != '') { ?>
															&nbsp;- <label class="rezgo-duration"><span class="lead">(Duration: <?php echo esc_html($item->duration); ?>)</span></label> 
														<?php } ?>


                                                        <?php if ($item->discount_rules->rule) {
                                                            echo '<br><label class="rezgo-booking-discount">
															<span class="rezgo-discount-span">Discount:</span> ';
                                                            unset($discount_string);
                                                            foreach ($item->discount_rules->rule as $discount) {
                                                                $discount_string .= ($discount_string) ? ', ' . $discount : $discount;
                                                            }
                                                            echo '<span class="rezgo-promo-code-desc">' . esc_html($discount_string) . '</span>
															</label>';
                                                        } ?>
                                                </table>
                                            </div>

                                            <?php
                                            // collect all form displays to display on the last table
											if (isset($form_display[$c-1])) $package_form_display[$cart_package_uid][] = $form_display[$c-1]; 
											if (isset($gf_form_display[$c-1])) $package_gf_form_display[$cart_package_uid][] = $gf_form_display[$c-1]; 

                                            // add up item totals
                                            $package_sub_total[$cart_package_uid] += $item->sub_total;
                                            $package_overall_total[$cart_package_uid] += $item->overall_total;
                                            $package_deposit_value[$cart_package_uid] += $item->deposit_value;

                                            //add up line items
                                            $package_line_items[$cart_package_uid . $item->uid . $index][] = $site->getTourLineItems();
                                            ?>

                                            <div class="rezgo-form-group rezgo-cart-table-wrp rezgo-table-container">
                                                <div class="col-12 col-wrapper">
                                                    <table class="table table-responsive rezgo-billing-cart" id="<?php echo esc_attr($item->uid); ?>" data-book-id="<?php echo esc_attr($c); ?>" data-cart-package-uid="<?php echo esc_attr($item->cart_package_uid); ?>">
                                                        <tr class="rezgo-tr-head">
                                                            <th scope="col" class="text-start rezgo-billing-type"><label>Type</label></th>
                                                            <th scope="col" class="text-start rezgo-billing-qty"><label class="d-none d-sm-inline-block">Qty.</label></th>
                                                            <th scope="col" class="text-start rezgo-billing-cost"><label>Cost</label></th>
                                                            <th scope="col" class="text-end rezgo-billing-total"><label>Total</label></th>
                                                        </tr>

                                                        <?php
                                                        // gather package price points
                                                        foreach ($package[0]->prices->price as $package_price_point) {
                                                            $package_price_id = (int) $package_price_point->id; ?>

                                                            <span id="package-label-<?php echo esc_attr($package_id . '-' . $cart_package_uid . '-main-' . $package_price_id); ?>" class="d-none"><?php echo (string)$package_price_point->label; ?></span>

                                                            <script>
                                                                // replace subsequent labels in package items with package price labels
                                                                setTimeout(() => {
                                                                    jQuery('.package-label-<?php echo esc_html($package_id . '-' . $cart_package_uid . '-sub-' . $package_price_id); ?>').text(jQuery('#package-label-<?php echo esc_html($package_id . '-' . $cart_package_uid . '-main-' . $package_price_id); ?>').text());
                                                                }, 150);
                                                            </script>

                                                        <?php }

                                                        foreach ($site->getTourPrices($item) as $price) { ?>

                                                            <?php if ($item->{$price->name . '_num'}) { ?>

                                                                <?php $price_name = $cart_package_uid . '_' . $price->name; ?>

                                                                <tr class="rezgo-tr-pax">
                                                                    <td class="text-start package-label-<?php echo esc_attr($package_id . '-' . $cart_package_uid . '-sub-' . $price->id); ?>"><?php echo esc_html($price->label); ?></td>
                                                                    <td class="text-start"><?php echo esc_html($item->{$price->name . '_num'}); ?></td>
                                                                    <td class="text-start package-pax-price">
                                                                        <?php
																			$initial_price = isset($price->price) ? (float) $price->price : 0;
																			$strike_price = isset($price->strike) ? (float) $price->strike : 0;
																			$discount_price = isset($price->base) ? (float) $price->base : 0;
																			if ($price->discount) $cart_discount[$item_count] += (float) ($price->discount * $price->count);
                                                                        ?>
                                                                        <?php if (($site->exists($price->strike)) && ($site->exists($price->base))) { ?>
                                                                            <?php $show_this = max($strike_price, $discount_price); ?>

                                                                            <span class="discount">
                                                                                <?php echo esc_html($site->formatCurrency($show_this)); ?>
                                                                            </span>

                                                                        <?php } else if ($site->exists($price->strike)) { ?>

                                                                            <!-- show only if strike price is higher -->
                                                                            <?php if ($strike_price >= $initial_price) { ?>
                                                                                <span class="discount">
                                                                                    <span class="rezgo-strike-price">
                                                                                        <?php echo esc_html($site->formatCurrency($strike_price)); ?>
                                                                                    </span>
                                                                                </span>
                                                                            <?php } ?>

                                                                        <?php } else if ($site->exists($price->base)) { ?>

                                                                            <span class="discount">
                                                                                <?php echo esc_html($site->formatCurrency($price->base)); ?>
                                                                            </span>

                                                                        <?php } ?>
                                                                        <?php echo esc_html($site->formatCurrency($price->price)); ?>
                                                                    </td>
                                                                    <td class="text-end package-pax-total">
                                                                        <span>
                                                                            <?php echo esc_html($site->formatCurrency($price->total)); ?>
                                                                        </span>
                                                                    </td>
                                                                </tr>
																<?php if($price->vat) { ?>
																	<tr class="rezgo-tr-vat">
																		<td colspan="4" class="text-start">
																			&nbsp;&nbsp;&nbsp;&nbsp;Includes <?php echo esc_html($price->vat_label . ' (' . $price->vat . '%)'); ?>
																		</td>
																	</tr>
																<?php } ?>
                                                                <?php if (!$site->exists($item->deposit)) {
                                                                    $item_total[$cart_package_uid][$index] += $price->total;
                                                                } else {
																	if ($item->deposit_full_enabled) {
                                                                        $item_total[$cart_package_uid][$index] = (float)$item->deposit_full;
																	} else {
                                                                        $item_total[$cart_package_uid][$index] = (float)$item->deposit_value;
																	}
                                                                } ?>

                                                            <?php $price_label_count++;
                                                            } ?>
                                                        <?php } // end foreach($site->getTourPrices($item) as $price) 
                                                        ?>


                                                        <?php //$line_items = $site->getTourLineItems(); 
                                                        ?>

                                                        <?php

                                                        foreach ($package_line_items[$cart_package_uid . $item->uid . $index] as $k => $v) {

                                                            // remove booking fee and package discount
                                                            foreach ($v as $line_item) {
                                                                $omit = array('');
                                                                if (!in_array((string)$line_item->label, $omit)) {
                                                                    $line_items[$cart_package_uid]['item_' . $index][] = $line_item;
                                                                } else {
                                                                    $consolidated_line_items[$cart_package_uid][] = $line_item;
                                                                }
                                                            }
                                                        }

                                                        ?>

                                                        <?php
                                                        $pax_totals = array(
                                                            'adult_num' => 'price_adult',
                                                            'child_num' => 'price_child',
                                                            'senior_num' => 'price_senior',
                                                            'price4_num' => 'price4',
                                                            'price5_num' => 'price5',
                                                            'price6_num' => 'price6',
                                                            'price7_num' => 'price7',
                                                            'price8_num' => 'price8',
                                                            'price9_num' => 'price9'
                                                        );
                                                        ?>
														<?php if (isset($line_items[$cart_package_uid]['item_' . $index])) { ?>
															<?php foreach($line_items[$cart_package_uid]['item_' . $index] as $line) { ?>
                                                           	<?php unset($label_add); ?>

                                                            <?php

                                                            if ($site->exists($line->percent) || $site->exists($line->multi)) {
                                                                $label_add = ' (';

                                                                if ($site->exists($line->percent)) {
                                                                    $label_add .= $line->percent . '%';
                                                                }

                                                                if ($site->exists($line->multi)) {

                                                                    if (!$site->exists($line->percent)) {
                                                                        $label_add .= $site->formatCurrency($line->multi);
                                                                    }

                                                                    if ($site->exists($line->meta)) {

                                                                        $line_pax = 0;
                                                                        foreach ($pax_totals as $p_num => $p_rate) {

                                                                            if ((int) $item->{$p_num} > 0 && ((float) $item->date->{$p_rate} > (float) $line->meta)) {
                                                                                $line_pax += (int) $item->{$p_num};
                                                                            }
                                                                        }
                                                                        $label_add .= ' x ' . $line_pax;
                                                                    } else {
                                                                        $label_add .= ' x ' . $item->pax;
                                                                    }
                                                                }

                                                                $label_add .= ')';
                                                            }

                                                            ?>

                                                            <tr class="rezgo-tr-subtotal">
                                                                <td colspan="3" class="text-end">
                                                                    <?php if ($line->source == 'bundle') { ?>
                                                                        <strong class="rezgo-line-bundle push-right"></i>&nbsp;<?php echo esc_html($line->label); ?><?php echo esc_html($label_add); ?> (Bundle)</strong></span>
                                                                    <?php } else { ?>
                                                                        <span class="push-right"><strong><?php echo esc_html($line->label); ?><?php echo esc_html($label_add); ?></strong>
																			<?php if($line->vat) { ?>
																				<br>
																				<span class="rezgo-line-vat">
																					Includes <?php echo esc_html((string)$line->vat->label . ' (' . (float)$line->vat->amount . '%)'); ?>
																				</span>
																			<?php } ?>
																		</span>
                                                                    <?php } ?>
                                                                </td>
                                                                <td class="text-end"><?php echo esc_html($site->formatCurrency($line->amount)); ?></td>
                                                            </tr>

                                                            <?php if (!$site->exists($item->deposit)) {
                                                                $item_total[$cart_package_uid][$index] += $line->amount;
                                                            } else {
																if ($item->deposit_full_enabled) {
                                                                	$item_total[$cart_package_uid][$index] = (float)$item->deposit_full;
																} else {
                                                                	$item_total[$cart_package_uid][$index] = (float)$item->deposit_value;
																}
                                                            } ?>

															<?php } unset($line); //foreach($line_items as $line) ?>	
														<?php } ?>

                                                        <tbody id="line_item_box_<?php echo esc_attr($c); ?>" class="rezgo-line-item-box" data-line-uid="<?php echo esc_attr($item->uid); ?>" data-book-id="<?php echo esc_attr($c); ?>">
                                                        </tbody><!-- line items -->
                                                        <input type="hidden" id="rezgo-pickup-line-<?php echo esc_attr($c); ?>" value="" />

                                                        <tbody id="fee_box_<?php echo esc_attr($c); ?>" class="rezgo-fee-box">
                                                        </tbody><!-- extra fees -->

                                                        <tbody id="line_item_box_<?php echo esc_attr($c); ?>" class="rezgo-form-display-box" data-line-uid="<?php echo esc_attr($item->uid); ?>" data-book-id="<?php echo esc_attr($c); ?>">

														<?php 
															$pf_form_total[$c] = 0;
															
															if ($package_form_display[$cart_package_uid]) {

															$package_form_display = $package_form_display[$cart_package_uid];

															foreach ($package_form_display as $package_primary_forms){
																if ($package_primary_forms->primary_forms->form ) {
																	foreach ($package_primary_forms->primary_forms->form as $form){
																		
																		if (((float)$form->price != 0 && $form->value == 'on') || ($form->status == 'on')) { ?>
                                                                            <tr class="rezgo-tr-form-display">
                                                                                <td colspan="3" class="text-end rezgo-line-item">
                                                                                    <strong class="push-right">
                                                                                        <?php echo '1 <i class="far fa-times" style="position:relative; top:1px;"></i>'; ?>
                                                                                        <?php echo esc_html($form->title); ?>
                                                                                        <?php echo $form->select_price_option ? esc_html('(' . $form->select_price_option . ')') : ''; ?>
                                                                                    </strong>
																					<?php if ($form->vat) { ?> 
																						<br>
																						<span class="rezgo-line-vat">
																							Includes <?php echo esc_html((string)$form->vat->label . ' (' . (float)$form->vat->amount . '%)'); ?>
																						</span>
																					<?php } ?>
                                                                                </td>

                                                                                <td class="text-end">
                                                                                    <span class="rezgo-form-display-total_<?php echo esc_attr($c); ?>" rel="<?php echo esc_attr($form->price); ?>"><?php echo esc_html($site->formatCurrency($form->price)); ?></span>
                                                                                </td>
                                                                            </tr>
                                                                            <?php $pf_form_total[$c] += $form->price; ?>

                                                                            <?php if (!$site->exists($item->deposit)) {
                                                                                $item_total[$cart_package_uid][$index] += $form->price;
                                                                            } ?>
																			<?php $cart_subtotal_analytics += $form->price; ?>

															<?php 			}
																		}
																	}
																}
															} ?>

															<?php 
																$gf_form_total[$c] = 0;
																if (isset($package_gf_form_display[$cart_package_uid])) {

                                                                $gf_array = $gf_vat = array();
                                                                $package_gf_form_display = $package_gf_form_display[$cart_package_uid];

                                                                foreach ($package_gf_form_display as $package_gf_forms) {
                                                                    foreach ($package_gf_forms as $form) {
																		if (((float)$form->price != 0 && $form->value == 'on') || ($form->status == 'on')) {
																			$gf_array[] = (string) $form->title . '|||' . (string) $form->price. '|||' . (string) $form->select_price_option;
																			if ($form->vat) {
																				$gf_vat[(string) $form->title] = (string)$form->vat->label . '|||' . (float)$form->vat->amount;
																			}
                                                                        }
                                                                    }
                                                                }

                                                                $gf_line = array_count_values($gf_array);
                                                                foreach ($gf_line as $k => $count) {
                                                                    $result = explode('|||', $k);
                                                                    $title = $result[0];
                                                                    $price = $result[1];
                                                                    $select_price_option = $result[2]; ?>

                                                                    <tr class="rezgo-tr-form-display">
                                                                        <td colspan="3" class="text-end rezgo-line-item">
                                                                            <strong class="push-right">
                                                                                <?php echo esc_html($count) . ' <i class="far fa-times" style="position:relative; top:1px;"></i>'; ?>
                                                                                <?php echo esc_html($title); ?>
                                                                                <?php echo $select_price_option ? esc_html('(' . $select_price_option . ')') : ''; ?>
                                                                                <?php $price = $price * $count; ?>
                                                                            </strong>
																			<?php if (isset($gf_vat[$title])) { 
																				$gf_vat_values = explode('|||', $gf_vat[$title]);
																				$vat_label = $gf_vat_values[0];
																				$vat_amount = $gf_vat_values[1]; ?> 
																				<br>
																				<span class="rezgo-line-vat">
																					Includes <?php echo esc_html($vat_label . ' (' . $vat_amount . '%)'); ?>
																				</span>
																			<?php } ?>
                                                                        </td>
                                                                        <td class="text-end">
                                                                            <span class="rezgo-form-display-total_<?php echo esc_attr($c); ?>" rel="<?php echo esc_attr($price); ?>"><?php echo esc_html($site->formatCurrency($price)); ?></span>
                                                                        </td>
                                                                    </tr>
                                                                    <?php $gf_form_total[$c] += $price; ?>

                                                                    <?php if (!$site->exists($item->deposit)) {
                                                                        $item_total[$cart_package_uid][$index] += $price;
                                                                    } ?>

																	<?php $cart_subtotal_analytics += $price; ?>
                                                                <?php } ?>
                                                            <?php } ?>

                                                        </tbody><!-- form_display items -->

                                                        <tbody class="rezgo-form-summary-box" data-line-uid="<?php echo esc_attr($item->uid); ?>" data-book-id="<?php echo esc_attr($c); ?>">

                                                            <tr class="rezgo-tr-subtotal package-item-total">
                                                                <td colspan="3" class="text-end">
                                                                    <span class="push-right"><strong>Item Total</strong></span>
                                                                </td>
                                                                <td class="text-end">

                                                                 <?php
																	if (!isset($item_booking_total[$cart_package_uid])) {
																		$item_booking_total = [$cart_package_uid => ($item->overall_total + $pf_form_total[$c] + $gf_form_total[$c])]; 
																	} else {
																		$item_booking_total[$cart_package_uid] += ($item->overall_total + $pf_form_total[$c] + $gf_form_total[$c]);
																	}
																	$total_value[$c] = $item->overall_total + $pf_form_total[$c] + $gf_form_total[$c]; 
																	$cart_subtotal_analytics += ($pf_form_total[$c] + $gf_form_total[$c]);
																	$total_value[$c] = ($total_value[$c] < 0 ) ? 0 : $total_value[$c]; 	
                                                                    ?>

                                                                    <span class="rezgo-item-total" id="total_value_<?php echo esc_attr($c); ?>" rel="<?php echo esc_attr($total_value[$c]); ?>">
                                                                        <?php echo esc_html($site->formatCurrency($total_value[$c])); ?>
                                                                    </span>
                                                                    <input type="hidden" id="total_extras_<?php echo esc_attr($c); ?>" value="" />
                                                                </td>
                                                            </tr>

                                                            <?php if ($site->exists($item->deposit)) { ?>

																<?php if ($item->deposit_full_enabled) { 
																		$deposit_full_total_value[$c] = $item->deposit_full + $pf_form_total[$c] + $gf_form_total[$c]; 
																		$item_deposit_total[$cart_package_uid] += $deposit_full_total_value[$c];
																		$mixed_deposit_total[$cart_package_uid] += $deposit_full_total_value[$c];
																		$complete_booking_total += $deposit_full_total_value[$c];
																	} else { 
																		$complete_booking_total += $item->deposit_value;
																		$mixed_deposit_total[$cart_package_uid] += $item->deposit_value;
																		$item_deposit_total[$cart_package_uid] += $item->deposit_value;
																		$total_deposit_set = array($cart_package_uid => 1); ?>

																		<tr class="rezgo-tr-subtotal package-item-total">
																			<td colspan="3" class="text-end">
																				<span class="push-right"><strong>Item Deposit Total</strong></span>
																			</td>
																			<td class="text-end">
																				<span class="rezgo-item-deposit" id="deposit_value_<?php echo esc_attr($c); ?>" rel="<?php echo esc_attr($item->deposit_value); ?>">
																					<?php echo esc_html($site->formatCurrency($item->deposit_value)); ?>
																				</span>
																			</td>
																		</tr>

                                                            	<?php } // if ($item->deposit_full_enabled) ?>

                                                            <?php } else { ?>

                                                                <?php 
																	$complete_booking_total += (float) $total_value[$c]; 
																	$mixed_deposit_total[$cart_package_uid] += (float) $total_value[$c]; 
																?>

                                                            <?php } ?>

                                                        </tbody><!-- summary total items -->

                                                        <tbody class="rezgo-gc-box" style="display:none">
                                                            <tr class="rezgo-tr-gift-card">
                                                                <td colspan="3" class="text-end">
                                                                    <span class="push-right"><strong>Gift Card</strong></span>
                                                                </td>
                                                                <td class="text-end">
                                                                    <strong><span>-</span> <span class="cur"></span><span class="rezgo-gc-min"></strong></span>
                                                                </td>
                                                            </tr>
                                                        </tbody>

                                                        <?php if ($last) { ?>

                                                            <td colspan="3" class="rezgo-td-grouped-line-item text-end"></td>
                                                            <td class="rezgo-td-grouped-line text-end"><i class="fad fa-horizontal-rule"></i></td>

                                                            <tr class="rezgo-tr-package-subtotal tr-package-total" data-package-id="<?php echo esc_attr($c); ?>">
                                                                <td colspan="3" class="text-end"><span class="push-right"><strong>Package Total</strong></span></td>
                                                                <td class="text-end"><span class="rezgo-package-total" id="rezgo_package_total_<?php echo esc_attr($cart_package_uid); ?>" rel="<?php echo esc_attr($item_booking_total[$cart_package_uid]); ?>"></span><strong><?php echo esc_html($site->formatCurrency($item_booking_total[$cart_package_uid])); ?></strong></td>

																	</tr>

															<?php //if((int)$total_deposit_set[$cart_package_uid] === (int)$item->package_item_total) { ?>

															<?php if (isset($total_deposit_set[$cart_package_uid])) { ?>
																<?php if ( ((int)$total_deposit_set[$cart_package_uid] === (int)$item->package_item_total) || 
																		((int)$total_deposit_set[$cart_package_uid] > 0 && ((int)$total_deposit_set[$cart_package_uid] < (int)$item->package_item_total))   
                                                                ) {
                                                                    $mixed_deposit = ((int)$total_deposit_set[$cart_package_uid] > 0 && ((int)$total_deposit_set[$cart_package_uid] < (int)$item->package_item_total)) ? 1 : 0;
                                                                    $deposit_wording = $mixed_deposit ? 'Required to Pay Now' : 'Amount to Pay Now';
                                                                    $deposit_package_total = $mixed_deposit ? $mixed_deposit_total[$cart_package_uid] : $item_deposit_total[$cart_package_uid];
                                                                ?>

                                                            <tr class="rezgo-tr-deposit rezgo-tr-package-deposit_<?php echo esc_attr($cart_package_uid); ?>">
                                                                <td colspan="3" class="text-end">
                                                                    <span class="push-right"><strong><?php echo esc_html($deposit_wording); ?></strong></span>
                                                                </td>
                                                                <td class="text-end">
                                                                    <span id="rezgo_package_deposit_<?php echo esc_attr($cart_package_uid); ?>" rel="<?php echo esc_attr($deposit_package_total); ?>">
                                                                        <strong><?php echo esc_html($site->formatCurrency($deposit_package_total)); ?></strong>
                                                                    </span>
                                                                </td>
                                                            </tr>

															<?php } ?>	
														<?php } ?>	
														
														<tbody class="append-package-gc append-package-gc-<?php echo esc_attr($item->cart_package_uid); ?>" style="display:none;"></tbody>

													<?php } // if ($last) ?>

												</table>
                                                </div>
                                            </div>
                                        </div>

                                        <?php if ($last) {
                                            $item_count++;
                                            echo '<hr class="confirm-billing-item-line">';
                                        } ?>

                                    <?php } else { ?>

                                        <div id="rezgo-book-step-two-item-<?php echo esc_attr($item->uid); ?>" class="rezgo-form-group">
                                            <h3 class="rezgo-booking-of rezgo-booking-title">
                                                <div class="rezgo-sub-title">
                                                    <span>Booking <?php echo esc_html($item_count); ?> of <?php echo esc_html($cart_count); ?></span>
                                                </div>
                                            </h3>

                                            <h3 class="rezgo-item-title"><?php echo esc_html($item->item); ?> &mdash; <?php echo esc_html($item->option); ?></h3>

                                            <div class="">
                                                <table class="rezgo-table-list" border="0" cellspacing="0" cellpadding="2">

                                                    <?php if (in_array((string) $item->date_selection, DATE_TYPES)) { ?>
                                                        <label>
                                                            <span>Date: </span>
                                                            <span class="lead"><?php echo esc_html(date((string) $company->date_format, (int) $item->booking_date)); ?></span>
                                                        </label>
                                                        <?php if ($site->exists($item->time)) { ?>
                                                            <label>&nbsp; at <?php echo (string) esc_html($item->time); ?></label>
                                                        <?php } ?>
                                                    <?php } else { ?>
                                                        <label><span class="lead"> Open Availability </span></label>
                                                    <?php } ?>

													<?php if($item->duration != '') { ?>
														&nbsp;- <label class="rezgo-duration"><span class="lead">(Duration: <?php echo esc_html($item->duration); ?>)</span></label> 
													<?php } ?>

													<?php if($item->discount_rules->rule) {
														echo '<br><label class="rezgo-booking-discount">
														<span class="rezgo-discount-span">Discount:</span> ';
														$discount_string = '';
														foreach($item->discount_rules->rule as $discount) {	
															$discount_string .= ($discount_string) ? ', '.$discount : $discount;
														}
														echo '<span class="rezgo-promo-code-desc">'.esc_html($discount_string).'</span>
														</label>';
                                                    } ?>

                                                </table>
                                            </div>

                                            <div class="rezgo-form-group rezgo-cart-table-wrp rezgo-table-container">
                                                <div class="col-12 col-wrapper">
                                                    <table class="table table-responsive rezgo-billing-cart" id="<?php echo esc_attr($item->uid); ?>" data-book-id="<?php echo esc_attr($c); ?>">
                                                        <tr class="rezgo-tr-head">
                                                            <th scope="col" class="text-start rezgo-billing-type"><label>Type</label></th>
                                                            <th scope="col" class="text-start rezgo-billing-qty"><label class="d-none d-sm-block">Qty.</label></th>
                                                            <th scope="col" class="text-start rezgo-billing-cost"><label>Cost</label></th>
                                                            <th scope="col" class="text-end rezgo-billing-total"><label>Total</label></th>
                                                        </tr>

                                                        <?php foreach ($site->getTourPrices($item) as $price) { ?>

                                                            <?php if ($item->{$price->name . '_num'}) { ?>
                                                                <tr class="rezgo-tr-pax">
                                                                    <td class="text-start"><?php echo esc_html($price->label); ?></td>
                                                                    <td class="text-start"><?php echo esc_html($item->{$price->name . '_num'}); ?></td>
																	<td class="text-start">
																		<?php
																			$initial_price = isset($price->price) ? (float) $price->price : 0;
																			$strike_price = isset($price->strike) ? (float) $price->strike : 0;
																			$discount_price = isset($price->base) ? (float) $price->base : 0;
																			if ($price->discount) $cart_discount[$item_count] += (float) ($price->discount * $price->count);
																		?>
																		<?php if ( ($site->exists($price->strike)) && (isset($price->base) && $site->exists($price->base)) )  { ?>
                                                                            <?php $show_this = max($strike_price, $discount_price); ?>

                                                                            <span class="discount">
                                                                                <?php echo esc_html($site->formatCurrency($show_this)); ?>
                                                                            </span>

                                                                        <?php } else if ($site->exists($price->strike)) { ?>

                                                                            <!-- show only if strike price is higher -->
                                                                            <?php if ($strike_price >= $initial_price) { ?>
                                                                                <span class="discount">
                                                                                    <span class="rezgo-strike-price">
                                                                                        <?php echo esc_html($site->formatCurrency($strike_price)); ?>
                                                                                    </span>
                                                                                </span>
                                                                            <?php } ?>

                                                                        <?php } else if ($site->exists($price->base)) { ?>

                                                                            <span class="discount">
                                                                                <?php echo esc_html($site->formatCurrency($price->base)); ?>
                                                                            </span>

                                                                        <?php } ?>
                                                                        <?php echo esc_html($site->formatCurrency($price->price)); ?>
                                                                    </td>
                                                                    <td class="text-end">
                                                                        <span>
                                                                            <?php echo esc_html($site->formatCurrency($price->total)); ?>
                                                                        </span>
                                                                    </td>
                                                                </tr>
																<?php if($price->vat) { ?>
																	<tr class="rezgo-tr-vat">
																		<td colspan="4" class="text-start">
																			&nbsp;&nbsp;&nbsp;&nbsp;Includes <?php echo esc_html($price->vat_label . ' (' . $price->vat . '%)'); ?>
																		</td>
																	</tr>
																<?php } ?>
                                                            <?php } ?>
                                                        <?php } ?>

                                                        <tr class="rezgo-tr-subtotal">
                                                            <td colspan="3" class="text-end" style="padding-top:15px;"><span class="push-right"><strong>Subtotal</strong></span></td>
                                                            <td class="text-end text-nowrap" style="padding-top:15px;"><span><?php echo esc_html($site->formatCurrency($item->sub_total)); ?></span></td>
                                                        </tr>

                                                        <?php $line_items = $site->getTourLineItems(); ?>

                                                        <?php
                                                        $pax_totals = array(
                                                            'adult_num' => 'price_adult',
                                                            'child_num' => 'price_child',
                                                            'senior_num' => 'price_senior',
                                                            'price4_num' => 'price4',
                                                            'price5_num' => 'price5',
                                                            'price6_num' => 'price6',
                                                            'price7_num' => 'price7',
                                                            'price8_num' => 'price8',
                                                            'price9_num' => 'price9'
                                                        );
                                                        ?>

                                                        <?php foreach ($line_items as $line) { ?>
															<?php $label_add = ''; ?>

                                                            <?php if ($site->exists($line->percent) || $site->exists($line->multi)) {
                                                                $label_add = ' (';

                                                                if ($site->exists($line->percent)) {
                                                                    $label_add .= $line->percent . '%';
                                                                }

                                                                if ($site->exists($line->multi)) {
                                                                    if (!$site->exists($line->percent)) {
                                                                        $label_add .= $site->formatCurrency($line->multi);
                                                                    }

                                                                    if ($site->exists($line->meta)) {

                                                                        $line_pax = 0;
                                                                        foreach ($pax_totals as $p_num => $p_rate) {

                                                                            if ((int) $item->{$p_num} > 0 && ((float) $item->date->{$p_rate} > (float) $line->meta)) {
                                                                                $line_pax += (int) $item->{$p_num};
                                                                            }
                                                                        }
                                                                        $label_add .= ' x ' . $line_pax;
                                                                    } else {
                                                                        $label_add .= ' x ' . $item->pax;
                                                                    }
                                                                }

                                                                $label_add .= ')';
                                                            }
															
                                                            ?>

                                                            <tr class="rezgo-tr-subtotal">
                                                                <td colspan="3" class="text-end">
                                                                    <?php if ($line->source == 'bundle') { ?>
                                                                        <strong class="rezgo-line-bundle push-right"></i>&nbsp;<?php echo esc_html($line->label); ?><?php echo esc_html($label_add); ?> (Bundle)</strong></span>
                                                                    <?php } else { ?>
                                                                        <span class="push-right">
																			<strong><?php echo esc_html($line->label); ?><?php echo esc_html($label_add); ?></strong>
																			<?php if($line->vat) { ?>
																				<br>
																				<span class="rezgo-line-vat">
																					Includes <?php echo esc_html((string)$line->vat->label . ' (' . (float)$line->vat->amount . '%)'); ?>
																				</span>
																			<?php } ?>
																		</span>
                                                                    <?php } ?>
                                                                </td>
                                                                <td class="text-end text-nowrap"><?php echo esc_html($site->formatCurrency($line->amount)); ?></td>
                                                            </tr>

                                                        <?php } //foreach($line_items as $line) 
                                                        ?>

                                                        <tbody id="line_item_box_<?php echo esc_attr($c); ?>" class="rezgo-line-item-box" data-line-uid="<?php echo esc_attr($item->uid); ?>" data-book-id="<?php echo esc_attr($c); ?>">
                                                        </tbody><!-- line items -->
                                                        <input type="hidden" id="rezgo-pickup-line-<?php echo esc_attr($c); ?>" value="" />

                                                        <tbody id="fee_box_<?php echo esc_attr($c); ?>" class="rezgo-fee-box">
                                                        </tbody><!-- extra fees -->

                                                        <tbody id="line_item_box_<?php echo esc_attr($c); ?>" class="rezgo-form-display-box" data-line-uid="<?php echo esc_attr($item->uid); ?>" data-book-id="<?php echo esc_attr($c); ?>">

														<?php 
															$pf_form_total[$c] = 0;
															if ($form_display) {

															$primary_forms = $form_display[$c-1]->primary_forms;
															if ($primary_forms->count()){
																foreach ($primary_forms->form as $form){
																	if (((float)$form->price != 0 && $form->value == 'on') || ($form->status == 'on')) { ?>
																		<tr class="rezgo-tr-form-display">
																			<td colspan="3" class="text-end rezgo-line-item">
																				<strong class="push-right">
																					<?php echo '1 <i class="far fa-times" style="position:relative; top:1px;"></i>'; ?>
																					<?php echo esc_html($form->title); ?>
																					<?php echo $form->select_price_option ? esc_html('('.$form->select_price_option.')') : ''; ?>
                                                                                </strong>
																				<?php if ($form->vat) { ?> 
																					<br>
																					<span class="rezgo-line-vat">
																						Includes <?php echo esc_html((string)$form->vat->label . ' (' . (float)$form->vat->amount . '%)'); ?>
																					</span>
																				<?php } ?>
                                                                            </td>

                                                                            <td class="text-end text-nowrap">
                                                                                <span class="rezgo-form-display-total_<?php echo esc_attr($c); ?>" rel="<?php echo esc_attr($form->price); ?>"><?php echo esc_html($site->formatCurrency($form->price)); ?></span>
                                                                            </td>
                                                                        </tr>
																	<?php $pf_form_total[$c] += $form->price; ?>
																	<?php } ?>
																<?php } ?>
                                                                <?php } ?>
                                                            <?php } ?>

														<?php 
															$gf_form_total[$c] = 0;
															if ($gf_form_display) {
																$gf_array = $gf_vat = array();

																if (isset($gf_form_display[$c-1])) {
																	$group_forms = $gf_form_display[$c-1];
																	foreach ($group_forms as $form){
																		if (((float)$form->price != 0 && $form->value == 'on') || ($form->status == 'on')) {
																			$gf_array[] = (string) $form->title . '|||' . (string) $form->price. '|||' . (string) $form->select_price_option;
																			if ($form->vat) {
																				$gf_vat[(string) $form->title] = (string)$form->vat->label . '|||' . (float)$form->vat->amount;
																			}
																		}
																	}

																	$gf_line = array_count_values($gf_array);
																	foreach ($gf_line as $k => $count) {
																		$result = explode('|||', $k);
																		$title = $result[0];
																		$price = $result[1];
																		$select_price_option = $result[2]; ?>

																		<tr class="rezgo-tr-form-display">
																			<td colspan="3" class="text-end rezgo-line-item">
																				<strong class="push-right">
																					<?php echo esc_html($count) .' <i class="far fa-times" style="position:relative; top:1px;"></i>'; ?>
																					<?php echo esc_html($title); ?>
																					<?php echo $select_price_option ? esc_html('('.$select_price_option.')') : ''; ?>
																					<?php $price = $price * $count; ?>
																				</strong>
																				<?php if (isset($gf_vat[$title])) { 
																					$gf_vat_values = explode('|||', $gf_vat[$title]);
																					$vat_label = $gf_vat_values[0];
																					$vat_amount = $gf_vat_values[1]; ?> 
																					<br>
																					<span class="rezgo-line-vat">
																						Includes <?php echo esc_html($vat_label . ' (' . $vat_amount . '%)'); ?>
																					</span>
																				<?php } ?>
																			</td>
                                                                        	<td class="text-end text-nowrap">
																				<span class="rezgo-form-display-total_<?php echo esc_attr($c); ?>" rel="<?php echo esc_attr($price); ?>"><?php echo esc_html($site->formatCurrency($price)); ?></span>
																			</td> 
																		</tr>
																		<?php $gf_form_total[$c] += $price; ?>
																<?php } ?>
															<?php } ?>
														<?php } ?>

                                                        </tbody><!-- form_display items -->

                                                        <tbody class="rezgo-form-summary-box" data-line-uid="<?php echo esc_attr($item->uid); ?>" data-book-id="<?php echo esc_attr($c); ?>">

                                                            <tr class="rezgo-tr-total summary-total">
                                                                <td colspan="3" class="text-end">
                                                                    <span class="push-right"><strong>Total</strong></span>
                                                                </td>
                                                                <td class="text-end text-nowrap">
                                                                    <?php 
																		$total_value[$c] = $item->overall_total + $pf_form_total[$c] + $gf_form_total[$c]; 
																		$total_value[$c] = ($total_value[$c] < 0 ) ? 0 : $total_value[$c]; 
																		$cart_subtotal_analytics += ($pf_form_total[$c] + $gf_form_total[$c]);
																	?>
                                                                    <span class="rezgo-item-total" id="total_value_<?php echo esc_attr($c); ?>" rel="<?php echo esc_attr($total_value[$c]); ?>">
                                                                        <?php echo esc_html($site->formatCurrency($total_value[$c])); ?>
                                                                    </span>
                                                                    <input type="hidden" id="total_extras_<?php echo esc_attr($c); ?>" value="" />
                                                                </td>
                                                            </tr>

                                                        <tbody class="rezgo-gc-box" style="display:none">
                                                            <tr class="rezgo-tr-gift-card">
                                                                <td colspan="3" class="text-end">
                                                                    <span class="push-right"><strong>Gift Card</strong></span>
                                                                </td>
                                                                <td class="text-end">
                                                                    <strong><span>-</span> <span class="cur"></span><span class="rezgo-gc-min"></strong></span>
                                                                </td>
                                                            </tr>
                                                        </tbody>

                                                        <?php if ($site->exists($item->deposit)) { ?>

															<?php 
																if ($item->deposit_full_enabled) { 
																	$deposit_full_total_value[$c] = $item->deposit_full + $pf_form_total[$c] + $gf_form_total[$c]; 
																	$complete_booking_total += $deposit_full_total_value[$c]; 

																	// echo '<pre>';
																	// 	print_r('deposit_full ' . $item->deposit_full);
																	// echo '</pre>';

																	// echo '<pre>';
																	// 	print_r('pf ' . $pf_form_total[$c]);
																	// echo '</pre>';


																	// echo '<pre>';
																	// 	print_r('gf ' .$gf_form_total[$c]);
																	// echo '</pre>';

																	// echo '<pre>';
																	// 	print_r('deposit full total value ' . $deposit_full_total_value[$c]);
																	// echo '</pre>';

																	// echo '<pre>';
																	// 	print_r($complete_booking_total);
																	// echo '</pre>';
																} else { 
																	$complete_booking_total += (float) $item->deposit_value; 
																	
																	// echo '<pre>';
																	// 	print_r($complete_booking_total);
																	// echo '</pre>';
																	?>

																	<tr class="rezgo-tr-deposit">
																		<td colspan="3" class="text-end">
																			<span class="push-right"><strong>Deposit to Pay Now</strong></span>
																		</td>
																		<td class="text-end text-nowrap">
																			<strong class="rezgo-item-deposit" id="deposit_value_<?php echo esc_attr($c); ?>" rel="<?php echo esc_attr($item->deposit_value); ?>">
																				<?php echo esc_html($site->formatCurrency($item->deposit_value)); ?>
																			</strong>
																		</td>
																	</tr>

															<?php } // if ($item->deposit_full_enabled) ?>

                                                        <?php } else { ?>

                                                            <?php $complete_booking_total += (float) $total_value[$c]; ?>

                                                        <?php } ?>

                                                        </tbody><!-- summary total items -->
                                                    </table>
                                                </div>
                                            </div>
                                        </div>

                                        <hr class="confirm-billing-item-line">

                                    <?php $item_count++;
                                    } // end if ($site->exists($item->package_item_total)) 
                                    ?>

                                <?php } else {
                                    $cart_count--;
                                } // end if((int) $item->availability >= (int) $item->pax_count) 
                                ?>

                            <?php $index++;
                            } // end foreach($cart as $item ) 
                            ?>

                            <script>
                                overall_total = '<?php echo esc_html($complete_booking_total); ?>';
                            </script>

                            <!-- BOOKING TOTAL -->
                            <div class="rezgo-total-payable-wrp">
                                <div class="row">
                                    <div class="rezgo-total-payable">

                                        <span id="rezgo_table_tips" style="display:none;"></span>

                                        <div class="flex-row align-center">
                                            <h5>Total Due</h5> &nbsp; &nbsp; <span id="total_value" rel="<?php echo esc_attr($complete_booking_total); ?>"><?php echo esc_html($site->formatCurrency($complete_booking_total)); ?></span>
                                            <br>
                                            <input type="hidden" id="expected" name="expected" value="<?php echo esc_attr($complete_booking_total); ?>" />
                                        </div>

                                    </div>

                                    <div class="clearfix visible-xs"></div>
                                </div>
                            </div>
							<div id="rezgo-review-order-memo"></div>

							<!-- Waiver was signed -->
							<?php if ($site->cart_waiver) { ?>
								<div class="checkout-status-div checkout-waiver-success">
									<div class="row align-items-center">
										<div class="col-6">
											<span class="status-header text-nowrap">Waiver Signed</span>
										</div>

										<div id="rezgo-waiver-signature" class="col-lg-5 col-sm-5 flex-column">
											<img class="signature" src="<?php echo $site->cart_waiver; ?>">
										</div>
									</div>
								</div>
							<?php } ?>

							<?php if ($cart_payment_block->tip) { ?>
								<!-- TIP -->
								<?php require($site->path.'/tips.php'); ?>
							<?php } ?>

							<?php if ($cart_payment_block->gift_card) { ?>
								<!-- GIFT CARD -->
								<?php require('gift_card_redeem.php'); ?>
							<?php } ?>

							<!-- SELECTED PAYMENT DETAILS --> 
							<div id="rezgo-payment-wrp" class="checkout-payment">
								<div class="payment-select-container rezgo-form-group">

									<div class="rezgo-payment-frame checkout-payment" id="payment_info">
										<div class="col-12">
											<h3 class="checkout-page-title"> Payment Method </h3>
											<!-- PAYMENT MODULE -->
											<?php require($site->path.'/payment_module.php'); ?>
											<div id="rezgo-payment-method-memo"></div>
										</div>
									</div><!-- // #payment_info -->
								</div><!-- // payment-select-container -->
							</div> <!-- div payment_cards -->

							<input type="hidden" name="validate[language]" id="validate_language" value="">
							<input type="hidden" name="validate[height]" id="validate_height" value="">
							<input type="hidden" name="validate[width]" id="validate_width" value="">
							<input type="hidden" name="validate[tz]" id="validate_tz" value="">
							<input type="hidden" name="validate[agent]" id="validate_agent" value="">
							<input type="hidden" name="validate[callback]" id="validate_callback" value="">

							<script>
								jQuery('#validate_language').val(navigator.language);
								jQuery('#validate_height').val(window.innerHeight);
								jQuery('#validate_width').val(window.innerWidth);
								jQuery('#validate_tz').val(new Date().getTimezoneOffset());
								jQuery('#validate_agent').val(navigator.userAgent);
								jQuery('#validate_callback').val(window.location.protocol + '//' + window.location.hostname + '<?php echo esc_html($site->base); ?>' + '/3DS');
							</script>

							<hr>

							<!-- PAYMENT INFO -->
							<div id="rezgo-payment-wrp">
								<div class="row">
									<div class="col-12">
										<div class="rezgo-form-row rezgo-terms-container">
											<div class="col-sm-12 rezgo-payment-terms">
												<div class="rezgo-form-input">

													<div class="checkbox">
                                                        <label for="agree_terms" id="rezgo-terms-check">

															<input type="checkbox" class="required" id="agree_terms" name="agree_terms" value="1" />
															<span>I agree to the </span>
														</label>

														<a data-toggle="collapse" class="rezgo-terms-link" onclick="jQuery('#rezgo-privacy-panel').hide(); jQuery('#rezgo-terms-panel').toggle();">
															<span>Terms and Conditions</span>
														</a>
														and
														<a data-toggle="collapse" class="rezgo-terms-link" onclick="jQuery('#rezgo-terms-panel').hide(); jQuery('#rezgo-privacy-panel').toggle();">
															<span>Privacy Policy</span>
														</a>

														<div id="rezgo-terms-panel" class="collapse rezgo-terms-panel">
															<?php echo wp_kses($site->getPageContent('terms'), ALLOWED_HTML); ?>
														</div>

														<div id="rezgo-privacy-panel" class="collapse rezgo-terms-panel">
															<?php echo wp_kses($site->getPageContent('privacy'), ALLOWED_HTML); ?>
														</div>

													</div>

												</div>

											</div>
										</div>

										<?php if ($company->marketing_consent == 1) { ?>
											<div class="rezgo-form-row rezgo-terms-container">
												<div class="col-sm-12 rezgo-payment-terms">
													<div class="rezgo-form-input">

														<div class="checkbox">
                                                            <label for="marketing_consent" id="rezgo-marketing-terms-label">
																<input type="checkbox" id="marketing_consent" name="marketing_consent" value="1" />
																<span>Please keep me up to date with news from <?php echo esc_html($company->company_name); ?></span>
															</label>
														</div>

													</div>

												</div>
											</div>
										<?php } ?>

										<div class="rezgo-form-row">
											<div class="col-sm-12 rezgo-payment-terms">

												<div id="rezgo-book-terms">
													<div class="help-block" id="terms_credit_card" style="display:<?php if (!$site->getPaymentMethods('Credit Cards')) { ?>none<?php } ?> ;">
														<?php if ($site->getGateway()) { ?>
															<?php if ($complete_booking_total > 0) { ?>
																<span class='terms_credit_card_over_zero'>Please note that your credit card will be charged.</span>
																<br>
															<?php } ?>
															<span>If you are satisfied with your entries, please confirm by clicking the
																<span id="rezgo-book-terms-wording">
																	<span>&quot;Complete Booking&quot;</span>
																</span>
																button.
															</span>
														<?php } else { ?>
															<?php if ($complete_booking_total > 0) { ?>
																<span class='terms_credit_card_over_zero'>Please note that your credit card will not be charged now. Your transaction information will be stored until your payment is processed. Please see the Terms and Conditions for more information.</span>
																<br>
															<?php } ?>
															<span>If you are satisfied with your entries, please click the
																<span id="rezgo-book-terms-wording">
																	<span>&quot;Complete Booking&quot;</span>
																</span>
																button.
															</span>
														<?php } ?>
													</div>

													<div class="help-block" id="terms_other" style="display:<?php if ($site->getPaymentMethods('Credit Cards')) { ?>none<?php } ?>;">
														<span>If you are satisfied with your entries, please confirm by clicking the
															<span id="rezgo-book-terms-wording">
																<span>&quot;Complete Booking&quot;</span>
															</span>
															button.
														</span>
													</div>
												</div>

												<div id="rezgo-book-message" class="row" style="display:none;">
													<div id="rezgo-book-message-body" class="col-sm-8 offset-sm-2"></div>
													<div id="rezgo-book-message-wait" class="col-sm-2"><i class="far fa-sync fa-spin fa-3x fa-fw"></i></div>
												</div>
											</div>

										</div>

									</div>
								</div>
							</div> <!-- payment wrp -->

							<?php if (DEBUG) { ?>
								<div id="debug_container" class="text-center" style="display:none;">
									<p> DEBUG API REQUEST </p>
									<textarea id="api_request_debug" readonly="readonly" rows="10"></textarea>
									<hr>
									<button id="api_send_request" class="btn btn-default">Send Request</button>
								</div>

								<script>
									jQuery('#api_send_request').click(function(e) {
										e.preventDefault();
										submit_payment();
									})
								</script>
							<?php } ?>

							<div id="rezgo-book-errors-wrp">
								<div id="rezgo-book-errors" class="" style="display:none;">
									<span>Some required fields are missing. Please complete the highlighted fields.</span>
								</div>
							</div> <!-- // book errors -->

							<div id="rezgo-complete-booking-memo"></div>
							<div id="rezgo-book-step-two-nav" class="rezgo-booking-nav">
								<div class="col-sm-12 col-12 rezgo-btn-wrp rezgo-complete-btn-wrp">
									<span class="btn-check"></span>
									<button type="submit" class="btn rezgo-btn-book btn-lg btn-block" id="rezgo-complete-payment">
										<span>
											Complete Booking
											<?php if ($complete_booking_total > 0) { ?>
											<span id="complete_wording">
												of <span id="complete_booking_total"><?php echo $site->formatCurrency($complete_booking_total, $company); ?></span>
											</span>
											<?php } ?>
										</span>
									</button>

									<?php if ($cart_total <= 0 && !$billing_address) { ?>
										<a href="<?php echo esc_attr($site->base); ?>/checkout/details" class="underline-link back-cta-btn">
											<span>Back to Details</span>
										</a>
									<?php } else { ?>
										<a href="<?php echo esc_attr($site->base); ?>/checkout/billing" class="underline-link back-cta-btn">
											<span>Back to Billing</span>
										</a>
									<?php } ?>

								</div>
							</div>
							<input type="hidden" name="recaptcha_response" id="recaptchaResponse">
							</div> <!-- checkout container -->

							<?php if ($cart) { 
								require('fixed_cart.php');
							} ?>
       
							</div> <!-- flex container -->
       
						</div>
						<?php } // if ($cart) ?>
					</div>
				</form>
			</div>
		</div>
	</div>
</div>

<script src="https://www.google.com/recaptcha/api.js?render=<?php echo REZGO_CAPTCHA_PUB_KEY; ?>"></script>
<script>
    <?php if ($cart) { ?>

		function cartHold() {
			jQuery.ajax({
				url: '<?php echo admin_url('admin-ajax.php'); ?>' + '?action=rezgo&method=book_ajax',
				type: 'POST',
				data: { rezgoAction: 'initiate_checkout'},
				success: function(data){},
				error: function(error){}
			});
		}

        // hide last line
        jQuery('.confirm-billing-item-line').last().hide();

        function grecaptcha_submit() {
            grecaptcha.execute('<?php echo REZGO_CAPTCHA_PUB_KEY; ?>', {action: 'submit'}).then(function(token) {
                jQuery('#recaptchaResponse').val(token);
                        
                jQuery('#rezgo-payment-form').ajaxSubmit({
					url: '<?php echo admin_url('admin-ajax.php'); ?>' + '?action=rezgo&method=book_ajax',
                    data: {
                        rezgoAction: 'book',
                    },
                    success: delay_response,
                    error: function() {
                        var body = 'Sorry, the system has suffered an error that it can not recover from.<br><br>Please try again later.<br />';
                        jQuery('#rezgo-book-message-body').html(body);
                        jQuery('#rezgo-book-message-body').addClass('alert alert-warning');
                    }
                });
                
            });
        }

        function regular_submit() {
            jQuery('#rezgo-payment-form').ajaxSubmit({
                url: '<?php echo admin_url('admin-ajax.php'); ?>' + '?action=rezgo&method=book_ajax',
                data: {rezgoAction: 'book'},
                success: delay_response,
                error: function () {
                    var body = 'Sorry, the system has suffered an error that it can not recover from.<br />Please try again later.<br />';
                    jQuery('#rezgo-book-message-body').html(body);
                    jQuery('#rezgo-book-message-body').addClass('alert alert-warning');
                }
            });
        }
    
        // Catch form submissions
        jQuery('#rezgo-payment-form').submit(function(e) {
            e.preventDefault();

            <?php if (DEBUG) { ?>
                var validate_check = validate_form();
                if (validate_check) {
                    
                    grecaptcha.execute('<?php echo REZGO_CAPTCHA_PUB_KEY_V3; ?>', {action: 'submit'}).then(function(token) {
                        jQuery('#recaptchaResponse').val(token);
                    
                        // show debug window with update request
                        jQuery('#rezgo-payment-form').ajaxSubmit({
							url: '<?php echo admin_url('admin-ajax.php'); ?>' + '?action=rezgo&method=book_ajax',
                            data: { rezgoAction: 'commit_debug' },
                            success: function(data){
                                jQuery('#debug_container').show();
                                jQuery('#api_request_debug').html(data);
                            }
                        });
                        
                    });
                    
                } else {
                    return error_payment();
                }

            <?php } else { ?>
                
                submit_payment();
                
            <?php } ?>
        });

        if (typeof String.prototype.trim != 'function') {
            // detect native implementation
            String.prototype.trim = function() {
                return this.replace(/^\s+/, '').replace(/\s+$/, '');
            };
        }

        // change the modal dialog box or pass the user to the receipt depending on the response
        function show_response() {

            let currency_base = jQuery('#currency_base').val();
            let order_value = jQuery('#order_value').val();
	 
            response = response.trim();
            
            let title = '';
            let body = '';
        
            if(response.indexOf('STOP::') != -1) {  // debug handling

                let split = response.split('<br><br>');

                try {
                    response = JSON.parse(split[1]);
                } catch (error) {
                    response.status = 999;
                }

                if (response.status == 1) {
					<?php if (REZGO_LITE_CONTAINER) { ?>
						let base_url = 'https://<?php echo esc_js($domain . '.' . $role . 'rezgo.com'); ?>/lite/cart/complete/thank-you/' + response.txid;
					<?php } else { ?>
						let base_url = '<?php echo esc_js($site->base); ?>/complete/thank-you/' + response.txid;
					<?php } ?>

                    split[1] = '<div class="clearfix">&nbsp;</div>BOOKING COMPLETED WITHOUT ERRORS<div class="clearfix">&nbsp;</div><button type="button" class="btn btn-default" onclick="window.top.location.replace(\'' + base_url + '\');">Continue to Receipt</button><div class="clearfix">&nbsp;</div>';

                    analytics_purchase(response.order_code);
                } else if (response.status == '7') {
                    // this error is returned when booking contact details is missing
                    
                    <?php
                        $prepend = '';
                        if(REZGO_WORDPRESS && !empty($_REQUEST['wp_slug'])) {
                            $prepend = '/'.$_REQUEST['wp_slug'];
                        } 
                    ?>
                    title = 'Booking Error';
                    body = 'Some required Booking Contact details are missing. <br />Please fill them out <a class="text-decoration-underline text-black" href="<?php echo $prepend ?>/checkout/details">here</a> before checkout.<br />';
                } else if (response.status == '8') {
                    // an SCA challenge is required for this transaction
                    if(response.direct) {
                        // frictionless flow   
                        sca_window('direct', null, response.direct, response.pass);
                        return false;
                    } else {
                        // challenge flow
                        sca_window('iframe', response.url, response.post, response.pass);
                    }
                } else {
                    split[1] = '<br /><br />Error Code: ' + response.status + '<br />Error Message: ' + (response.message ?? '') + '<br /> Error Details: ' + (response.error ?? '');
                }

                body = 'DEBUG-STOP ENCOUNTERED<br /><br />' + '<textarea id="debug_response">' + split[0] + '</textarea>' + split[1];

            } else {

                try {
                    response = JSON.parse(response);
                } catch (error) {
                    response.status = 999;
                }

                if (response.status == '2') {
                    title = 'No Availability Left';
                    body = 'Sorry, there is not enough availability left for this item on this date.<br />';
                } else if (response.status == '3') {
                    title = 'Payment Error';
                    body = 'Sorry, your payment could not be completed. Please verify your card details and try again.<br /';
                } else if (response.status == '4') {
                    title = 'Booking Error';
                    body = 'Sorry, there has been an error with your booking and it can not be completed at this time.<br />';
                } else if (response.status == '5') {
                    // this error should only come up in preview mode without a valid payment method set
                    title = 'Booking Error';
                    body = 'Sorry, you must have a credit card attached to your Rezgo Account in order to complete a booking.<br><br>Please go to "Settings &gt; Rezgo Account" to attach a credit card.<br />';
                } else if (response.status == '6') {
                    // this error is returned when expected total does not match actual total
                    title = 'Booking Error';
                    body = 'Sorry, a price on an item you are booking has changed. Please return to the shopping cart and try again.<br />';
                } else if (response.status == '7') {
                    <?php
                        $prepend = '';
                        if(REZGO_WORDPRESS && !empty($_REQUEST['wp_slug'])) {
                            $prepend = '/'.$_REQUEST['wp_slug'];
                        } 
                    ?>
                    // this error is returned when booking contact details is missing
                    title = 'Booking Error';
                    body = 'Some required Booking Contact details are missing. <br />Please fill them out <a class="text-decoration-underline text-black" href="<?php echo $prepend ?>/checkout/details">here</a> before checkout.<br />';
                } else if (response.status == '8') {
                    
                    // an SCA challenge is required for this transaction
                    if(response.direct) {
                        // frictionless flow   
                        sca_window('direct', null, response.direct, response.pass);
                        return false;
                    } else {
                        // challenge flow
                        sca_window('iframe', response.url, response.post, response.pass);
                        
                        jQuery('#rezgo-complete-payment').val('Complete Booking');
                        jQuery('#rezgo-complete-payment').removeAttr('disabled');
                    }
                    
                } else {

                    if (response.txid) {

                        analytics_purchase(response.order_code);

						<?php if (REZGO_LITE_CONTAINER) { ?>
							let base_url = 'https://<?php echo esc_js($domain . '.' . $role . 'rezgo.com'); ?>/lite/cart/complete/thank-you/' + response.txid;
						<?php } else { ?>
							let base_url = '<?php echo esc_js($site->base); ?>/complete/thank-you/' + response.txid;
						<?php } ?>

                        <?php echo LOCATION_WINDOW; ?>.location.replace(base_url);
                        return true; // stop the html replace

                    } else {

                        title = 'Booking Error';
                        body = 'Sorry, an unknown error has occurred. Our staff have already been notified. Please try again later.<br />';
                        
                    }

                }

            }
            
            payment_wait(false);

            if (body) {
				reset_payment(body);
            }
        }

        jQuery('#rezgo-payment-form').validate({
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
                payment_method: {
                    required: "Please select a payment method"
                },
                agree_terms: {
                    required: "You must agree to the terms"
                }
            }
        });

        function noPaymentMethod(total_due) {
            if (total_due <= 0) {

                jQuery('.rezgo-input-radio').not('no-payment').hide();
                jQuery('.rezgo-input-radio.no-payment').show();

                setTimeout(() => {
                    jQuery("input#no_payment_required").prop("checked", true);
                    jQuery('#payment_data').hide();
                    jQuery('.payment_method_container').hide();
                }, 350);
                jQuery('.rezgo-billing-wrp').show();

            } else {
                jQuery('.rezgo-input-radio').not('no-payment').show();
                jQuery('.rezgo-input-radio.no-payment').hide();

                setTimeout(() => {
                    jQuery("input#no_payment_required").prop("checked", false);
                    jQuery('#payment_data').show();
                }, 350);
            }
        }
        noPaymentMethod(<?php echo esc_html($complete_booking_total); ?>);
    <?php } // if ($cart) 
    ?>
</script>

<style>
    #debug_response {
        width: 100%;
        height: 200px;
    }
</style>
<style>
    #debug_container {
        width: 80%;
        margin: 30px auto;
    }

    #debug_container p {
        margin-bottom: 15px;
        font-size: 1.5rem;
        font-weight: 200;
    }
</style>
<style>
    #api_request_debug {
        width: 100%;
        height: 200px;
    }
</style>