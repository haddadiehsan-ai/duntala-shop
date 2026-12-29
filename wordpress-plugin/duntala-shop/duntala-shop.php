<?php
/**
 * Plugin Name: Duntala Shop
 * Description: Serves the Duntala coffee shop page at /duntala-shop/ and connects it to WordPress for prices, shipping and orders. Admin is inside wp-admin (menu "دون طلا").
 * Version: 1.0.0
 * Author: Duntala
 * Requires at least: 6.0
 * Requires PHP: 7.4
 * Text Domain: duntala-shop
 */

if (!defined('ABSPATH')) exit;

define('DUNTALA_SHOP_VERSION', '1.0.0');
define('DUNTALA_SHOP_DIR', plugin_dir_path(__FILE__));
define('DUNTALA_SHOP_URL', plugin_dir_url(__FILE__));
define('DUNTALA_OPTION', 'duntala_settings');
define('DUNTALA_ORDER_TYPE', 'duntala_order');

/** Image files used by shop/duntala-shop.html (relative names in the HTML). */
function duntala_assets() {
  return array(
    'duntala-logo.png',
    'duntala-collection.jpg',
    'happiness.jpg',
    'harmony.jpg',
    'red-hulk.jpg',
    'lover.jpg',
    'batman.jpg',
    'silos.jpg',
    'silo-bg.jpg',
    'instant-gold-india.jpg',
    'instant-gold-colombia.jpg',
    'instant-classic-ethiopia.jpg',
    'instant-classic-india.jpg',
  );
}

function duntala_blends() {
  return array(
    'arabica-70-robusta-30' => 'Happiness',
    'arabica-50-robusta-50' => 'Harmony',
    'arabica-30-robusta-70' => 'Red Hulk',
    'lover-100-arabica' => 'Lover',
    'batman-100-robusta' => 'Batman',
  );
}

function duntala_beans() {
  return array(
    'Ethiopia' => array('name' => 'اتیوپی', 'sub' => 'عربیکا · رست روشن'),
    'Colombia' => array('name' => 'کلمبیا', 'sub' => 'عربیکا · رست متوسط'),
    'Brazil' => array('name' => 'برزیل', 'sub' => 'عربیکا · رست متوسط'),
    'Guatemala' => array('name' => 'گواتمالا', 'sub' => 'عربیکا · رست تیره'),
    'Kenya' => array('name' => 'کنیا', 'sub' => 'عربیکا · رست روشن'),
    'Vietnam' => array('name' => 'ویتنام', 'sub' => 'روبوستا · رست متوسط'),
    'India' => array('name' => 'هند', 'sub' => 'روبوستا · رست تیره'),
    'Uganda' => array('name' => 'اوگاندا', 'sub' => 'روبوستا · رست متوسط'),
    'Indonesia' => array('name' => 'اندونزی', 'sub' => 'عربیکا · رست تیره'),
    'Costa Rica' => array('name' => 'کاستاریکا', 'sub' => 'عربیکا · رست روشن'),
  );
}

function duntala_limits() {
  return array(
    'blendPrice' => array(500000, 50000000),
    'blendOld' => array(0, 100000000),
    'beanPrice' => array(500000, 50000000),
    'shipping' => array(0, 5000000),
    'freeFrom' => array(0, 200000000),
  );
}

function duntala_default_settings() {
  return array(
    'blends' => array(
      'arabica-70-robusta-30' => array('pricePerKg' => 3500000, 'oldPricePerKg' => 4550000),
      'arabica-50-robusta-50' => array('pricePerKg' => 3220000, 'oldPricePerKg' => 4180000),
      'arabica-30-robusta-70' => array('pricePerKg' => 2940000, 'oldPricePerKg' => 3820000),
      'lover-100-arabica' => array('pricePerKg' => 4200000, 'oldPricePerKg' => 5460000),
      'batman-100-robusta' => array('pricePerKg' => 2800000, 'oldPricePerKg' => 3640000),
    ),
    'beans' => array(
      'Ethiopia' => 6000000,
      'Colombia' => 5600000,
      'Brazil' => 5300000,
      'Guatemala' => 4200000,
      'Kenya' => 4200000,
      'Vietnam' => 3600000,
      'India' => 3200000,
      'Uganda' => 3000000,
      'Indonesia' => 5000000,
      'Costa Rica' => 5400000,
    ),
    'shipping' => 150000,
    'freeShippingFrom' => 10000000,
  );
}

function duntala_clamp_int($value, $min, $max, $fallback) {
  if (!is_numeric($value)) return $fallback;
  $n = (float) $value;
  if (!is_finite($n)) return $fallback;
  $n = (int) round($n);
  if ($n < $min) $n = $min;
  if ($n > $max) $n = $max;
  return $n;
}

