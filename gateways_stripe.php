<?php
    
    // this script handles generating payment intent IDs based on the stripe secret key
    
    require('rezgo/include/page_header.php');
    $site = new RezgoSite();
    $company = $site->getCompanyDetails();
	$type = $_REQUEST['rezgoSource'];
	$type_id = $_REQUEST['type_id'];
	$client_secret_id = $_REQUEST['client_secret_id'];


    if ($_REQUEST['rezgoAction'] == 'stripe_create') {

        $res = $site->getPublicPayment($_REQUEST['amount'], 
							[
								'stripe_action' => 'create', 
								'source' => $type,
								'type_id' => $type_id,
								'CID' => REZGO_CID,
								'REZGO_XML' => REZGO_XML,
								'api_key' => REZGO_API_KEY,
								'origin' => REZGO_ORIGIN
							]
						);

		// save intent ID to verify_transactions table
		$site->saveTypeId($type_id, $type);

        echo json_encode($res);
    }

	// save client_secret to the verify_transactions table
    if ($_REQUEST['rezgoAction'] == 'save_client_secret_id') {
    
        $res = $site->saveClientSecretId($type_id, $type, $client_secret_id);

        echo json_encode($res);
    }

	// retrieve PI from verify_transactions table
    if ($_REQUEST['rezgoAction'] == 'get_client_secret_id') {
    
        $res = $site->getClientSecretId($type_id, $type);
        
        echo json_encode($res);
    }

	// clear data from verify_transactions table (expired, or other issues)
    if ($_REQUEST['rezgoAction'] == 'clear_data') {
		
        $res = $site->clearData($type_id, $type);
    }
	
	if ($_REQUEST['rezgoAction'] == 'verify_transaction') {
		$result = $site->verifyTransaction($type_id, $type);

			$site->log([
				'name' =>'verify_transactions_log',
				'cid' => $c, 
				'widget' => REZGO_LITE_CONTAINER ?? 0,
				'wordpress' => REZGO_WORDPRESS ?? 0,
				'res' => json_encode($result), 
				'cart' => $site->cart_token,
				'url' => $_SERVER['REQUEST_URI'],
				'referer' => $_SERVER['HTTP_REFERER'],
				'user_agent' => $_SERVER['HTTP_USER_AGENT'],
				'mobile' => $_SERVER['HTTP_SEC_CH_UA_MOBILE'],
				'platform' => $_SERVER['HTTP_SEC_CH_UA_PLATFORM'],
			]);
		
		if ($result) {
			echo json_encode($result);
		}
	}
    
    // update if gift card is applied/removed
    if ($_REQUEST['rezgoAction'] == 'stripe_update_total') {
    
        $payment_id = sanitize_text_field($_REQUEST['payment_id']) ?? '';
    
        $res = $site->getPublicPayment($amount, ['stripe_action' => 'update', 'payment_id' => $payment_id]);
        
        echo json_encode($res);
		
    }
    