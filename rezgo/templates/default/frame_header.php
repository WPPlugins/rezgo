<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
<head>
  <meta http-equiv="Cache-control" content="no-cache" /> 
  <meta http-equiv="Pragma" content="no-cache" />
  <meta http-equiv="Content-Type" content="text/html; charset=UTF-8" />
  <meta name="format-detection" content="telephone=no" />
  <meta http-equiv="X-UA-Compatible" content="IE=edge">
  <link rel="canonical" href="<?=$_SERVER['HTTP_REFERER'];?>" />
  <title><?php echo sanitize_text_field($_REQUEST['page_title']); ?></title>
  <style>body { overflow:hidden; }</style>

  <?php
  rezgo_plugin_scripts_and_styles();
  wp_print_scripts();
  wp_print_styles();
  ?>

  <?php if ($site->exists($site->getStyles())) { ?>
    <style><?php echo $site->getStyles(); ?></style>
  <?php } ?>

  <base target="_<?php echo REZGO_FRAME_TARGET; ?>">
</head>

<body>
<?php if ($preview_mode) { ?>
  <div class="rezgo-preview-mode">
    <i class="fa fa-eye"></i>
    <span> you are in preview mode</span>
  </div>
<?php } ?>