/** Clamp and fill settings. Same limits as the shop page. */
function duntala_normalize_settings($raw) {
  $defaults = duntala_default_settings();
  $limits = duntala_limits();
  $out = $defaults;
  if (!is_array($raw)) $raw = array();

  if (isset($raw['blends']) && is_array($raw['blends'])) {
    foreach ($defaults['blends'] as $slug => $def) {
      if (!isset($raw['blends'][$slug]) || !is_array($raw['blends'][$slug])) continue;
      $item = $raw['blends'][$slug];
      $price = duntala_clamp_int(isset($item['pricePerKg']) ? $item['pricePerKg'] : null, $limits['blendPrice'][0], $limits['blendPrice'][1], $def['pricePerKg']);
      $old = duntala_clamp_int(isset($item['oldPricePerKg']) ? $item['oldPricePerKg'] : null, $limits['blendOld'][0], $limits['blendOld'][1], $def['oldPricePerKg']);
      if ($old > 0 && $old < $price) $old = $price;
      $out['blends'][$slug] = array('pricePerKg' => $price, 'oldPricePerKg' => $old);
    }
  }

  if (isset($raw['beans']) && is_array($raw['beans'])) {
    foreach ($defaults['beans'] as $origin => $def) {
      if (!isset($raw['beans'][$origin])) continue;
      $out['beans'][$origin] = duntala_clamp_int($raw['beans'][$origin], $limits['beanPrice'][0], $limits['beanPrice'][1], $def);
    }
  }

  $out['shipping'] = duntala_clamp_int(isset($raw['shipping']) ? $raw['shipping'] : null, $limits['shipping'][0], $limits['shipping'][1], $defaults['shipping']);
  $out['freeShippingFrom'] = duntala_clamp_int(isset($raw['freeShippingFrom']) ? $raw['freeShippingFrom'] : null, $limits['freeFrom'][0], $limits['freeFrom'][1], $defaults['freeShippingFrom']);
  return $out;
}

function duntala_get_settings() {
  $saved = get_option(DUNTALA_OPTION, array());
  return duntala_normalize_settings($saved);
}

/** Turn Persian and Arabic digits into Latin digits. */
function duntala_en_digits($value) {
  return strtr((string) $value, array(
    '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4',
    '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
    '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4',
    '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
  ));
}

/** Strip Persian/Arabic digits, separators and spaces, then read a whole number. */
function duntala_parse_number($value) {
  if (is_int($value)) return $value;
  $text = is_scalar($value) ? (string) $value : '';
  $text = strtr(duntala_en_digits($text), array(
    '٬' => '', '،' => '', ',' => '', ' ' => '', "\t" => '', "\n" => '', "\r" => '',
  ));
  if (!preg_match('/^\d+$/', $text)) return null;
  $n = (float) $text;
  if ($n > PHP_INT_MAX) return null;
  return (int) $text;
}

/** Persian calendar date + time, with Persian digits. */
function duntala_jalali_from_gregorian($gy, $gm, $gd) {
  $g_d_m = array(0, 31, 59, 90, 120, 151, 181, 212, 243, 273, 304, 334);
  $gy2 = ($gm > 2) ? ($gy + 1) : $gy;
  $days = 355666 + (365 * $gy) + intdiv($gy2 + 3, 4) - intdiv($gy2 + 99, 100) + intdiv($gy2 + 399, 400) + $gd + $g_d_m[$gm - 1];
  $jy = -1595 + (33 * intdiv($days, 12053));
  $days %= 12053;
  $jy += 4 * intdiv($days, 1461);
  $days %= 1461;
  if ($days > 365) {
    $jy += intdiv($days - 1, 365);
    $days = ($days - 1) % 365;
  }
  if ($days < 186) {
    $jm = 1 + intdiv($days, 31);
    $jd = 1 + ($days % 31);
  } else {
    $jm = 7 + intdiv($days - 186, 30);
    $jd = 1 + (($days - 186) % 30);
  }
  return array($jy, $jm, $jd);
}

function duntala_fa_digits($value) {
  return strtr((string) $value, array(
    '0' => '۰', '1' => '۱', '2' => '۲', '3' => '۳', '4' => '۴',
    '5' => '۵', '6' => '۶', '7' => '۷', '8' => '۸', '9' => '۹',
  ));
}

function duntala_jalali_year($timestamp) {
  $gy = (int) gmdate('Y', $timestamp);
  $gm = (int) gmdate('n', $timestamp);
  $gd = (int) gmdate('j', $timestamp);
  $j = duntala_jalali_from_gregorian($gy, $gm, $gd);
  return $j[0];
}

function duntala_jalali_date($timestamp) {
  $months = array('', 'فروردین', 'اردیبهشت', 'خرداد', 'تیر', 'مرداد', 'شهریور', 'مهر', 'آبان', 'آذر', 'دی', 'بهمن', 'اسفند');
  $gy = (int) gmdate('Y', $timestamp);
  $gm = (int) gmdate('n', $timestamp);
  $gd = (int) gmdate('j', $timestamp);
  $j = duntala_jalali_from_gregorian($gy, $gm, $gd);
  return duntala_fa_digits($j[2]) . ' ' . $months[$j[1]] . ' ' . duntala_fa_digits($j[0]);
}

function duntala_fa_time($timestamp) {
  $h = (int) gmdate('G', $timestamp);
  $i = (int) gmdate('i', $timestamp);
  return duntala_fa_digits(sprintf('%02d:%02d', $h, $i));
}

/* -------------------------------------------------------------------------
 * Page: /duntala-shop/
 * ---------------------------------------------------------------------- */

