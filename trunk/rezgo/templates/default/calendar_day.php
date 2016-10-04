<?php
	$company = $site->getCompanyDetails();

	if ($_REQUEST['option_num']) {
		$option_num = sanitize_text_field($_REQUEST['option_num']);

		$availability_title = '';	
	} 
  
  else {
		$option_num = 1;	

		$availability_title = '
      <div class="rezgo-date-options" style="display:none;">
        <span class="rezgo-calendar-avail">Availability&nbsp;for:</span> 
        <strong>'.date((string) $company->date_format, strtotime(sanitize_text_field($_REQUEST['date']))).'</strong>
      </div>
    ';	
	}
	
  $trs  = 't=com&q=';
  $trs .= sanitize_text_field($_REQUEST['com']);
  $trs .= '&d=';
  $trs .= sanitize_text_field($_REQUEST['date']);

	$options = $site->getTours($trs);
	
	if ($options) {
?>

  <?php echo $availability_title; ?>
  <div class="panel-group" id="rezgo-select-option-<?php echo $option_num; ?>">
  
  <?php if (count($options) != 1) { //  && $option_num != 1?>
  <span class="rezgo-choose-options">Choose one of the options below <i class="fa fa-angle-double-down"></i></span>
  <?php } ?>
  
  <?php 
		$sub_option = 'a';
    $count = 0;
    foreach($options as $option) {
	    $count++;
	    $site->readItem($option);	    
  ?>
  
  <div class="panel panel-default">
		<script>
      var fields_<?php echo $option_num.'_'.$sub_option; ?> = new Array();
			var required_num_<?php echo $option_num.'_'.$sub_option; ?> = 0;
			
      jQuery(document).ready(function($){
  			function isInt(n) {
  				 return n % 1 === 0;
  			} 

        // validate form data
        function check_<?php echo $option_num.'_'.$sub_option; ?>(e) {
          var err;
          var count_<?php echo $option_num.'_'.$sub_option; ?> = 0;
          var required_<?php echo $option_num.'_'.$sub_option; ?> = 0;
        
          for (v in fields_<?php echo $option_num.'_'.$sub_option; ?>) {
            // total number of spots
            count_<?php echo $option_num.'_'.$sub_option; ?> += $('#' + v).val() * 1;
            // has a required price point been used
            if (fields_<?php echo $option_num.'_'.$sub_option; ?>[v] && $('#' + v).val() >= 1) { 
              required_<?php echo $option_num.'_'.$sub_option; ?> = 1; 
            }
          }
        
          if (
            count_<?php echo $option_num.'_'.$sub_option; ?> == 0 || 
            !count_<?php echo $option_num.'_'.$sub_option; ?>
          ) {
            err = 'Please enter the number you would like to book.';
          } else if (required_num_<?php echo $option_num.'_'.$sub_option; ?> > 0 && required_<?php echo $option_num.'_'.$sub_option; ?> == 0) {
            err = 'At least one marked ( * ) price point is required to book.';
          } else if (!isInt(count_<?php echo $option_num.'_'.$sub_option; ?>)) {
  					err = 'Please enter a whole number. No decimal places allowed.';
  				} else if (count_<?php echo $option_num.'_'.$sub_option; ?> < <?php echo $option->per; ?>) {
            err = '<?php echo $option->per; ?> minimum required to book.';
          } else if (count_<?php echo $option_num.'_'.$sub_option; ?> > <?php echo $option->date->availability; ?>) {
            err = 'There is not enough availability to book ' + count_<?php echo $option_num.'_'.$sub_option; ?>;
          } else if (count_<?php echo $option_num.'_'.$sub_option; ?> > 150) {
            err = 'You can not book more than 150 spaces in a single booking.';
          }

  				/*
            NUM minimum required to book
            There is not enough availability to book NUM.
            You cannot book more than 150 in a single booking.
            At least NUM are required.
  				*/
        
          if (err) {
            $('#error_text_<?php echo $option_num.'_'.$sub_option; ?>').html(err);
            $('#error_text_<?php echo $option_num.'_'.$sub_option; ?>').slideDown().delay(2000).slideUp('slow'); //
            e.preventDefault();
            // alert(err);
            return false;
          }
        }
      
        $('#btn-add-to-order-<?php echo $count; ?>').on('click',function(e){
          check_<?php echo $option_num.'_'.$sub_option; ?>(e);
        });
      });
    </script>
  		
      <a 
      data-toggle="collapse" 
      data-parent="#rezgo-select-option-<?php echo $option_num.'_'.$sub_option; ?>" 
      data-target="#option_<?php echo $option_num.'_'.$sub_option; ?>" 
      class="panel-heading panel-title rezgo-panel-option-link">
        <div class="rezgo-panel-option"><?php echo utf8_decode($option->option); ?>&nbsp;</div>
      </a>

      <?php 
        if (
        (count($options) == 1 && $option_num == 1) || 
        sanitize_text_field($_REQUEST['id']) == (int) $option->uid
        ) {
          $panelClass = 'in';
        } 
        else {
          $panelClass = '';
        }
      ?>

			<div 
      id="option_<?php echo $option_num.'_'.$sub_option; ?>" 
      class="panel-collapse collapse <?php echo $panelClass; ?>">
      <div class="panel-body">
				<?php if ($option->date->availability != 0) { ?>
          <form 
          class="rezgo-order-form" 
          name="checkout_<?php echo $option_num.'_'.$sub_option; ?>" 
          id="checkout_<?php echo $option_num.'_'.$sub_option; ?>" 
          action="<?php echo $site->base; ?>/order">
            <input 
            type="hidden" 
            name="add[0][uid]" 
            value="<?php echo $option->uid; ?>" />

            <input 
            type="hidden" 
            name="add[0][date]" 
            value="<?php echo sanitize_text_field($_REQUEST['date']); ?>" />

  					<?php if (!$site->getCartState()) { ?>
              <input 
              type="hidden" 
              name="order" 
              value="clear" />
  					<?php } ?>      
          
  					<?php if ($_COOKIE['rezgo_promo']) { ?>
              <input 
              type="hidden" 
              name="promo" 
              value="<?php echo $_COOKIE['rezgo_promo']; ?>">
            <?php } ?>

            <?php if ($_COOKIE['rezgo_refid_val']) { ?>
              <input 
              type="hidden" 
              name="refid" 
              value="<?php echo $_COOKIE['rezgo_refid_val']; ?>">
            <?php } ?>
        
            <div class="row">
              <div class="col-xs-12">
              	<?php if (!$site->exists($option->date->hide_availability)) { ?>
                  <span class="rezgo-memo rezgo-availability">
                    <strong>Availability:</strong> 
                    <span><?php echo ($option->date->availability == 0 ? 'full' : (string) $option->date->availability); ?></span>
                    <br />
                  </span>  
                <?php } ?>
            
              	<?php if ($option->duration != '') { ?>
                  <span class="rezgo-memo rezgo-duration">
                    <strong>Duration:</strong> 
                    <span><?php echo (string) $option->duration;?></span>
                    <br />
                  </span>  
                <?php } ?>
            
              	<?php if ($option->time != '') { ?>
                  <span class="rezgo-memo rezgo-time">
                    <strong>Time:</strong> 
                    <span><?php echo (string) $option->time;?></span>
                    <br />
                  </span>  
                <?php } ?>
                    	
              	<?php $prices = $site->getTourPrices($option);	?>
            	
                <?php if ($site->getTourRequired() == 1) { ?>
                  <span class="rezgo-memo">
                    <span>At least one marked ( </span>
                    <em><i class="fa fa-asterisk"></i></em>
                    <span> ) price point is required.</span>
                  </span>
                <?php } ?>
              
                <?php if ($option->per > 1) { ?>
                  <span class="rezgo-memo">At least <?php echo $option->per; ?> are required to book.</span>
                <?php } ?>

              	<div class="clearfix">&nbsp;</div>
              
                <div 
                class="text-danger rezgo-option-error" 
                id="error_text_<?php echo $option_num.'_'.$sub_option; ?>" 
                style="display:none;">
                </div>
              
                <?php $total_required = 0; ?>

  							<?php foreach( $prices as $price ) { ?>
                  <script>fields_<?php echo $option_num.'_'.$sub_option; ?>['<?php echo $price->name; ?>_<?php echo $option_num.'_'.$sub_option; ?>'] = <?php echo (($price->required) ? 1 : 0); ?>;</script>
                            
                  <div class="form-group row">
                    <div class="col-md-3 col-xs-4 max-80">
                    	<input 
                      type="number" 
                      name="add[0][<?php echo $price->name; ?>_num]" 
                      value="<?php echo sanitize_text_field($_REQUEST[$price->name.'_num']); ?>" 
                      id="<?php echo $price->name; ?>_<?php echo $option_num.'_'.$sub_option; ?>" 
                      class="form-control input-sm" 
                      id="" 
                      placeholder="">
                    </div>

                    <label 
                    for="<?php echo $price->name; ?>_<?php echo $option_num.'_'.$sub_option; ?>" 
                    class="col-xs-8 control-label rezgo-label-margin rezgo-label-padding-left">
                    	<span>x&nbsp;</span>
                      <span><?php echo utf8_decode($price->label); ?></span>
                      <?php if ($price->required && $site->getTourRequired()) { ?>
                        <em>&nbsp;<i class="fa fa-asterisk"></i></em>
                      <?php } ?>
                    	<span class="rezgo-pax-price">
                        <span>(</span>
                        <?php if ($site->exists($price->base)) { ?>
                          <span class="discount"><?php echo $site->formatCurrency($price->base); ?></span>
                        <?php } ?>
                        <span><?php echo $site->formatCurrency($price->price); ?></span>
                        <span>)</span>
                      </span>
                    </label>
                  </div>
                             
                  <?php if ($price->required) {
                    $total_required++; 
                  } ?>
  							<?php } ?>

                <script>required_num_<?php echo $option_num.'_'.$sub_option; ?> = <?php echo $total_required; ?>;</script>
              </div>

              <div class="col-lg-8 col-md-9 col-xs-12 pull-right">
  	            <?php $cart = $site->getCartState(); ?>
              	<button 
                type="submit"
                id="btn-add-to-order-<?php echo $count; ?>"
                class="btn btn-block rezgo-btn-book btn-lg">
                  <?php echo (($cart) ? 'Add to Order' : 'Book Now'); ?>
                </button>
              </div>            
            </div>
          </form>        
        <?php } else { ?>
        
        	<div class="rezgo-order-unavailable"> Sorry, there is no availability left for this option</div>
        
        <?php } // end if ($option->date->availability != 0) ?>
        
      </div>
    </div>
  </div>

  <?php 
		$sub_option++; // increment sub option instead
		//$option_num++;
		} // end foreach($site->getTours)
		
	?>
  
  </div>
<?php
	} else {
    // no availability, hide this option
		// echo 'rezgo-option-hide';
		// echo $_REQUEST['date'];
	}
?>