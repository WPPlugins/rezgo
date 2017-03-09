<?php $cart = $site->getCart(); ?>

<?php if (!$cart): ?>
  <div class="col-xs-12">
    <div id="rezgo-cart-list">
      <h4><i class="fa fa-shopping-cart"></i><span class="hidden-xs"> Your Order </span>
      <span>There are no items in your order.</span></h4>
    </div>
  </div>
<?php else: ?>
  <?php foreach ($cart as $order) {
    $site->readItem($order);

    $this_order_total += (float) $order->sub_total;
  } ?>

  <div class="col-xs-12">
    <div id="rezgo-cart-list">
      <h4>
        <i class="fa fa-shopping-cart"></i>
        <span class="hidden-xs"> Your Order </span>
        <span>
        <a href="<?php echo $site->base; ?>/order">
          <span><?php echo count($cart).' item'.((count($cart) == 1) ? '' : 's'); ?></span> 
          <span class="hidden-xs">in your order. </span>
          <span class="hidden-xs">Total: </span>
          <span><?php echo $site->formatCurrency($this_order_total); ?></span>
        </a>
        </span>
      </h4>
    </div>
  </div>
<?php endif; ?>