function duntala_register_rewrite() {
  add_rewrite_rule('^duntala-shop/?$', 'index.php?duntala_shop=1', 'top');
}
add_action('init', 'duntala_register_rewrite');

add_filter('query_vars', function ($vars) {
  $vars[] = 'duntala_shop';
  return $vars;
});

register_activation_hook(__FILE__, function () {
  duntala_register_rewrite();
  flush_rewrite_rules();
});
register_deactivation_hook(__FILE__, function () {
  flush_rewrite_rules();
});
add_action('init', function () {
  if (get_option('duntala_rewrite_version') !== DUNTALA_SHOP_VERSION) {
    flush_rewrite_rules(false);
    update_option('duntala_rewrite_version', DUNTALA_SHOP_VERSION);
  }
}, 99);

/** Public settings for the page script (no secrets). */
function duntala_public_settings($settings) {
  return array(
    'blends' => $settings['blends'],
    'beans' => $settings['beans'],
    'shipping' => $settings['shipping'],
    'freeShippingFrom' => $settings['freeShippingFrom'],
  );
}

add_action('template_redirect', function () {
  if (!get_query_var('duntala_shop')) {
    // Fallback for plain permalinks or hosts that ignore rewrite rules.
    $path = trim((string) parse_url(isset($_SERVER['REQUEST_URI']) ? $_SERVER['REQUEST_URI'] : '', PHP_URL_PATH), '/');
    $home = trim((string) parse_url(home_url('/'), PHP_URL_PATH), '/');
    $relative = ($home !== '' && strpos($path, $home) === 0) ? trim(substr($path, strlen($home)), '/') : $path;
    if ($relative !== 'duntala-shop') return;
  }
  duntala_render_shop();
}, 0);

function duntala_render_shop() {
  $file = DUNTALA_SHOP_DIR . 'shop/duntala-shop.html';
  if (!is_readable($file)) {
    wp_die('صفحه فروشگاه پیدا نشد. فایل shop/duntala-shop.html را دوباره بارگذاری کنید.', 'خطای دون طلا', array('response' => 500));
  }
  $html = file_get_contents($file);

  // Point relative image names to the plugin assets folder.
  $search = array();
  $replace = array();
  foreach (duntala_assets() as $asset) {
    $search[] = '"' . $asset . '"';
    $replace[] = '"' . esc_url(DUNTALA_SHOP_URL . 'assets/' . $asset) . '"';
  }
  $html = str_replace($search, $replace, $html);

  // Settings are printed by the server, so visitors never read a stale or edited copy.
  $config = array(
    'restUrl' => esc_url_raw(rest_url('duntala/v1/')),
    'adminUrl' => admin_url('admin.php?page=duntala-shop'),
    'settings' => duntala_public_settings(duntala_get_settings()),
  );
  $script = '<script>window.DUNTALA_WP = ' . wp_json_encode($config, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) . ';</script>' . "\n";
  $html = str_replace('</head>', $script . '</head>', $html);

  status_header(200);
  nocache_headers();
  header('Content-Type: text/html; charset=utf-8');
  header('X-Content-Type-Options: nosniff');
  header('X-Frame-Options: SAMEORIGIN');
  header('Referrer-Policy: strict-origin-when-cross-origin');
  header("Content-Security-Policy: default-src 'self'; script-src 'self' 'unsafe-inline'; style-src 'self' 'unsafe-inline' https://fonts.googleapis.com; font-src 'self' https://fonts.gstatic.com; img-src 'self' data:; media-src 'self' blob:; connect-src 'self'; object-src 'none'; base-uri 'self'; form-action 'self'");
  echo $html;
  exit;
}

/* -------------------------------------------------------------------------
 * REST API: settings (read) and orders (create)
 * ---------------------------------------------------------------------- */

add_action('rest_api_init', function () {
  register_rest_route('duntala/v1', '/settings', array(
    'methods' => 'GET',
    'callback' => function () {
      return rest_ensure_response(array('ok' => true, 'settings' => duntala_public_settings(duntala_get_settings())));
    },
    'permission_callback' => '__return_true',
  ));

  register_rest_route('duntala/v1', '/orders', array(
    'methods' => 'POST',
    'callback' => 'duntala_rest_create_order',
    'permission_callback' => '__return_true',
  ));
});

function duntala_rest_error($code, $message, $status) {
  return new WP_Error($code, $message, array('status' => $status));
}

