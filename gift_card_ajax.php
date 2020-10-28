<?php 
	// This script handles the booking requests made via ajax by book.php
	require('rezgo/include/page_header.php');

	// start a new instance of RezgoSite
	$site = new RezgoSite(secure);

	// Verify recaptcha V2
	if (REZGO_CAPTCHA_PRIV_KEY && isset($_POST['g-recaptcha-response'])) {

		$recaptcha_url = 'https://www.google.com/recaptcha/api/siteverify';
		$recaptcha_data = array(
			'secret' => REZGO_CAPTCHA_PRIV_KEY,
			'response' => $_POST["g-recaptcha-response"]
		);

		// Make and decode POST request:
		$options = array(
			'http' => array (
				'method' => 'POST',
				'content' => http_build_query($recaptcha_data)
			)
		);
		$context  = stream_context_create($options);
		$verify = file_get_contents($recaptcha_url, false, $context);
		$captcha_result = json_decode($verify); 

		if ($captcha_result->success == true) {

			if ($_POST['rezgoAction'] == 'addGiftCard') {

				// if honeypot field is filled
				if ( $_POST['rezgo_confirm_id'] ) {
					// This is a bot. Simulate purchase
					
					// randomly pick from array
					$random_card = FAKE_GIFT_CARDS[array_rand(FAKE_GIFT_CARDS)];

					session_start();
					$_SESSION["GIFT_CARD_KEY"] = $random_card;

					$result->response = 1;
					$result->card = $random_card;

					$json = json_encode((array)$result); 
					echo '|||' . $json;
					return;
				} 
				else {
					//proceed as usual
					$result = $site->sendGiftOrder($_POST);
				}

				if ($result->status == 'Card created') {
					session_start();

					$_SESSION["GIFT_CARD_KEY"] = $result->card;

					$result->response = 1;
				}
				else {
					// this booking failed, send a status code back to the requesting page
					if ($result->message == 'Availability Error' || $result->message == 'Fatal Error') 
					{
						$result->response = 2;
					} 
					else if (
					$result->message == 'Payment Declined' || $result->message == 'Invalid Card Checksum' || $result->message == 'Invalid Card Expiry') 
					{
						$result->response = 3;
					} 
					else if ($result->message == 'Account Error') 
					{
						// hard system error, no commit requests are allowed if there is no valid payment method
						$result->response = 5;
					} 
					else 
					{
						$result->response = 4;
					}
				}

				$json = json_encode((array)$result); 
				echo '|||' . $json;
			}
		}
		else {
			// fail recaptcha 
			$result->response = 6;
			$json = json_encode((array)$result); 
			echo '|||' . $json;
		}
	}
	else if (!REZGO_CAPTCHA_PRIV_KEY) {
		if ($_POST['rezgoAction'] == 'addGiftCard') {

				// if honeypot field is filled
				if ( $_POST['rezgo_confirm_id'] ) {
					// This is a bot. Simulate purchase
					
					// randomly pick from array
					$random_card = FAKE_GIFT_CARDS[array_rand(FAKE_GIFT_CARDS)];

					session_start();
					$_SESSION["GIFT_CARD_KEY"] = $random_card;

					$result->response = 1;
					$result->card = $random_card;

					$json = json_encode((array)$result); 
					echo '|||' . $json;
					return;
				} 
				else {
					//proceed as usual
					$result = $site->sendGiftOrder($_POST);
				}

				if ($result->status == 'Card created') {
					session_start();

					$_SESSION["GIFT_CARD_KEY"] = $result->card;

					$result->response = 1;
				}
				else {
					// this booking failed, send a status code back to the requesting page
					if ($result->message == 'Availability Error' || $result->message == 'Fatal Error') 
					{
						$result->response = 2;
					} 
					else if (
					$result->message == 'Payment Declined' || $result->message == 'Invalid Card Checksum' || $result->message == 'Invalid Card Expiry') 
					{
						$result->response = 3;
					} 
					else if ($result->message == 'Account Error') 
					{
						// hard system error, no commit requests are allowed if there is no valid payment method
						$result->response = 5;
					} 
					else 
					{
						$result->response = 4;
					}
				}

				$json = json_encode((array)$result); 
				echo '|||' . $json;
			}
	}

	if ($_POST['rezgoAction'] == 'getGiftCard') {
		$result = $site->getGiftCard($_POST['gcNum']);

		if (array_key_exists('card', $result)) {
			$result->card->status = 1;

			$result->card->number = $site->cardFormat($result->card->number);
		} 
		else {
			$result->card->status = 0;
		}

		echo '|||' . json_encode($result->card);
	}
?>