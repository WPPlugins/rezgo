<?php
function rezgo_iframe($args) {
  global $wp;

  // the pagename can hide under a couple different names
  if (isset($wp->query_vars['name']) && !empty($wp->query_vars['name'])) {
    $wp_current_page = $wp->query_vars['name'];
  } else {
    $wp_current_page = $wp->query_vars['pagename'];
  }

  // account for subdirectory installs
  if (REZGO_WP_DIR != $_SERVER['HTTP_HOST']) {
    $wp_current_page = str_replace($_SERVER['HTTP_HOST'].'/', '', REZGO_WP_DIR).'/'.$wp_current_page;
  }

  parse_str($wp->matched_query, $matched_query);

  foreach($matched_query as $k => $v) {
    $_REQUEST[$k] = urldecode($v);
  }

  if (empty($_REQUEST['mode'])){
    $_REQUEST['mode'] = 'index';
  }

  if ($args) {
    foreach($args as $k => $v) {
      if (!$_REQUEST[$k]) {
        $_REQUEST[$k] = $v;
      }
    }
  }
	
	// unset request refID if already stored in session
	if ($_REQUEST['refid'] === $_SESSION['rezgo_refid_val']){
		unset($_REQUEST['refid']);
	}
	
  // page slug override
  if (isset($_REQUEST['slug']) && !empty($_REQUEST['slug'])) {
    $wp_current_page = $_REQUEST['slug'];
  }

  // after parsing shortcode vars, catch rezgo_page and set mode if true
  // only override to details if mode is currently index
  if (isset($_REQUEST['rezgo_page']) && $_REQUEST['rezgo_page'] == 'tour_details' && $_REQUEST['mode'] == 'index') {
    $_REQUEST['mode'] = 'page_details';
  }

  if ($_REQUEST['rezgo_page'] != 'booking_complete_print') {
    $rezgo_content = rezgo_return_file('frame.php', array(
      'wp_current_page' => $wp_current_page
    ));
  }

  return $rezgo_content;
}
function rezgo_add_rewrite_rules($wp_rewrite) {
  $new_rules = array (
    // tour details page (general)
    '(.+?)/details/([0-9]+)/([^\/]+)/?$'
    => 'index.php?pagename=$matches[1]&com=$matches[2]&mode=page_details',

    // tour details page (date and option selected)
    '(.+?)/details/([0-9]+)/([^\/]+)/([0-9]+)/([^\/]+)/?$'
    => 'index.php?pagename=$matches[1]&com=$matches[2]&option=$matches[4]&date=$matches[5]&mode=page_details',

    '(.+?)/tag/([^\/]*)/?$'
    => 'index.php?pagename=$matches[1]&mode=index&tags=$matches[2]',

    '(.+?)/keyword/([^\/]*)/?$'
    => 'index.php?pagename=$matches[1]&mode=index&search_in=smart&search_for=$matches[2]',

    '(.+?)/supplier/([^\/]*)/?$'
    => 'index.php?pagename=$matches[1]&mode=index&cid=$matches[2]',

    '(.+?)/order/?$'
    => 'index.php?pagename=$matches[1]&mode=page_order',

    '(.+?)/book/?$'
    => 'index.php?pagename=$matches[1]&mode=page_book&sec=1',

    '(.+?)/complete/([^\/]*)/print/?$'
    => 'index.php?pagename=$matches[1]&mode=booking_complete_print&trans_num=$matches[2]',

    '(.+?)/complete/([^\/]*)/pdf/?$'
    => 'index.php?pagename=$matches[1]&mode=booking_complete_pdf&trans_num=$matches[2]',

    '(.+?)/complete/([^\/]*)/?$'
    => 'index.php?pagename=$matches[1]&mode=booking_complete&trans_num=$matches[2]',

    '(.+?)/voucher/([^\/]*)/?$'
    => 'index.php?pagename=$matches[1]&mode=booking_voucher&trans_num=$matches[2]',

    '(.+?)/tickets/([^\/]*)/?$'
    => 'index.php?pagename=$matches[1]&mode=booking_tickets&trans_num=$matches[2]',

    '(.+?)/terms/?$'
    => 'index.php?pagename=$matches[1]&mode=page_terms',

    '(.+?)/contact/?$'
    => 'index.php?pagename=$matches[1]&mode=page_contact',

    '(.+?)/about/?$'
    => 'index.php?pagename=$matches[1]&mode=page_about',

    '(.+?)/waiver/?$'
    => 'index.php?pagename=$matches[1]&mode=page_waiver'
  );

  $wp_rewrite->rules = $new_rules + $wp_rewrite->rules;
}
function rezgo_no_theme($template) {
  global $wp;

  parse_str($wp->matched_query, $matched_query);

  // no header and footer for printable receipt and terms popup
  if ($matched_query['mode'] == 'page_terms') {
    return dirname( __FILE__ ) . '/rezgo_blank_template.php'; 
  } else if ($matched_query['mode'] == 'booking_complete_print') {
    $_REQUEST['rezgo'] = 1;
    $_REQUEST['trans_num'] = $matched_query['trans_num'];
    return dirname( __FILE__ ) . '/booking_complete_print.php';
  } else if ($matched_query['mode'] == 'booking_voucher') {
    $_REQUEST['rezgo'] = 1;
    $_REQUEST['mode'] = 'booking_voucher';
    $_REQUEST['trans_num'] = $matched_query['trans_num'];
    return dirname( __FILE__ ) . '/booking_voucher.php';
  } else if ($matched_query['mode'] == 'booking_tickets') {
    $_REQUEST['rezgo'] = 1;
    $_REQUEST['mode'] = 'booking_tickets';
    $_REQUEST['trans_num'] = $matched_query['trans_num'];
    return dirname( __FILE__ ) . '/booking_tickets.php';
  } else {
    return $template;
  }
}
function rezgo_page_title( $title, $sep = '-' ) {
	global $site, $wp;
	
	parse_str($wp->matched_query, $matched_query);
	
	foreach($matched_query as $k => $v) {
		$_REQUEST[$k] = urldecode($v);
	}	
	
	$site = new RezgoSite($_REQUEST['sec']);
	$item = $site->getTours('t=com&q='.$_REQUEST['com'].'&f[uid]='.$_REQUEST['option'].'&d='.$_REQUEST['date'].'&limit=1', 0);
	
	if ($_REQUEST['tags']) {
		$title = 'Tours tagged with &quot;'.$_REQUEST['tags'].'&quot;';
	} elseif ($_REQUEST['mode'] == 'page_details' && $item->item) { 
		if ($item->seo->seo_title != '') {
			$title = $item->seo->seo_title;
		} else {
			$title = $item->item;
		}
	} elseif ($_REQUEST['mode'] == 'page_order') { 
		$title = get_the_title() . ' ' . $sep . ' Order';
	} elseif ($_REQUEST['mode'] == 'page_book') { 
		$title = get_the_title() . ' ' . $sep . ' Book';
	} else {
		$title = get_the_title();
	}
	
	return $title;
}