function duntala_rest_create_order($request) {
  $settings = duntala_get_settings();
  $params = $request->get_json_params();
  if (!is_array($params)) $params = array();

  // Simple limit: 15 orders per IP per hour.
  $ip = isset($_SERVER['REMOTE_ADDR']) ? (string) $_SERVER['REMOTE_ADDR'] : 'unknown';
  $rate_key = 'duntala_order_rate_' . md5($ip);
  $rate_count = (int) get_transient($rate_key);
  if ($rate_count >= 15) {
    return duntala_rest_error('duntala_rate_limit', 'تعداد سفارش‌های شما زیاد بود. کمی بعد دوباره تلاش کنید.', 429);
  }

  $raw_customer = isset($params['customer']) && is_array($params['customer']) ? $params['customer'] : array();
  $name = sanitize_text_field(isset($raw_customer['name']) ? (string) $raw_customer['name'] : '');
  $name = trim(preg_replace('/\s+/u', ' ', $name));
  $mobile = preg_replace('/\D/', '', duntala_en_digits(isset($raw_customer['mobile']) ? (string) $raw_customer['mobile'] : ''));
  if (strpos($mobile, '0098') === 0) $mobile = '0' . substr($mobile, 4);
  elseif (strpos($mobile, '98') === 0 && strlen($mobile) === 12) $mobile = '0' . substr($mobile, 2);
  $address = sanitize_textarea_field(isset($raw_customer['address']) ? (string) $raw_customer['address'] : '');
  $address = trim(preg_replace('/\s+/u', ' ', $address));
  $postal = preg_replace('/\D/', '', duntala_en_digits(isset($raw_customer['postal']) ? (string) $raw_customer['postal'] : ''));
  $note = sanitize_text_field(isset($raw_customer['note']) ? (string) $raw_customer['note'] : '');
  $note = trim(preg_replace('/\s+/u', ' ', $note));

  if (mb_strlen($name) < 2 || mb_strlen($name) > 80) return duntala_rest_error('duntala_name', 'نام را درست وارد کنید.', 400);
  if (!preg_match('/^09\d{9}$/', $mobile)) return duntala_rest_error('duntala_mobile', 'شماره موبایل را درست وارد کنید. مثل ۰۹۱۲۳۴۵۶۷۸۹', 400);
  if (mb_strlen($address) < 10 || mb_strlen($address) > 400) return duntala_rest_error('duntala_address', 'نشانی را کامل وارد کنید.', 400);
  if ($postal !== '' && strlen($postal) !== 10) return duntala_rest_error('duntala_postal', 'کد پستی باید ۱۰ رقم باشد.', 400);
  if (mb_strlen($note) > 200) return duntala_rest_error('duntala_note', 'توضیح سفارش حداکثر ۲۰۰ حرف باشد.', 400);

  $raw_items = isset($params['items']) && is_array($params['items']) ? $params['items'] : array();
  if (count($raw_items) < 1 || count($raw_items) > 50) return duntala_rest_error('duntala_items', 'سبد خرید خالی است یا تعداد اقلام آن زیاد است.', 400);

  $blends = duntala_blends();
  $bean_prices = array_values($settings['beans']);
  $min_per_kg = $bean_prices ? min($bean_prices) : 3000000;
  $max_per_kg = $bean_prices ? max($bean_prices) : 6000000;
  $grinds = array('دانه کامل', 'اسپرسو', 'موکاپات', 'ترک');
  $weights = array(250, 500, 1000);

  $items = array();
  $total = 0;
  foreach ($raw_items as $raw) {
    if (!is_array($raw)) return duntala_rest_error('duntala_item', 'یکی از اقلام سبد خرید درست نیست.', 400);
    $slug = isset($raw['slug']) ? strtolower(trim((string) $raw['slug'])) : '';
    if ($slug !== '') {
      if (!isset($blends[$slug])) return duntala_rest_error('duntala_item', 'یکی از محصولات سبد خرید پیدا نشد.', 400);
      $grams = duntala_parse_number(isset($raw['grams']) ? $raw['grams'] : null);
      if (!in_array($grams, $weights, true)) return duntala_rest_error('duntala_item', 'وزن محصول باید ۲۵۰، ۵۰۰ یا ۱۰۰۰ گرم باشد.', 400);
      $qty = duntala_parse_number(isset($raw['qty']) ? $raw['qty'] : 1);
      if ($qty === null || $qty < 1 || $qty > 20) return duntala_rest_error('duntala_item', 'تعداد محصول باید بین ۱ و ۲۰ باشد.', 400);
      $grind = isset($raw['grind']) ? (string) $raw['grind'] : '';
      if (!in_array($grind, $grinds, true)) $grind = $grinds[0];
      $blend = $settings['blends'][$slug];
      $unit = (int) round(($blend['pricePerKg'] * $grams) / 1000);
      $price = $unit * $qty;
      $items[] = array(
        'slug' => $slug,
        'name' => 'قهوه میکس ' . $blends[$slug],
        'grind' => $grind,
        'grams' => $grams,
        'qty' => $qty,
        'price' => $price,
      );
      $total += $price;
      continue;
    }

    // God Mode bucket: price is clamped between the cheapest and the most expensive bean.
    if (empty($raw['bucket'])) return duntala_rest_error('duntala_item', 'یکی از اقلام سبد خرید درست نیست.', 400);
    $grams = duntala_parse_number(isset($raw['grams']) ? $raw['grams'] : null);
    if ($grams === null || $grams < 1 || $grams > 5000) return duntala_rest_error('duntala_item', 'وزن سطل باید بین ۱ و ۵۰۰۰ گرم باشد.', 400);
    $price = duntala_parse_number(isset($raw['price']) ? $raw['price'] : null);
    if ($price === null) return duntala_rest_error('duntala_item', 'قیمت سطل درست نیست.', 400);
    $min = (int) round(($grams / 1000) * $min_per_kg);
    $max = (int) round(($grams / 1000) * $max_per_kg);
    $price = max($min, min($max, $price));
    $items[] = array(
      'slug' => null,
      'name' => 'انتخاب شما (God Mode)',
      'grind' => '',
      'grams' => $grams,
      'qty' => 1,
      'price' => $price,
    );
    $total += $price;
  }

  $shipping = ($total >= $settings['freeShippingFrom']) ? 0 : (int) $settings['shipping'];
  $grand = $total + $shipping;

  $now = time();
  $customer = array(
    'name' => $name,
    'mobile' => $mobile,
    'address' => $address,
    'postal' => $postal,
    'note' => $note,
  );

  $order = array(
    'number' => '',
    'date' => duntala_jalali_date($now),
    'time' => duntala_fa_time($now),
    'at' => gmdate('c', $now),
    'customer' => $customer,
    'items' => $items,
    'total' => $total,
    'shipping' => $shipping,
    'grand' => $grand,
  );

  $post_id = wp_insert_post(array(
    'post_type' => DUNTALA_ORDER_TYPE,
    'post_status' => 'private',
    'post_title' => 'Duntala order',
    'post_content' => '',
  ), true);
  if (is_wp_error($post_id) || !$post_id) {
    return duntala_rest_error('duntala_save', 'سفارش ذخیره نشد. دوباره تلاش کنید.', 500);
  }
  $order['number'] = 'DT-' . duntala_jalali_year($now) . '-' . str_pad((string) $post_id, 4, '0', STR_PAD_LEFT);
  // Write the number and private status directly so a guest request cannot change the status.
  global $wpdb;
  $wpdb->update($wpdb->posts, array('post_title' => $order['number'], 'post_status' => 'private'), array('ID' => $post_id));
  clean_post_cache($post_id);
  update_post_meta($post_id, '_duntala_order', $order);
  update_post_meta($post_id, '_duntala_order_number', $order['number']);

  set_transient($rate_key, $rate_count + 1, HOUR_IN_SECONDS);

  return rest_ensure_response(array('ok' => true, 'order' => $order));
}

