<?php 
	// This script handles the booking requests made via ajax by book.php
	
	require('rezgo/include/page_header.php');

	// start a new instance of RezgoSite
	$site = new RezgoSite('secure');

	if ($_POST['rezgoAction'] == 'get_paypal_token') {
		
		// send a partial commit (a=get_paypal_token) to get a paypal token for the modal window
		// include the return url (this url), so the paypal API can use it in the modal window
		if($_POST['mode'] == 'mobile') {
			$result = $site->sendBooking(null, 'a=get_paypal_token&paypal_return_url=https://'.sanitize_text_field($_SERVER['HTTP_HOST']).sanitize_text_field(REZGO_DIR).'/paypal');
		} else {
			$result = $site->sendBookingOrder(null, '<additional>get_paypal_token</additional><paypal_return_url>https://'.sanitize_text_field($_SERVER['HTTP_HOST']).sanitize_text_field(REZGO_DIR).'/paypal</paypal_return_url>');
		}
		
		$response = ($site->exists($result->paypal_token)) ? $result->paypal_token : 0;

	} elseif($_POST['rezgoAction'] == 'get_cart_status') {

		$date_format = $_POST['dateFormat'];
	 	$cart_status = new SimpleXMLElement($_COOKIE['cart_status']); 

		$response = '<span id="error-message">'.$cart_status->message.'</span>';
		// list items removed
		if (!empty($cart_status->removed->item)) {
			foreach ($cart_status->removed->item as $removed_item){
				$tour = $site->getTours('t=uid&q='.$removed_item->id); 
				$removed_date = $tour[0]->availability_type != 'open' ? ' ('. date((string) $date_format, (string) $removed_item->date) .')' : ''; 
				$response .= '<br>' . $tour[0]->item .' - '.$tour[0]->option . $removed_date . ' has been removed from your cart';
			}
		}
		
	} elseif($_POST['rezgoAction'] == 'reset_cart_status') {

		$site->setCookie('cart_status', '');

	} elseif($_POST['rezgoAction'] == 'initiate_checkout') {

		$result = $site->initiateCheckout();
		$response = json_encode($result);

	} elseif($_POST['rezgoAction'] == 'update_promo') {

		unset($_SESSION['promo']);
		$result = $site->updatePromo(sanitize_text_field($_POST['promo']));

	} elseif($_POST['rezgoAction'] == 'add_item') {

		$result = $site->addCart();
		$response = json_encode($result);

	} elseif($_POST['rezgoAction'] == 'edit_pax') {

		$result = $site->editPax();
		$response = json_encode($result);

	} elseif($_POST['rezgoAction'] == 'remove_item') {

		$index = sanitize_text_field($_POST['index']);
		$item_id = sanitize_text_field($_POST['item_id']);
		$date = sanitize_text_field($_POST['date']);
		$cart_package_uid = $_POST['cart_package_uid'] ? sanitize_text_field($_POST['cart_package_uid']) : '';

		if (!empty( $item_id && $date )){ 
			$site->removeCart($index, $item_id, $date, $cart_package_uid);
		}

	} elseif($_POST['rezgoAction'] == 'book_step_one' || $_POST['rezgoAction'] == 'update_waiver' || $_POST['rezgoAction'] == 'update_billing' || $_POST['rezgoAction'] == 'update_expected') {

		$result = $site->updateCart($_POST['rezgoAction']);
		
	} elseif($_POST['rezgoAction'] == 'update_debug') {

		$result = $site->updateDebug();

	} elseif($_POST['rezgoAction'] == 'commit_debug') {

		$result = $site->commitDebug();

	} elseif($_POST['rezgoAction'] == 'tg_postbooking') {
       
		$result = $site->sendTgPostBooking();

		if($result->status == 1) {
			$response = [
				'status' => 1,
				'message' => 'Booking Protected',
			];
		} else {
			$response = [
				'status' => 4
			];
		}

   		$response = json_encode($response, JSON_PRETTY_PRINT);

	} elseif($_POST['rezgoAction'] == 'log_action') {

		$log_action = $_POST['log_action'];
		$payment_method = $_POST['payment_method'] ?? '';
		$response = $_POST['response'] ?? '';
		
		$site->log([
			'name' => 'fe_actions_log',
			'cid' => REZGO_CID, 
			'widget' => REZGO_LITE_CONTAINER ?? 0,
			'wordpress' => REZGO_WORDPRESS ?? 0,
			'action' => $log_action,
			'payment_method' => $payment_method,
			'response' => $response,
			'cart' => $site->cart_token,
			'referer' => $_SERVER['HTTP_REFERER'],
			'user_agent' => $_SERVER['HTTP_USER_AGENT'],
			'mobile' => $_SERVER['HTTP_SEC_CH_UA_MOBILE'],
			'platform' => $_SERVER['HTTP_SEC_CH_UA_PLATFORM'],
		]);
		
	} elseif($_POST['rezgoAction'] == 'book') {

		if (REZGO_CAPTCHA_PRIV_KEY && isset($_POST['recaptcha_response'])) {

			$recaptcha_url = 'https://www.google.com/recaptcha/api/siteverify';
			$recaptcha_secret = REZGO_CAPTCHA_PRIV_KEY;
			$recaptcha_response = sanitize_text_field($_POST['recaptcha_response']);
			$recaptcha_threshold = 0.1;
		
			// Make and decode POST request:
			$recaptcha = wp_remote_get($recaptcha_url . '?secret=' . $recaptcha_secret . '&response=' . $recaptcha_response);
			$recaptcha = json_decode($recaptcha['body'], 1);

			if ($recaptcha['score'] >= $recaptcha_threshold || $recaptcha['error-codes'][0] == 'browser-error') {
		
				$result = $site->sendBookingOrder();

				if ( $result->status == 1 ) {

					// start a session so we can save the analytics code
					session_start();	
		
					$response = [
						'status' => 1,
						'message' => 'Booking Complete',
						'txid' => $site->encode($result->trans_num),
						'order_code' => $result->trans_num,
					];

					// Set a session variable for the analytics to carry to the receipt's first view
					$_SESSION['REZGO_CONVERSION_ANALYTICS'] = $result->analytics_convert ?? '';

					// Add a blank script tag so that this session is detected on the receipt
					$_SESSION['REZGO_CONVERSION_ANALYTICS'] .= '<script></script>';
					
				} else {
				
					if(isset($result->sca_required)) {

						$response = [
							'status' => 8,
							'message' => '3DS verification is needed to continue',
							'url' => (string) $result->sca_url,
							'post' => (string) $result->sca_post,
							'pass' => (string) $result->sca_pass,
							'direct' => (string) $result->sca_direct
						];
					
					} else {
			
						// this booking failed, send a status code back to the requesting page
						if($result->message == 'Availability Error') { //  || $result->message == 'Fatal Error'
							$response = [
								'status' => 2,
								'message' => $result->message
							];
						} elseif($result->message == 'Payment Declined' || $result->message == 'Invalid Card Checksum' || $result->message == 'Invalid Card Expiry') {
							$response = [
								'status' => 3,
								'message' => $result->message
							];
						} elseif($result->message == 'Account Error') {
							// hard system error, no commit requests are allowed if there is no valid payment method
							$response = [
								'status' => 5,
								'message' => $result->message
							];
						} elseif($result->message == 'Fatal Error' && $result->error == 'Expected total did not match actual total.') {
							$response = [
								'status' => 6,
								'message' => $result->message
							];
						} elseif($result->message == 'Booking contact details missing') {
							$response = [
								'status' => 7,
								'message' => $result->message
							];
						} else {
							$response = [
								'status' => 4
							];
						}
			
					}
					
				}
				
				$logged = addslashes("RETURNED COMMIT RESPONSE");
				$logged_response = addslashes(json_encode($result, JSON_PRETTY_PRINT));
				$fe_response = addslashes(json_encode($response, JSON_PRETTY_PRINT));

				
				$site->log([
					'name' => 'commit_log',
					'cid' => $c, 
					'query' => $logged, 
					'return' => $logged_response, 
					'FE_response' => $fe_response, 
					'response' => '99.002',
					'widget' => REZGO_LITE_CONTAINER ?? 0,
					'wordpress' => REZGO_WORDPRESS ?? 0,
					'user_agent' => $_SERVER['HTTP_USER_AGENT'],
					'mobile' => $_SERVER['HTTP_SEC_CH_UA_MOBILE'],
					'platform' => $_SERVER['HTTP_SEC_CH_UA_PLATFORM'],
				]);

			} else {

				// we don't need to log the recaptcha string
				unset($_POST['recaptcha_response']);
				$log_data = json_encode($_POST);

				$site->log([
					'name' => 'recaptcha',
					'cid' => $c, 
					'wordpress' => REZGO_WORDPRESS ?? 0,
					'date' => date('Y-m-d H:i:s'),
					'type' => 'FE commit',
					'action' => 'failed recaptcha',
					'short' => json_encode($recaptcha),
					'long' => $log_data,
				]);
				
				// fail recaptcha 
				$response = [
					'status' => 4,
				];
			}

		} elseif (!REZGO_CAPTCHA_PRIV_KEY) {

			$result = $site->sendBookingOrder();
			
			if ( $result->status == 1 ) {

				// start a session so we can save the analytics code
				session_start();	
		
				$response = [
					'status' => 1,
					'message' => 'Booking Complete',
					'txid' => $site->encode($result->trans_num),
					'order_code' => $result->trans_num,
					'booking_id' => $result->bookings
				];

				// Set a session variable for the analytics to carry to the receipt's first view
				$_SESSION['REZGO_CONVERSION_ANALYTICS'] = $result->analytics_convert;

				// Add a blank script tag so that this session is detected on the receipt
				$_SESSION['REZGO_CONVERSION_ANALYTICS'] .= '<script></script>';
				
			} else {
			
				if(isset($result->sca_required)) {

					$response = [
						'status' => 8,
						'message' => '3DS verification is needed to continue',
						'url' => (string) $result->sca_url,
						'post' => (string) $result->sca_post,
						'pass' => (string) $result->sca_pass,
						'direct' => (string) $result->sca_direct
					];
				
				} else {
			
					// this booking failed, send a status code back to the requesting page
					if($result->message == 'Availability Error') { //  || $result->message == 'Fatal Error'
						$response = [
							'status' => 2,
							'message' => $result->message
						];
					} elseif($result->message == 'Payment Declined' || $result->message == 'Invalid Card Checksum' || $result->message == 'Invalid Card Expiry') {
						$response = [
							'status' => 3,
							'message' => $result->message
						];
					} elseif($result->message == 'Account Error') {
						// hard system error, no commit requests are allowed if there is no valid payment method
						$response = [
							'status' => 5,
							'message' => $result->message
						];
					} elseif($result->message == 'Fatal Error' && $result->error == 'Expected total did not match actual total.') {
						$response = [
							'status' => 6,
							'message' => $result->message
						];
					} elseif($result->message == 'Booking contact details missing') {
						$response = [
							'status' => 7,
							'message' => $result->message
						];
					} else {
						$response = [
							'status' => 4
						];
					}
			
				}

				$logged = addslashes("RETURNED COMMIT RESPONSE");
				$logged_response = addslashes(json_encode($result, JSON_PRETTY_PRINT));
				$fe_response = addslashes(json_encode($response, JSON_PRETTY_PRINT));

				
				$site->log([
					'name' => 'commit_log',
					'cid' => $c, 
					'query' => $logged, 
					'return' => $logged_response, 
					'FE_response' => $fe_response, 
					'response' => '99.002',
					'widget' => REZGO_LITE_CONTAINER ?? 0,
					'wordpress' => REZGO_WORDPRESS ?? 0,
					'user_agent' => $_SERVER['HTTP_USER_AGENT'],
					'mobile' => $_SERVER['HTTP_SEC_CH_UA_MOBILE'],
					'platform' => $_SERVER['HTTP_SEC_CH_UA_PLATFORM'],
				]);
				
			}
		}
		$response = json_encode($response, JSON_PRETTY_PRINT);

		if (!REZGO_WORDPRESS) {
			$logged = addslashes("RETURNED COMMIT RESPONSE");
			$logged_response = addslashes(json_encode($result, JSON_PRETTY_PRINT));
			$GLOBALS['db']->query("insert into `xml_commit_log` (`date`, `time`, `ts`, `cid`, `query`, `return`, `response`) values ('".date("Y-m-d")."', '".date("H:i:s")."', '".strtotime('now')."', '".addslashes($c)."', '$logged', '$logged_response', '99.002')");
		}
    }

	if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest') {
		// ajax response if we requested this page correctly
		echo $response;		
	} else {
		// if, for some reason, the ajax form submit failed, then we want to handle the user anyway
		die ('Something went wrong during booking. Your booking may have still been completed.');
	}
?>