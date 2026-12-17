						<?php
                            $complete_booking_total = 0;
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
							$cart_discount = array();
                           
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
								?>

								<?php if ((int) $item->availability >= (int) $item->pax_count) { 
									$c++; // only increment if it's still available 
                                  
                                    if ($site->exists($item->package_item_total)) {
                                        $first = (int)$item->package_item_index === 1 ? 1 : '';
                                        $last = (int)$item->package_item_index === (int)$item->package_item_total ? 1 : '';
                                        $package_id = (int)$item->package;
                                        $cart_package_uid = (int)$item->cart_package_uid;
                                        $package = $site->getTours('t=com&q=' . $item->package); 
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

										<table class="d-none table table-responsive rezgo-billing-cart" id="<?php echo esc_attr($item->uid); ?>" data-book-id="<?php echo esc_attr($c); ?>" data-cart-package-uid="<?php echo esc_attr($item->cart_package_uid); ?>">
											
											<tbody id="line_item_box_<?php echo esc_attr($c); ?>" class="rezgo-line-item-box" data-line-uid="<?php echo esc_attr($item->uid); ?>" data-book-id="<?php echo esc_attr($c); ?>">
											</tbody><!-- line items -->

											<tbody id="line_item_box_<?php echo esc_attr($c); ?>" class="rezgo-form-display-box" data-line-uid="<?php echo esc_attr($item->uid); ?>" data-book-id="<?php echo esc_attr($c); ?>">

												<?php if ($package_form_display[$cart_package_uid]) {

													$package_form_display = $package_form_display[$cart_package_uid];

													foreach ($package_form_display as $package_primary_forms) {
														foreach ($package_primary_forms->primary_forms->form as $form) {

															if (($form->price != 0 && $form->value == 'on') || ($form->status == 'on')) { 
																$pf_form_total[$c] += $form->price; 
																if (!$site->exists($item->deposit)) {
																	$item_total[$cart_package_uid][$index] += $form->price;
																} 
															} 
														} 
													} 
												} 
													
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
														$price = (float)$result[1] * $count;
														$gf_form_total[$c] += $price; 
														
														if (!$site->exists($item->deposit)) {
															$item_total[$cart_package_uid][$index] += $price;
														} 
													} 
												} ?>

											</tbody><!-- form_display items -->
											
											<tbody class="rezgo-form-summary-box" data-line-uid="<?php echo esc_attr($item->uid); ?>" data-book-id="<?php echo esc_attr($c); ?>">

												<td class="text-end text-nowrap">
													<?php
														if (!isset($item_booking_total[$cart_package_uid])) {
															$item_booking_total = [$cart_package_uid => ($item->overall_total + $pf_form_total[$c] + $gf_form_total[$c])]; 
														} else {
															$item_booking_total[$cart_package_uid] += ($item->overall_total + $pf_form_total[$c] + $gf_form_total[$c]);
														}
														$total_value[$c] = $item->overall_total + $pf_form_total[$c] + $gf_form_total[$c]; 
														$total_value[$c] = ($total_value[$c] < 0 ) ? 0 : $total_value[$c]; 	
													?>
													<span class="rezgo-item-total" id="total_value_<?php echo esc_attr($c); ?>" rel="<?php echo esc_attr($total_value[$c]); ?>">
													</span>
												</td>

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
															
														<tr class="rezgo-tr-deposit">
															<td class="text-end text-nowrap">
																<span class="d-none rezgo-item-deposit" id="deposit_value_<?php echo esc_attr($c); ?>" rel="<?php echo esc_attr($item->deposit_value); ?>">
																	<?php echo esc_html($site->formatCurrency($item->deposit_value)); ?>
																</span>
															</td>
														</tr>

													<?php } // if ($item->deposit_full_enabled) ?>

												<?php } else { 

													$complete_booking_total += (float) $total_value[$c]; 
													$mixed_deposit_total[$cart_package_uid] += (float) $total_value[$c]; 
													
												} ?>

											</tbody><!-- summary total items -->

											<?php if ($last) { ?>

												<td class="text-end"><span class="rezgo-package-total" id="rezgo_package_total_<?php echo esc_attr($cart_package_uid); ?>" rel="<?php echo esc_attr($item_booking_total[$cart_package_uid]); ?>"></span><strong><?php echo esc_html($site->formatCurrency($item_booking_total[$cart_package_uid])); ?></strong></td>

												<?php //if((int)$total_deposit_set[$cart_package_uid] === (int)$item->package_item_total) { 
												?>
												<?php if (isset($total_deposit_set[$cart_package_uid])) { ?>
													<?php if (((int)$total_deposit_set[$cart_package_uid] === (int)$item->package_item_total) ||
														((int)$total_deposit_set[$cart_package_uid] > 0 && ((int)$total_deposit_set[$cart_package_uid] < (int)$item->package_item_total))
													) {
														$mixed_deposit = ((int)$total_deposit_set[$cart_package_uid] > 0 && ((int)$total_deposit_set[$cart_package_uid] < (int)$item->package_item_total)) ? 1 : 0;
														$deposit_wording = $mixed_deposit ? 'Required to Pay Now' : 'Amount to Pay Now';
														$deposit_package_total = $mixed_deposit ? $mixed_deposit_total[$cart_package_uid] : $item_deposit_total[$cart_package_uid];
													?>

													<span id="rezgo_package_deposit_<?php echo esc_attr($cart_package_uid); ?>" rel="<?php echo esc_attr($deposit_package_total); ?>"></span>
												<?php } ?>	
											<?php } ?>	

										<?php } // if ($last) 
										?>

										</table>

                                        <?php if ($last) {
                                            $item_count++;
                                        } ?>

                                    <?php } else { ?>

										<table class="d-none table table-responsive rezgo-billing-cart" id="<?php echo esc_attr($item->uid); ?>" data-book-id="<?php echo esc_attr($c); ?>">
											<?php 
												$pf_form_total[$c] = 0;
												if ($form_display) {

													$primary_forms = $form_display[$c-1]->primary_forms;
													if ($primary_forms->count()){
													foreach ($primary_forms->form as $form){
															if (((float)$form->price != 0 && $form->value == 'on') || ($form->status == 'on')) { 
															$pf_form_total[$c] += $form->price; 
															} 
														} 
													} 
												} 
																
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
															$price = (float)$result[1] * $count;
															$gf_form_total[$c] += $price; 
														} 
													} 
												} ?>

												<tbody class="rezgo-form-summary-box" data-line-uid="<?php echo esc_attr($item->uid); ?>" data-book-id="<?php echo esc_attr($c); ?>">
													<?php 
														$total_value[$c] = $item->overall_total + $pf_form_total[$c] + $gf_form_total[$c]; 
														$total_value[$c] = ($total_value[$c] < 0 ) ? 0 : $total_value[$c]; 
													?>

												<td class="text-end text-nowrap">
													<?php 
														$total_value[$c] = $item->overall_total + $pf_form_total[$c] + $gf_form_total[$c]; 
														$total_value[$c] = ($total_value[$c] < 0 ) ? 0 : $total_value[$c]; 
														$cart_subtotal_analytics += ($pf_form_total[$c] + $gf_form_total[$c]);
													?>
													<span class="rezgo-item-total" id="total_value_<?php echo esc_attr($c); ?>" rel="<?php echo esc_attr($total_value[$c]); ?>">
													</span>
												</td>

												<?php if ($site->exists($item->deposit)) { 
													if ($item->deposit_full_enabled) { 
															$deposit_full_total_value[$c] = $item->deposit_full + $pf_form_total[$c] + $gf_form_total[$c]; 
															$complete_booking_total += $deposit_full_total_value[$c]; 

														} else { 
															$complete_booking_total += (float) $item->deposit_value; ?>

														<tr class="rezgo-tr-deposit">
															<td class="text-end text-nowrap">
															<span class="d-none rezgo-item-deposit" id="deposit_value_<?php echo esc_attr($c); ?>" rel="<?php echo esc_attr($item->deposit_value); ?>">
																<?php echo esc_html($site->formatCurrency($item->deposit_value)); ?>
															</strong>
															<td>
														</tr>
															
													<?php } // if ($item->deposit_full_enabled) ?>

												<?php } else { 
													 $complete_booking_total += (float) $total_value[$c]; ?>
												<?php } ?>

												</tbody><!-- summary total items -->
											</table>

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