/* -------------------------------------------------------------------------
 * Orders storage
 * ---------------------------------------------------------------------- */

add_action('init', function () {
  register_post_type(DUNTALA_ORDER_TYPE, array(
    'labels' => array('name' => 'سفارش‌های دون طلا'),
    'public' => false,
    'show_ui' => false,
    'show_in_rest' => false,
    'supports' => array('title'),
    'capability_type' => 'post',
    'map_meta_cap' => true,
    'rewrite' => false,
    'query_var' => false,
  ));
});

/* -------------------------------------------------------------------------
 * Admin page: wp-admin > دون طلا
 * ---------------------------------------------------------------------- */

add_action('admin_menu', function () {
  add_menu_page('دون طلا', 'دون طلا', 'manage_options', 'duntala-shop', 'duntala_admin_page', 'dashicons-store', 58);
});

function duntala_admin_notice_set($type, $message) {
  set_transient('duntala_admin_notice_' . get_current_user_id(), array('type' => $type, 'message' => $message), 60);
}

function duntala_admin_notice_take() {
  $key = 'duntala_admin_notice_' . get_current_user_id();
  $notice = get_transient($key);
  if ($notice) delete_transient($key);
  return $notice;
}

add_action('admin_post_duntala_save', 'duntala_admin_save');
function duntala_admin_save() {
  if (!current_user_can('manage_options')) wp_die('دسترسی ندارید.', 'خطا', array('response' => 403));
  check_admin_referer('duntala_admin', 'duntala_nonce');

  $limits = duntala_limits();
  $current = duntala_get_settings();
  $next = $current;

  $posted = isset($_POST['duntala_blends']) && is_array($_POST['duntala_blends']) ? wp_unslash($_POST['duntala_blends']) : array();
  foreach (duntala_blends() as $slug => $label) {
    $price = duntala_parse_number(isset($posted[$slug]['pricePerKg']) ? $posted[$slug]['pricePerKg'] : null);
    $old = duntala_parse_number(isset($posted[$slug]['oldPricePerKg']) ? $posted[$slug]['oldPricePerKg'] : null);
    if ($price === null || $price < $limits['blendPrice'][0] || $price > $limits['blendPrice'][1]) {
      duntala_admin_notice_set('error', 'قیمت هر کیلو ' . $label . ' باید بین ۵۰۰٬۰۰۰ و ۵۰٬۰۰۰٬۰۰۰ تومان باشد.');
      wp_safe_redirect(admin_url('admin.php?page=duntala-shop&tab=products'));
      exit;
    }
    if ($old === null || $old < $limits['blendOld'][0] || $old > $limits['blendOld'][1]) {
      duntala_admin_notice_set('error', 'قیمت قبل از تخفیف ' . $label . ' باید بین ۰ و ۱۰۰٬۰۰۰٬۰۰۰ تومان باشد.');
      wp_safe_redirect(admin_url('admin.php?page=duntala-shop&tab=products'));
      exit;
    }
    if ($old > 0 && $old < $price) {
      duntala_admin_notice_set('error', 'قیمت قبل از تخفیف ' . $label . ' نباید کمتر از قیمت فعلی باشد. برای حذف تخفیف، همان قیمت فعلی را وارد کنید.');
      wp_safe_redirect(admin_url('admin.php?page=duntala-shop&tab=products'));
      exit;
    }
    $next['blends'][$slug] = array('pricePerKg' => $price, 'oldPricePerKg' => $old);
  }

  $posted_beans = isset($_POST['duntala_beans']) && is_array($_POST['duntala_beans']) ? wp_unslash($_POST['duntala_beans']) : array();
  foreach (duntala_beans() as $origin => $bean) {
    $price = duntala_parse_number(isset($posted_beans[$origin]) ? $posted_beans[$origin] : null);
    if ($price === null || $price < $limits['beanPrice'][0] || $price > $limits['beanPrice'][1]) {
      duntala_admin_notice_set('error', 'قیمت هر کیلو ' . $bean['name'] . ' باید بین ۵۰۰٬۰۰۰ و ۵۰٬۰۰۰٬۰۰۰ تومان باشد.');
      wp_safe_redirect(admin_url('admin.php?page=duntala-shop&tab=beans'));
      exit;
    }
    $next['beans'][$origin] = $price;
  }

  $shipping = duntala_parse_number(isset($_POST['duntala_shipping']) ? $_POST['duntala_shipping'] : null);
  if ($shipping === null || $shipping < $limits['shipping'][0] || $shipping > $limits['shipping'][1]) {
    duntala_admin_notice_set('error', 'هزینه ارسال باید بین ۰ و ۵٬۰۰۰٬۰۰۰ تومان باشد.');
    wp_safe_redirect(admin_url('admin.php?page=duntala-shop&tab=shipping'));
    exit;
  }
  $free_from = duntala_parse_number(isset($_POST['duntala_free_from']) ? $_POST['duntala_free_from'] : null);
  if ($free_from === null || $free_from < $limits['freeFrom'][0] || $free_from > $limits['freeFrom'][1]) {
    duntala_admin_notice_set('error', 'حداقل خرید برای ارسال رایگان باید بین ۰ و ۲۰۰٬۰۰۰٬۰۰۰ تومان باشد.');
    wp_safe_redirect(admin_url('admin.php?page=duntala-shop&tab=shipping'));
    exit;
  }
  $next['shipping'] = $shipping;
  $next['freeShippingFrom'] = $free_from;

  update_option(DUNTALA_OPTION, duntala_normalize_settings($next), false);
  duntala_admin_notice_set('success', 'تغییرات ذخیره شد.');
  wp_safe_redirect(admin_url('admin.php?page=duntala-shop&tab=shipping'));
  exit;
}

