
<!-- <div class="container-fluid">
	<?php if ($_COOKIE['rezgo_refid_val']) { ?>
		<div id="rezgo-refid"> RefID: <?php echo $_COOKIE['rezgo_refid_val']; ?> </div>
	<?php } ?>
</div> -->
<div class="container-fluid">

	<?php if($_COOKIE['rezgo_refid_val']) { ?>
		<div id="rezgo-refid">
			RefID: <?php echo $_COOKIE['rezgo_refid_val']; ?>
		</div>
	<?php } ?>

<?php if($_REQUEST['mode'] == 'page_book' || $_REQUEST['mode'] == 'gift_card' ) { 
 $company = $site->getCompanyDetails();
 
?>
		<div class="rezgo-content-row" id="rezgo-billing-footer">	
		      <div class="col-xs-4 col-sm-2">
		        <div id="rezgo-secure-seal">
		          <div id="verisign-seal"><script type="text/javascript" src="https://seal.verisign.com/getseal?host_name=rezgo.com&size=S&use_flash=NO&use_transparent=NO&lang=en"></script></div>
		          <div id="trustwave-seal"><script type="text/javascript" src="https://sealserver.trustwave.com/seal.js?style=invert"></script></div>
		        </div>
		      </div>
    
		    <?php  if ( (string) $company->gateway_id == 'rezgo') { ?>  
			<div class="col-xs-8 col-sm-4" id="rezgo-billing-address">
				<address>
				<strong><?php echo $company->company_name; ?></strong><br />
				<?php echo $company->address_1; ?> <?php echo $company->address_2; ?><br />
				<?php echo $company->city; ?>, <?php if($site->exists($company->state_prov)) { ?><?php echo $company->state_prov; ?>, <?php } ?><?php echo $site->countryName($company->country); ?><br />
				<?php echo $company->postal_code; ?><br />
				<?php if($site->exists($company->phone)) { ?>Phone: <?php echo $company->phone; ?><br /><?php } ?>
				Email: <a href="mailto:<?php echo $company->email; ?>"><?php echo $company->email; ?></a>
				<?php if($site->exists($company->tax_id)) { ?>
				<br />Tax ID: <?php echo $company->tax_id; ?>
				<?php } ?>
				</address>
			</div>

			<div class="col-xs-12 col-sm-6" id="rezgo-tmt-info">
		        <div id="tmt-logo">
		        <a href="https://www.trustmytravel.com/terms/" target="_blank" title="TMTProtects.Me"><img src="<?php echo $site->path; ?>/img/logos/tmt-logo.png" class="img-responsive" alt="TMTProtects.Me" /></a>
		        </div>
		        <div id="tmt-address-container">
		          <address>
		          This merchant uses Trust My Travel Ltd to protect and process credit card payments. All credit card payments placed through this website are protected by <a href="https://www.trustmytravel.com/terms/" target="_blank" title="TMTProtects.Me">TMTProtects.Me</a> <br />
		          <span id="tmt-address">
		          For payment questions, please contact: <br />
		          Tel: 44(0)1780 438828. <br />
		          The Cedars, Ryhall PE9 4HL, United Kingdom.
		          </span>
		          </address>
		        </div>
      		</div>
      	<?php } else { ?>
      <div class="col-xs-12 col-sm-10">&nbsp;</div>
      <?php } ?>

      <?php if ($_REQUEST['mode'] != 'modal' && !$_REQUEST['headless']) { ?>
		<div style="float:right;height:52px;margin:10px;display:table;">
			<div style="display:table-cell;vertical-align:bottom;">
				<div style="font-size:12px;">
					<a href="http://www.rezgo.com/features/online-booking/" title="Powering Tour and Activity Businesses Worldwide" style="color:#333;text-decoration:none;">
						<span style="display:inline-block;width:65px;text-indent:-9999px;margin-left:4px;background:url(<?php echo $site->path; ?>/img/rezgo-logo.svg) no-repeat; background-size:contain;">Rezgo</span>
					</a>
				</div>
			</div>
		</div>
	<?php } ?>


      	</div>	
<?php } ?>
</div>	

</body>

</html>