/*------------------------------------------------------------------------
	These functions are for preserving the custom templates during an update
	------------------------------------------------------------------------*/

$_REQUEST['upgrade_id'] = rand(1,100).rand(1,100);	

function rezgo_upgrade_copy($source, $dest) {

	// check for symlinks
	if (is_link($source)) return symlink(readlink($source), $dest);
	// simple copy for a file
	if (is_file($source)) return copy($source, $dest);
	// make destination directory
	if (!is_dir($dest)) mkdir($dest);
		
	// loop through the folder
	$dir = dir($source);
	while (false !== $entry = $dir->read()) {
		// skip pointers
		if ($entry == '.' || $entry == '..') { continue; }
		// recurse
		rezgo_upgrade_copy("$source/$entry", "$dest/$entry");
	}
	
	// clean up
	$dir->close();
	return true;
}

function rezgo_upgrade_rm($dir) {
	foreach(glob($dir . '/*') as $file) {
		if(is_dir($file))
			rezgo_upgrade_rm($file);
		else
			unlink($file);
	}
	rmdir($dir);
}

// (strpos($entry, '.') === FALSE)

function rezgo_upgrade_backup() {
	
	// make the core backup dir so we can copy directories into it
	mkdir(sys_get_temp_dir().'/rezgo-wp-'.$_REQUEST['upgrade_id']);
	
	$dir = dir(dirname(__FILE__).'/rezgo/templates/');
	
	while (false !== $entry = $dir->read()) {
		if ((strpos($entry, '.') === FALSE) || $entry == 'default') continue;
		$from = dirname(__FILE__).'/rezgo/templates/'.$entry;
		$to = sys_get_temp_dir().'/rezgo-wp-'.$_REQUEST['upgrade_id'].'/'.$entry;
		rezgo_upgrade_copy($from, $to);
	}
}

function rezgo_upgrade_restore() {

	$dir = dir(sys_get_temp_dir().'/rezgo-wp-'.$_REQUEST['upgrade_id']);
	
	while (false !== $entry = $dir->read()) {
		if (strpos($entry, '.') === FALSE) continue;
		$from = sys_get_temp_dir().'/rezgo-wp-'.$_REQUEST['upgrade_id'].'/'.$entry;
		$to = dirname(__FILE__).'/rezgo/templates/'.$entry;
		rezgo_upgrade_copy($from, $to);
	}
	
	// remove the upgrade temp directory
	rezgo_upgrade_rm(sys_get_temp_dir().'/rezgo-wp-'.$_REQUEST['upgrade_id']);
}

// preserve custom template directories during an update
add_filter('upgrader_pre_install', 'rezgo_upgrade_backup', 10, 2);
add_filter('upgrader_post_install', 'rezgo_upgrade_restore', 10, 2);
// return pages without WP theme template
add_filter('template_include', 'rezgo_no_theme'); 
// overwrite page title with values from Rezgo
add_filter('pre_get_document_title', 'rezgo_page_title', 999);