add_action('admin_post_duntala_reset', 'duntala_admin_reset');
function duntala_admin_reset() {
  if (!current_user_can('manage_options')) wp_die('دسترسی ندارید.', 'خطا', array('response' => 403));
  check_admin_referer('duntala_admin', 'duntala_nonce');
  delete_option(DUNTALA_OPTION);
  duntala_admin_notice_set('success', 'همه قیمت‌ها و تنظیمات به حالت اول برگشت.');
  wp_safe_redirect(admin_url('admin.php?page=duntala-shop&tab=orders'));
  exit;
}

function duntala_admin_page() {
  if (!current_user_can('manage_options')) wp_die('دسترسی ندارید.', 'خطا', array('response' => 403));
  $settings = duntala_get_settings();
  $tab = isset($_GET['tab']) ? sanitize_key($_GET['tab']) : 'products';
  if (!in_array($tab, array('products', 'beans', 'shipping', 'orders'), true)) $tab = 'products';
  $notice = duntala_admin_notice_take();
  $base = admin_url('admin.php?page=duntala-shop');
  $fa = 'duntala_fa_digits';
  $toman = function ($amount) use ($fa) {
    return $fa(number_format((float) $amount, 0, '.', '٬')) . ' تومان';
  };
  ?>
  <style>
    .duntala-admin { max-width: 1080px; }
    .duntala-admin .duntala-tabs { display: flex; flex-wrap: wrap; gap: 4px; margin: 14px 0 0; }
    .duntala-admin .duntala-tabs a { padding: 8px 16px; background: #fff; border: 1px solid #dcdcde; border-bottom: 0; border-radius: 6px 6px 0 0; text-decoration: none; color: #2c3338; }
    .duntala-admin .duntala-tabs a.is-active { background: #2271b1; border-color: #2271b1; color: #fff; }
    .duntala-admin .duntala-panel { background: #fff; border: 1px solid #dcdcde; border-radius: 0 0 6px 6px; padding: 16px 18px; }
    .duntala-admin table.duntala-table { width: 100%; border-collapse: collapse; }
    .duntala-admin table.duntala-table th, .duntala-admin table.duntala-table td { text-align: right; padding: 8px 6px; border-bottom: 1px solid #f0f0f1; vertical-align: middle; }
    .duntala-admin table.duntala-table input[type="text"] { width: 160px; direction: ltr; text-align: left; }
    .duntala-admin .duntala-sub { display: block; color: #646970; font-size: 12px; }
    .duntala-admin .duntala-field { margin: 0 0 14px; }
    .duntala-admin .duntala-field label { display: block; font-weight: 600; margin-bottom: 4px; }
    .duntala-admin .duntala-field input[type="text"] { width: 220px; direction: ltr; text-align: left; }
    .duntala-admin .duntala-note { color: #646970; }
    .duntala-admin .duntala-order { border: 1px solid #dcdcde; border-radius: 6px; padding: 12px 14px; margin-bottom: 12px; background: #fbfbfc; }
    .duntala-admin .duntala-order h3 { margin: 0 0 6px; }
    .duntala-admin .duntala-order .duntala-line { display: flex; justify-content: space-between; gap: 12px; padding: 3px 0; border-bottom: 1px dashed #e7e7e9; }
    .duntala-admin .duntala-order .duntala-line:last-child { border-bottom: 0; }
    .duntala-admin .duntala-order .duntala-meta { color: #646970; margin: 0 0 8px; }
    .duntala-admin .duntala-actions { margin-top: 14px; display: flex; gap: 8px; align-items: center; }
  </style>
  <div class="wrap duntala-admin" dir="rtl">
    <h1>پنل مدیریت دون طلا</h1>
    <?php if ($notice) : ?>
      <div class="notice <?php echo $notice['type'] === 'success' ? 'notice-success' : 'notice-error'; ?> is-dismissible"><p><?php echo esc_html($notice['message']); ?></p></div>
    <?php endif; ?>
    <p class="duntala-note">این پنل روی سرور وردپرس ذخیره می‌شود و برای همه بازدیدکننده‌ها دیده می‌شود. ورود با حساب وردپرس شما انجام می‌شود.</p>
    <nav class="duntala-tabs" aria-label="بخش‌های مدیریت">
      <a href="<?php echo esc_url($base . '&tab=products'); ?>" class="<?php echo $tab === 'products' ? 'is-active' : ''; ?>">میکس‌ها</a>
      <a href="<?php echo esc_url($base . '&tab=beans'); ?>" class="<?php echo $tab === 'beans' ? 'is-active' : ''; ?>">دانه‌های سیلو</a>
      <a href="<?php echo esc_url($base . '&tab=shipping'); ?>" class="<?php echo $tab === 'shipping' ? 'is-active' : ''; ?>">تنظیمات ارسال</a>
      <a href="<?php echo esc_url($base . '&tab=orders'); ?>" class="<?php echo $tab === 'orders' ? 'is-active' : ''; ?>">سفارش‌ها</a>
    </nav>
    <div class="duntala-panel">
      <?php if ($tab === 'products' || $tab === 'beans') : ?>
        <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
          <input type="hidden" name="action" value="duntala_save">
          <?php wp_nonce_field('duntala_admin', 'duntala_nonce'); ?>
          <?php if ($tab === 'products') : ?>
            <table class="duntala-table">
              <thead><tr><th>میکس</th><th>قیمت هر کیلو (تومان)</th><th>قیمت قبل از تخفیف (تومان)</th></tr></thead>
              <tbody>
              <?php foreach (duntala_blends() as $slug => $label) : $item = $settings['blends'][$slug]; ?>
                <tr>
                  <td><strong><?php echo esc_html($label); ?></strong></td>
                  <td><input type="text" inputmode="numeric" name="duntala_blends[<?php echo esc_attr($slug); ?>][pricePerKg]" value="<?php echo esc_attr($item['pricePerKg']); ?>"></td>
                  <td><input type="text" inputmode="numeric" name="duntala_blends[<?php echo esc_attr($slug); ?>][oldPricePerKg]" value="<?php echo esc_attr($item['oldPricePerKg']); ?>"></td>
                </tr>
              <?php endforeach; ?>
              </tbody>
            </table>
            <p class="duntala-note">قیمت‌ها به تومان و برای بسته ۱ کیلوگرمی است. قیمت ۲۵۰ و ۵۰۰ گرم و سبد خرید خودکار از روی قیمت هر کیلو حساب می‌شود. اگر قیمت قبل از تخفیف را برابر قیمت فعلی بگذارید، تخفیف حذف می‌شود.</p>
          <?php else : ?>
            <table class="duntala-table">
              <thead><tr><th>دانه سیلو</th><th>قیمت هر کیلو (تومان)</th></tr></thead>
              <tbody>
              <?php foreach (duntala_beans() as $origin => $bean) : ?>
                <tr>
                  <td><strong><?php echo esc_html($bean['name']); ?></strong><span class="duntala-sub"><?php echo esc_html($bean['sub']); ?></span></td>
                  <td><input type="text" inputmode="numeric" name="duntala_beans[<?php echo esc_attr($origin); ?>]" value="<?php echo esc_attr($settings['beans'][$origin]); ?>"></td>
                </tr>
              <?php endforeach; ?>
              </tbody>
            </table>
            <p class="duntala-note">قیمت سیلوها پایه قیمت سطل «انتخاب شما (God Mode)» است. قیمت سطل بین ارزان‌ترین و گران‌ترین دانه سیلو نگه داشته می‌شود.</p>
          <?php endif; ?>
          <div class="duntala-actions">
            <button type="submit" class="button button-primary">ذخیره تغییرات</button>
          </div>
        </form>
      <?php elseif ($tab === 'shipping') : ?>
        <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
          <input type="hidden" name="action" value="duntala_save">
          <?php wp_nonce_field('duntala_admin', 'duntala_nonce'); ?>
          <div class="duntala-field">
            <label for="duntala-shipping">هزینه ارسال (تومان)</label>
            <input id="duntala-shipping" type="text" inputmode="numeric" name="duntala_shipping" value="<?php echo esc_attr($settings['shipping']); ?>">
          </div>
          <div class="duntala-field">
            <label for="duntala-free-from">ارسال رایگان از این مبلغ به بالا (تومان)</label>
            <input id="duntala-free-from" type="text" inputmode="numeric" name="duntala_free_from" value="<?php echo esc_attr($settings['freeShippingFrom']); ?>">
          </div>
          <p class="duntala-note">اگر هزینه ارسال را ۰ بگذارید یا «ارسال رایگان از» را ۰ بگذارید، همه سفارش‌ها رایگان ارسال می‌شوند.</p>
          <div class="duntala-actions">
            <button type="submit" class="button button-primary">ذخیره تغییرات</button>
          </div>
        </form>
        <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" onsubmit="return confirm('همه قیمت‌ها و تنظیمات به حالت اول برگردد؟');" style="margin-top:14px">
          <input type="hidden" name="action" value="duntala_reset">
          <?php wp_nonce_field('duntala_admin', 'duntala_nonce'); ?>
          <button type="submit" class="button button-secondary">بازگردانی به حالت اول</button>
        </form>
      <?php else : ?>
        <?php
        $orders = get_posts(array(
          'post_type' => DUNTALA_ORDER_TYPE,
          'post_status' => 'private',
          'numberposts' => 100,
          'orderby' => 'ID',
          'order' => 'DESC',
        ));
        if (!$orders) :
          ?>
          <p>هنوز سفارشی ثبت نشده است.</p>
        <?php else : ?>
          <p class="duntala-note"><?php echo esc_html($fa(count($orders))); ?> سفارش آخر. سفارش‌ها روی سرور ذخیره می‌شوند.</p>
          <?php foreach ($orders as $post) : $order = get_post_meta($post->ID, '_duntala_order', true); if (!is_array($order)) continue; $customer = isset($order['customer']) && is_array($order['customer']) ? $order['customer'] : array(); ?>
            <div class="duntala-order">
              <h3><?php echo esc_html(isset($order['number']) ? $order['number'] : $post->post_title); ?></h3>
              <p class="duntala-meta"><?php echo esc_html((isset($order['date']) ? $order['date'] : '') . ' — ' . (isset($order['time']) ? $order['time'] : '')); ?></p>
              <div class="duntala-line"><span>مشتری</span><strong><?php echo esc_html(isset($customer['name']) ? $customer['name'] : ''); ?></strong></div>
              <div class="duntala-line"><span>موبایل</span><strong dir="ltr"><?php echo esc_html(isset($customer['mobile']) ? $customer['mobile'] : ''); ?></strong></div>
              <div class="duntala-line"><span>نشانی</span><span><?php echo esc_html(isset($customer['address']) ? $customer['address'] : ''); ?></span></div>
              <?php if (!empty($customer['postal'])) : ?><div class="duntala-line"><span>کد پستی</span><strong dir="ltr"><?php echo esc_html($customer['postal']); ?></strong></div><?php endif; ?>
              <?php if (!empty($customer['note'])) : ?><div class="duntala-line"><span>توضیح</span><span><?php echo esc_html($customer['note']); ?></span></div><?php endif; ?>
              <?php foreach ((isset($order['items']) && is_array($order['items']) ? $order['items'] : array()) as $item) : ?>
                <div class="duntala-line">
                  <span>
                    <?php
                    $line = isset($item['name']) ? $item['name'] : 'قهوه';
                    if (!empty($item['grams'])) $line .= ' — ' . $fa($item['grams']) . ' گرم';
                    if (!empty($item['qty']) && (int) $item['qty'] > 1) $line .= ' × ' . $fa($item['qty']);
                    if (!empty($item['grind'])) $line .= ' · ' . $item['grind'];
                    echo esc_html($line);
                    ?>
                  </span>
                  <strong><?php echo esc_html($toman(isset($item['price']) ? $item['price'] : 0)); ?></strong>
                </div>
              <?php endforeach; ?>
              <div class="duntala-line"><span>جمع کالاها</span><strong><?php echo esc_html($toman(isset($order['total']) ? $order['total'] : 0)); ?></strong></div>
              <div class="duntala-line"><span>حمل و نقل</span><strong><?php echo empty($order['shipping']) ? 'رایگان' : esc_html($toman($order['shipping'])); ?></strong></div>
              <div class="duntala-line"><span>مبلغ نهایی</span><strong><?php echo esc_html($toman(isset($order['grand']) ? $order['grand'] : 0)); ?></strong></div>
            </div>
          <?php endforeach; ?>
        <?php endif; ?>
      <?php endif; ?>
    </div>
  </div>
  <?php
}
