<?php
$this->load->language('oxyo/oxyo_theme');
// Wishlist Items
if ($this->customer->isLogged()) {
    $this->load->model('account/wishlist');
    $data['wishlist_counter'] = $this->model_account_wishlist->getTotalWishlist();
} else {
    $data['wishlist_counter'] = (isset($this->session->data['wishlist']) && is_array($this->session->data['wishlist'])) ? count($this->session->data['wishlist']) : 0;
}
// Cart Items
$data['cart_items'] = $this->cart->countProducts() + (isset($this->session->data['vouchers']) ? count($this->session->data['vouchers']) : 0);

// Cart Total
$data['cart_amount'] = $this->load->controller('extension/oxyo/oxyo_features/total_amount');

// Language/Currency Title
$data['lang_curr_title'] = $this->load->controller('extension/oxyo/oxyo_features/lang_curr_title');
$lang_id = $this->config->get('config_language_id');

// Oxyo Search
$data['oxyo_search'] = $this->load->controller('extension/oxyo/oxyo_features/oxyo_search');

// Default menu with 3 levels
$data['default_menu'] = $this->load->controller('extension/oxyo/default_menu');

// Top Module Position
$data['position_top'] = false;
if ($this->config->get('theme_default_directory') == 'oxyo') {
    $data['position_top'] = $this->load->controller('extension/oxyo/position_top');
    if ($this->config->get('config_maintenance')) {
        $user = new Cart\User($this->registry);
        if (!$user->isLogged()) {
            $data['position_top'] = false;
        }
    }
}

// Stylesheet version for cache busting
$stylesheet_path = DIR_APPLICATION . 'view/theme/oxyo/stylesheet/stylesheet.css';
$data['stylesheet_version'] = is_file($stylesheet_path) ? filemtime($stylesheet_path) : '';

// Bootstrap Icons (per OpenCart conventions styles are added in the controller via document->addStyle).
// Required for fallback icons such as <i class="bi bi-instagram"></i> in contacts, footer and mobile menu.
// Local copy: the font lives next to the css in catalog/view/javascript/xd_modules/css/fonts/.
// The catalog cannot reach admin/view/javascript, so the assets are duplicated here.
$this->document->addStyle('catalog/view/javascript/xd_modules/css/bootstrap-icons.min.css');

// Data for Oxyo Header
$oxyo_header = $this->config->get('oxyo_header');
if (!is_string($oxyo_header) || !preg_match('/^header[1-6]$/', $oxyo_header)) {
	$oxyo_header = 'header1';
}
$data['oxyo_header'] = $oxyo_header;
$promo_message = $this->config->get('oxyo_promo');
$promo_message2 = $this->config->get('oxyo_promo2');
$data['promo_message'] = '';
// Guard the type as well: a non-multilingual setting may hold a plain string,
// and array offset access on a string is a fatal error in PHP 8.
if (is_array($promo_message) && isset($promo_message[$lang_id])) {
    $data['promo_message'] = html_entity_decode((string)$promo_message[$lang_id], ENT_QUOTES, 'UTF-8');
}
$data['promo_message2'] = '';
if (is_array($promo_message2) && isset($promo_message2[$lang_id])) {
    $data['promo_message2'] = html_entity_decode((string)$promo_message2[$lang_id], ENT_QUOTES, 'UTF-8');
}
$data['top_line_style'] = $this->config->get('top_line_style');
$data['top_line_width'] = $this->config->get('top_line_width');
$data['main_header_width'] = $this->config->get('main_header_width');
$data['main_menu_align'] = $this->config->get('main_menu_align');
$data['header_login'] = $this->config->get('header_login');
$data['header_search'] = $this->config->get('header_search');
$data['oxyo_search_scheme'] = 'dark-search';

// Contacts
$contact_array = array();

/**
 * Contacts configuration map.
 * Each entry describes how to read and transform a contact value.
 */
$contacts_config = array(
    'main_phone' => array(
        'config_key'    => 'main_phone',
        'icon'          => '<i class="bi bi-telephone"></i>',
        'icon_svg'      => '<svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" fill="currentColor" class="bi bi-telephone" viewBox="0 0 16 16"><path d="M3.654 1.328a.678.678 0 0 0-1.015-.063L1.605 2.3c-.483.484-.661 1.169-.45 1.77a17.6 17.6 0 0 0 4.168 6.608 17.6 17.6 0 0 0 6.608 4.168c.601.211 1.286.033 1.77-.45l1.034-1.034a.678.678 0 0 0-.063-1.015l-2.307-1.794a.68.68 0 0 0-.58-.122l-2.19.547a1.75 1.75 0 0 1-1.657-.459L5.482 8.062a1.75 1.75 0 0 1-.46-1.657l.548-2.19a.68.68 0 0 0-.122-.58zM1.884.511a1.745 1.745 0 0 1 2.612.163L6.29 2.98c.329.423.445.974.315 1.494l-.547 2.19a.68.68 0 0 0 .178.643l2.457 2.457a.68.68 0 0 0 .644.178l2.189-.547a1.75 1.75 0 0 1 1.494.315l2.306 1.794c.829.645.905 1.87.163 2.611l-1.034 1.034c-.74.74-1.846 1.065-2.877.702a18.6 18.6 0 0 1-7.01-4.42 18.6 18.6 0 0 1-4.42-7.009c-.362-1.03-.037-2.137.703-2.877z"/></svg>',
        'link_type'     => 'tel',
        'onclick'       => '',
    ),
    'max' => array(
        'config_key'    => 'max',
        'icon'          => '',
        'icon_svg'      => '<svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" fill="currentColor" viewBox="0 0 42 42" fill="none" class="svelte-1qnk2y9"><path d="M21.47 41.88c-4.11 0-6.02-.6-9.34-3-2.1 2.7-8.75 4.81-9.04 1.2 0-2.71-.6-5-1.28-7.5C1 29.5.08 26.07.08 21.1.08 9.23 9.82.3 21.36.3c11.55 0 20.6 9.37 20.6 20.91a20.6 20.6 0 0 1-20.49 20.67m.17-31.32c-5.62-.29-10 3.6-10.97 9.7-.8 5.05.62 11.2 1.83 11.52.58.14 2.04-1.04 2.95-1.95a10.4 10.4 0 0 0 5.08 1.81 10.7 10.7 0 0 0 11.19-9.97 10.7 10.7 0 0 0-10.08-11.1Z" clip-rule="evenodd"/></svg>',
        'link_type'     => 'plain',
        'onclick'       => '',
    ),
    'whatsapp' => array(
        'config_key'    => 'whatsapp',
        'icon'          => '<i class="bi bi-whatsapp"></i>',
        'icon_svg'      => '<svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" fill="currentColor" class="bi bi-whatsapp" viewBox="0 0 16 16"><path d="M13.601 2.326A7.85 7.85 0 0 0 7.994 0C3.627 0 .068 3.558.064 7.926c0 1.399.366 2.76 1.057 3.965L0 16l4.204-1.102a7.9 7.9 0 0 0 3.79.965h.004c4.368 0 7.926-3.558 7.93-7.93A7.9 7.9 0 0 0 13.6 2.326zM7.994 14.521a6.6 6.6 0 0 1-3.356-.92l-.24-.144-2.494.654.666-2.433-.156-.251a6.56 6.56 0 0 1-1.007-3.505c0-3.626 2.957-6.584 6.591-6.584a6.56 6.56 0 0 1 4.66 1.931 6.56 6.56 0 0 1 1.928 4.66c-.004 3.639-2.961 6.592-6.592 6.592m3.615-4.934c-.197-.099-1.17-.578-1.353-.646-.182-.065-.315-.099-.445.099-.133.197-.513.646-.627.775-.114.133-.232.148-.43.05-.197-.1-.836-.308-1.592-.985-.59-.525-.985-1.175-1.103-1.372-.114-.198-.011-.304.088-.403.087-.088.197-.232.296-.346.1-.114.133-.198.198-.33.065-.134.034-.248-.015-.347-.05-.099-.445-1.076-.612-1.47-.16-.389-.323-.335-.445-.34-.114-.007-.247-.007-.38-.007a.73.73 0 0 0-.529.247c-.182.198-.691.677-.691 1.654s.71 1.916.81 2.049c.098.133 1.394 2.132 3.383 2.992.47.205.84.326 1.129.418.475.152.904.129 1.246.08.38-.058 1.171-.48 1.338-.943.164-.464.164-.86.114-.943-.049-.084-.182-.133-.38-.232"/></svg>',
        'link_type'     => 'whatsapp',
        'onclick'       => '',
    ),
    'telegram' => array(
        'config_key'    => 'telegram',
        'icon'          => '<i class="bi bi-telegram"></i>',
        'icon_svg'      => '<svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" fill="currentColor" class="bi bi-telegram" viewBox="0 0 16 16"><path d="M16 8A8 8 0 1 1 0 8a8 8 0 0 1 16 0M8.287 5.906q-1.168.486-4.666 2.01-.567.225-.595.442c-.03.243.275.339.69.47l.175.055c.408.133.958.288 1.243.294q.39.01.868-.32 3.269-2.206 3.374-2.23c.05-.012.12-.026.166.016s.042.12.037.141c-.03.129-1.227 1.241-1.846 1.817-.193.18-.33.307-.358.336a8 8 0 0 1-.188.186c-.38.366-.664.64.015 1.088.327.216.589.393.85.571.284.194.568.387.936.629q.14.092.27.187c.331.236.63.448.997.414.214-.02.435-.22.547-.82.265-1.417.786-4.486.906-5.751a1.4 1.4 0 0 0-.013-.315.34.34 0 0 0-.114-.217.53.53 0 0 0-.31-.093c-.3.005-.763.166-2.984 1.09"/></svg>',
        'link_type'     => 'telegram',
        'onclick'       => '',
    ),
    'vkontakte' => array(
        'config_key'    => 'vkontakte',
        'icon'          => '',
        'icon_svg'      => '<svg xmlns="http://www.w3.org/2000/svg" width="32" height="32" viewBox="0 0 68 43" fill="currentColor"><path d="M37.2082 42.042C14.4165 42.042 1.41667 26.417 0.875 0.416992H12.2916C12.6666 19.5003 21.0831 27.5836 27.7498 29.2503V0.416992H38.5001V16.8752C45.0835 16.1669 51.9993 8.66699 54.3326 0.416992H65.083C63.2913 10.5837 55.7913 18.0836 50.4579 21.1669C55.7913 23.6669 64.3334 30.2086 67.5834 42.042H55.7497C53.208 34.1253 46.8751 28.0003 38.5001 27.1669V42.042H37.2082Z"/></svg>',
        'link_type'     => 'plain',
        'onclick'       => '',
    ),
    'main_email' => array(
        'config_key'    => 'main_email',
        'icon'          => '<i class="bi bi-envelope"></i>',
        'icon_svg'      => '<svg xmlns="http://www.w3.org/2000/svg" width="26" height="24" fill="currentColor" class="bi bi-envelope" viewBox="0 0 16 16"><path d="M0 4a2 2 0 0 1 2-2h12a2 2 0 0 1 2 2v8a2 2 0 0 1-2 2H2a2 2 0 0 1-2-2zm2-1a1 1 0 0 0-1 1v.217l7 4.2 7-4.2V4a1 1 0 0 0-1-1zm13 2.383-4.708 2.825L15 11.105zm-.034 6.876-5.64-3.471L8 9.583l-1.326-.795-5.64 3.47A1 1 0 0 0 2 13h12a1 1 0 0 0 .966-.741M1 11.105l4.708-2.897L1 5.383z"/></svg>',
        'link_type'     => 'mailto',
        'onclick'       => '',
    ),
    'main_address' => array(
        'config_key'    => 'main_address',
        'icon'          => '<i class="bi bi-geo-alt"></i>',
        'icon_svg'      => '<svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" fill="currentColor" class="bi bi-geo-alt" viewBox="0 0 16 16"><path d="M12.166 8.94c-.524 1.062-1.234 2.12-1.96 3.07A32 32 0 0 1 8 14.58a32 32 0 0 1-2.206-2.57c-.726-.95-1.436-2.008-1.96-3.07C3.304 7.867 3 6.862 3 6a5 5 0 0 1 10 0c0 .862-.305 1.867-.834 2.94M8 16s6-5.686 6-10A6 6 0 0 0 2 6c0 4.314 6 10 6 10"/><path d="M8 8a2 2 0 1 1 0-4 2 2 0 0 1 0 4m0 1a3 3 0 1 0 0-6 3 3 0 0 0 0 6"/></svg>',
        'link_type'     => 'yandex_map',
        'onclick'       => '',
    ),
    'working_hours' => array(
        'config_key'    => 'working_hours',
        'icon'          => '<i class="bi bi-clock"></i>',
        'icon_svg'      => '<svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" fill="currentColor" class="bi bi-clock" viewBox="0 0 16 16"><path d="M8 3.5a.5.5 0 0 0-1 0V9a.5.5 0 0 0 .252.434l3.5 2a.5.5 0 0 0 .496-.868L8 8.71z"/><path d="M8 16A8 8 0 1 0 8 0a8 8 0 0 0 0 16m7-8A7 7 0 1 1 1 8a7 7 0 0 1 14 0"/></svg>',
        'link_type'     => 'none',
        'onclick'       => '',
    ),
    'instagram' => array(
        'config_key'    => 'instagram',
        'icon'          => '<i class="bi bi-instagram"></i>',
        'icon_svg'      => '<svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" fill="currentColor" class="bi bi-instagram" viewBox="0 0 16 16"><path d="M8 0C5.829 0 5.556.01 4.703.048 3.85.088 3.269.222 2.76.42a3.9 3.9 0 0 0-1.417.923A3.9 3.9 0 0 0 .42 2.76C.222 3.268.087 3.85.048 4.7.01 5.555 0 5.827 0 8.001c0 2.172.01 2.444.048 3.297.04.852.174 1.433.372 1.942.205.526.478.972.923 1.417.444.445.89.719 1.416.923.51.198 1.09.333 1.942.372C5.555 15.99 5.827 16 8 16s2.444-.01 3.298-.048c.851-.04 1.434-.174 1.943-.372a3.9 3.9 0 0 0 1.416-.923c.445-.445.718-.891.923-1.417.197-.509.332-1.09.372-1.942C15.99 10.445 16 10.173 16 8s-.01-2.445-.048-3.299c-.04-.851-.175-1.433-.372-1.941a3.9 3.9 0 0 0-.923-1.417A3.9 3.9 0 0 0 13.24.42c-.51-.198-1.092-.333-1.943-.372C10.443.01 10.172 0 7.998 0zm-.717 1.442h.718c2.136 0 2.389.007 3.232.046.78.035 1.204.166 1.486.275.373.145.64.319.92.599s.453.546.598.92c.11.281.24.705.275 1.485.039.843.047 1.096.047 3.231s-.008 2.389-.047 3.232c-.035.78-.166 1.203-.275 1.485a2.5 2.5 0 0 1-.599.919c-.28.28-.546.453-.92.598-.28.11-.704.24-1.485.276-.843.038-1.096.047-3.232.047s-2.39-.009-3.233-.047c-.78-.036-1.203-.166-1.485-.276a2.5 2.5 0 0 1-.92-.598 2.5 2.5 0 0 1-.6-.92c-.109-.281-.24-.705-.275-1.485-.038-.843-.046-1.096-.046-3.233s.008-2.388.046-3.231c.036-.78.166-1.204.276-1.486.145-.373.319-.64.599-.92s.546-.453.92-.598c.282-.11.705-.24 1.485-.276.738-.034 1.024-.044 2.515-.045zm4.988 1.328a.96.96 0 1 0 0 1.92.96.96 0 0 0 0-1.92m-4.27 1.122a4.109 4.109 0 1 0 0 8.217 4.109 4.109 0 0 0 0-8.217m0 1.441a2.667 2.667 0 1 1 0 5.334 2.667 2.667 0 0 1 0-5.334"/></svg>',
        'link_type'     => 'plain',
        'onclick'       => '',
    ),
    'tiktok' => array(
        'config_key'    => 'tiktok',
        'icon'          => '<i class="bi bi-tiktok"></i>',
        'icon_svg'      => '<svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" fill="currentColor" class="bi bi-tiktok" viewBox="0 0 16 16"><path d="M9 0h1.98c.144.715.54 1.617 1.235 2.512C12.895 3.389 13.797 4 15 4v2c-1.753 0-3.07-.814-4-1.829V11a5 5 0 1 1-5-5v2a3 3 0 1 0 3 3z"/></svg>',
        'link_type'     => 'plain',
        'onclick'       => '',
    ),
    'avito' => array(
        'config_key'    => 'avito',
        'icon'          => '',
        'icon_svg'      => '<svg xmlns="http://www.w3.org/2000/svg" width="62" height="22" viewBox="440 0 1054 380" fill="currentColor"><g clip-path="url(#clip0_1542_6)"><path d="M571.081 8.93481L442.188 345.694H511.456L538.205 275.36H675.054L701.676 345.694H770.418L642.003 8.93481H571.081ZM561.676 213.555L606.773 95.054L651.615 213.555H561.676Z" fill="currentColor"></path><path d="M1371.41 104.856C1347.17 104.856 1323.48 112.042 1303.33 125.506C1283.18 138.969 1267.48 158.106 1258.21 180.494C1248.93 202.883 1246.51 227.519 1251.23 251.287C1255.96 275.055 1267.63 296.888 1284.77 314.023C1301.9 331.159 1323.73 342.829 1347.5 347.557C1371.27 352.284 1395.91 349.858 1418.3 340.584C1440.68 331.31 1459.82 315.606 1473.28 295.456C1486.75 275.307 1493.93 251.617 1493.93 227.384C1493.93 194.887 1481.02 163.722 1458.05 140.744C1435.07 117.765 1403.9 104.856 1371.41 104.856ZM1371.41 287.088C1359.6 287.088 1348.06 283.587 1338.25 277.029C1328.43 270.47 1320.78 261.148 1316.26 250.241C1311.74 239.335 1310.56 227.333 1312.87 215.755C1315.17 204.177 1320.85 193.541 1329.2 185.194C1337.55 176.846 1348.18 171.161 1359.76 168.858C1371.34 166.555 1383.34 167.737 1394.25 172.255C1405.15 176.772 1414.48 184.423 1421.04 194.238C1427.59 204.054 1431.09 215.594 1431.09 227.4C1431.11 235.241 1429.57 243.009 1426.58 250.256C1423.58 257.503 1419.19 264.088 1413.64 269.633C1408.1 275.179 1401.51 279.575 1394.26 282.57C1387.02 285.565 1379.25 287.1 1371.41 287.088Z" fill="currentColor"></path><path d="M852.957 258.843L797.008 109.105H730.939L820.989 345.694H886.533L974.975 109.105H908.906L852.957 258.843Z" fill="currentColor"></path><path d="M1182.78 46.234H1119.91V109.105H1083.15V165.595H1119.91V266.306C1119.91 323.321 1151.35 347.826 1195.57 347.826C1210.57 348.043 1225.45 345.138 1239.27 339.297V280.691C1231.75 283.463 1223.82 284.932 1215.81 285.035C1196.72 285.035 1182.78 277.572 1182.78 252V165.595H1239.27V109.105H1182.78V46.234Z" fill="currentColor"></path><path d="M1026.66 92.0625C1051.97 92.0625 1072.49 71.5445 1072.49 46.2341C1072.49 20.9238 1051.97 0.405762 1026.66 0.405762C1001.35 0.405762 980.83 20.9238 980.83 46.2341C980.83 71.5445 1001.35 92.0625 1026.66 92.0625Z" fill="currentColor"></path><path d="M1058.1 109.105H995.232V345.694H1058.1V109.105Z" fill="currentColor"></path><path d="M122.965 379.27C190.652 379.27 245.524 324.398 245.524 256.711C245.524 189.023 190.652 134.152 122.965 134.152C55.2778 134.152 0.40625 189.023 0.40625 256.711C0.40625 324.398 55.2778 379.27 122.965 379.27Z" fill="#04E061"></path><path d="M335.574 363.803C376.475 363.803 409.631 330.646 409.631 289.745C409.631 248.844 376.475 215.688 335.574 215.688C294.673 215.688 261.516 248.844 261.516 289.745C261.516 330.646 294.673 363.803 335.574 363.803Z" fill="#FF4053"></path><path d="M146.404 118.175C171.715 118.175 192.233 97.6569 192.233 72.3466C192.233 47.0363 171.715 26.5182 146.404 26.5182C121.094 26.5182 100.576 47.0363 100.576 72.3466C100.576 97.6569 121.094 118.175 146.404 118.175Z" fill="#965EEB"></path><path d="M306.803 199.696C361.835 199.696 406.448 155.083 406.448 100.051C406.448 45.0183 361.835 0.405762 306.803 0.405762C251.77 0.405762 207.158 45.0183 207.158 100.051C207.158 155.083 251.77 199.696 306.803 199.696Z" fill="#00AAFF"></path></g></svg>',
        'link_type'     => 'plain',
        'onclick'       => '',
    ),
    'callback' => array(
        'config_key'         => 'callback',
        'icon'               => '',
        'icon_svg'           => '<svg xmlns="http://www.w3.org/2000/svg" width="29" height="29" viewBox="0 0 16 16" fill="currentColor"><path d="M10 3a1 1 0 0 1 1 1v8a1 1 0 0 1-1 1H6a1 1 0 0 1-1-1V4a1 1 0 0 1 1-1zM6 2a2 2 0 0 0-2 2v8a2 2 0 0 0 2 2h4a2 2 0 0 0 2-2V4a2 2 0 0 0-2-2z"></path><path d="M8 12a1 1 0 1 0 0-2 1 1 0 0 0 0 2M1.599 4.058a.5.5 0 0 1 .208.676A7 7 0 0 0 1 8c0 1.18.292 2.292.807 3.266a.5.5 0 0 1-.884.468A8 8 0 0 1 0 8c0-1.347.334-2.619.923-3.734a.5.5 0 0 1 .676-.208m12.802 0a.5.5 0 0 1 .676.208A8 8 0 0 1 16 8a8 8 0 0 1-.923 3.734.5.5 0 0 1-.884-.468A7 7 0 0 0 15 8c0-1.18-.292-2.292-.807-3.266a.5.5 0 0 1 .208-.676M3.057 5.534a.5.5 0 0 1 .284.648A5 5 0 0 0 3 8c0 .642.12 1.255.34 1.818a.5.5 0 1 1-.93.364A6 6 0 0 1 2 8c0-.769.145-1.505.41-2.182a.5.5 0 0 1 .647-.284m9.886 0a.5.5 0 0 1 .648.284C13.855 6.495 14 7.231 14 8s-.145 1.505-.41 2.182a.5.5 0 0 1-.93-.364C12.88 9.255 13 8.642 13 8s-.12-1.255-.34-1.818a.5.5 0 0 1 .283-.648"></path></svg>',
        'link_type'         => 'callback',
        'onclick'           => 'callBackShow(event);',
        'use_language_text' => true,
        'language_key'      => 'text_callback',
    ),
);

/**
 * Helper to build responsive display classes for header
 * based on *_header_xs, *_header_md, *_header_lg, *_header_xl flags.
 *
 * Logic:
 * - xs controls base `d-none` / `d-flex`
 * - for each next breakpoint, if value differs from previous,
 *   we add `d-{bp}-flex` or `d-{bp}-none` to override.
 */
$header_breakpoints = array('xs', 'md', 'lg', 'xl');

foreach ($contacts_config as $name => $cfg) {
    $raw = $this->config->get($cfg['config_key']);

    // Skip disabled/empty values (also guards against array values), e.g. callback flag
    if (!is_scalar($raw) || $raw === '0' || trim((string)$raw) === '') {
        continue;
    }

    // Value from config
    $value = trim((string)$raw);

    // For items using language text instead of config value
    if (!empty($cfg['use_language_text'])) {
        $lang_key = !empty($cfg['language_key']) ? $cfg['language_key'] : $name . '_text';
        $value    = $this->language->get($lang_key);
        $data[$lang_key] = $value; // backward compatibility
    }

    // Build link
    $link = '';

    switch ($cfg['link_type']) {
        case 'tel':
            if (substr($value, 0, 1) === '+' || substr($value, 0, 1) === '7') {
                $link = 'tel:+' . preg_replace('/[^0-9]/', '', $value);
            } else {
                $link = 'tel:' . preg_replace('/[^0-9]/', '', $value);
            }
            break;

        case 'whatsapp':
            $link = 'https://wa.me/' . preg_replace('/[^0-9]/', '', $value);
            break;

        case 'telegram':
            if (substr($value, 0, 1) === '@') {
                $link = 'https://t.me/' . substr($value, 1);
            } else {
                $link = 'https://t.me/' . $value;
            }
            break;

        case 'mailto':
            $link = 'mailto:' . preg_replace('/[^0-9a-zA-Z@._-]/', '', $value);
            break;

        case 'yandex_map':
            $yandex_scheme = $this->config->get('oxyo_yandex_scheme');
            if ($yandex_scheme && $yandex_scheme != '') {
                $link = $yandex_scheme;
            } else {
                $link = 'https://yandex.ru/maps/?text=' . urlencode($value);
            }
            break;

        case 'callback':
            $link = '#';
            break;

        case 'plain':
            $link = $value;
            break;

        case 'none':
        default:
            $link = '';
            break;
    }

    $onclick = !empty($cfg['onclick']) ? $cfg['onclick'] : '';

    // Read header_* breakpoint flags and build responsive classes
    $bp_values = array();
    foreach ($header_breakpoints as $bp) {
        // config key: main_phone_header_xs, whatsapp_header_md, etc.
        $key = $name . '_header_' . $bp;
        $flag = $this->config->get($key);
        $bp_values[$bp] = ($flag && $flag == '1') ? 1 : 0;

        // expose flags to view if needed
        $data[$key] = $bp_values[$bp];
    }

    // Build Bootstrap 5 display classes
    $display_classes = array();

    // Base (xs)
    if ($bp_values['xs']) {
        $display_classes[] = 'd-flex';
    } else {
        $display_classes[] = 'd-none';
    }

    // md / lg / xl overrides, only when value changes from previous breakpoint
    $prev = $bp_values['xs'];

    // md
    if ($bp_values['md'] !== $prev) {
        $display_classes[] = $bp_values['md'] ? 'd-md-flex' : 'd-md-none';
    }
    $prev = $bp_values['md'];

    // lg
    if ($bp_values['lg'] !== $prev) {
        $display_classes[] = $bp_values['lg'] ? 'd-lg-flex' : 'd-lg-none';
    }
    $prev = $bp_values['lg'];

    // xl
    if ($bp_values['xl'] !== $prev) {
        $display_classes[] = $bp_values['xl'] ? 'd-xl-flex' : 'd-xl-none';
    }

    // Common wrapper class for header icon element
    $wrapper_base_class = 'icon-element menu-element';
    $header_display_class = $wrapper_base_class . ' ' . implode(' ', $display_classes);

    if ($name === 'callback') {
        // Marker + animation classes only: visibility is fully controlled by the
        // computed responsive classes above. Hardcoding d-none d-md-flex here would
        // override them (same specificity, later declaration wins).
        $header_display_class .= ' callback_action animate-text animate-splash';
    }

    // Expose to view
    $data[$name]                    = $value;
    $data[$name . '_link']          = $link;
    $data[$name . '_onclick']       = $onclick;
    $data[$name . '_header_class']  = $header_display_class;

    $contact_array[] = array(
        'name'           => $name,
        'icon'           => $cfg['icon'],
        'icon_svg'       => $cfg['icon_svg'],
        'value'          => $value,
        'link'           => $link,
        'onclick'        => $onclick,
        'header_class'   => $header_display_class,
        'header_flags'   => $bp_values, // expose per-breakpoint flags separately if needed in Twig
    );
}

$data['contact_array'] = $contact_array;

$data['use_custom_links'] = $this->config->get('use_custom_links');
if ($this->config->get('use_custom_links')) {
    $oxyo_links = $this->config->get('oxyo_links');
    $data['oxyo_links'] = array();

    if (!is_array($oxyo_links)) {
        $oxyo_links = array();
    } else {
        usort($oxyo_links, function ($a, $b) {
            return strcmp($a['sort'], $b['sort']);
        });
    }

    foreach ($oxyo_links as $oxyo_link) {
        if (isset($oxyo_link['text'][$lang_id])) {
            $data['oxyo_links'][] = array(
                'text' => html_entity_decode($oxyo_link['text'][$lang_id], ENT_QUOTES, 'UTF-8'),
                'target' => $oxyo_link['target'],
                'sort' => $oxyo_link['sort']
            );
        }
    }
}

// Custom CSS
$data['oxyo_custom_css_status'] = $this->config->get('oxyo_custom_css_status');
$data['oxyo_custom_css'] = html_entity_decode((string)$this->config->get('oxyo_custom_css'), ENT_QUOTES, 'UTF-8');

// Custom Javascript
$data['oxyo_custom_js_status'] = $this->config->get('oxyo_custom_js_status');
$data['oxyo_custom_js'] = html_entity_decode((string)$this->config->get('oxyo_custom_js'), ENT_QUOTES, 'UTF-8');

// Menu Management
$data['primary_menu'] = $this->config->get('primary_menu');
$data['secondary_menu'] = $this->config->get('secondary_menu');
if (($this->config->get('primary_menu') > 0) || ($this->config->get('secondary_menu') > 0)) {
    $data['button_cart'] = $this->language->get('button_cart');
    $data['button_wishlist'] = $this->language->get('button_wishlist');
    $data['button_compare'] = $this->language->get('button_compare');
    $data['oxyo_button_quickview'] = $this->language->get('oxyo_button_quickview');
    $data['oxyo_text_sale'] = $this->language->get('oxyo_text_sale');
    $data['oxyo_text_new'] = $this->language->get('oxyo_text_new');
    $data['oxyo_text_days'] = $this->language->get('oxyo_text_days');
    $data['oxyo_text_hours'] = $this->language->get('oxyo_text_hours');
    $data['oxyo_text_mins'] = $this->language->get('oxyo_text_mins');
    $data['oxyo_text_secs'] = $this->language->get('oxyo_text_secs');
    $data['text_back'] = $this->language->get('text_back');
    $data['countdown_status'] = $this->config->get('countdown_status');
    $data['salebadge_status'] = $this->config->get('salebadge_status');
    $this->load->model('extension/oxyo/oxyo_megamenu');
    $data['lang_id'] = $this->config->get('config_language_id');
    $data['logo_max_width'] = $this->config->get('logo_max_width');
}
if ($this->config->get('primary_menu') > 0) {
    $data['primary_menu_desktop'] = $this->model_extension_oxyo_oxyo_megamenu->getMenu($this->config->get('primary_menu'), $mobile = false);
    $data['primary_menu_mobile'] = $this->model_extension_oxyo_oxyo_megamenu->getMenu($this->config->get('primary_menu'), $mobile = true);
}
if ($this->config->get('secondary_menu') > 0) {
    $data['secondary_menu_desktop'] = $this->model_extension_oxyo_oxyo_megamenu->getMenu($this->config->get('secondary_menu'), $mobile = false);
    $data['secondary_menu_mobile'] = $this->model_extension_oxyo_oxyo_megamenu->getMenu($this->config->get('secondary_menu'), $mobile = true);
}

// Body Class
$data['oxyo_body_class'] = '';
$data['oxyo_body_class'] .= ' product-style' . $this->config->get('oxyo_list_style');
$data['oxyo_body_class'] .= ' ' . $this->config->get('oxyo_cart_icon');
if ($this->config->get('catalog_mode')) $data['oxyo_body_class'] .= ' catalog_mode';
if ($this->config->get('oxyo_sticky_header')) $data['oxyo_body_class'] .= ' sticky-enabled';
if ($this->config->get('oxyo_home_overlay_header')) $data['oxyo_body_class'] .= ' home-fixed-header';
if (!$this->config->get('wishlist_status')) $data['oxyo_body_class'] .= ' wishlist_disabled';
if (!$this->config->get('compare_status')) $data['oxyo_body_class'] .= ' compare_disabled';
if (!$this->config->get('quickview_status')) $data['oxyo_body_class'] .= ' quickview_disabled';
if (!$this->config->get('ex_tax_status')) $data['oxyo_body_class'] .= ' hide_ex_tax';
if ($this->config->get('items_mobile_fw')) $data['oxyo_body_class'] .= ' mobile_1';
if ($this->config->get('oxyo_cut_names')) $data['oxyo_body_class'] .= ' cut-names';
if (!$this->config->get('oxyo_back_btn')) $data['oxyo_body_class'] .= ' oxyo-back-btn-disabled';
if ($this->config->get('oxyo_main_layout')) $data['oxyo_body_class'] .= ' boxed-layout';
if ($this->config->get('oxyo_content_width')) $data['oxyo_body_class'] .= ' ' . $this->config->get('oxyo_content_width');
if ($this->config->get('oxyo_widget_title_style')) $data['oxyo_body_class'] .= ' widget-title-style' . $this->config->get('oxyo_widget_title_style');

// Contact page map style
if (isset($this->request->get['route']) && $this->request->get['route'] == 'information/contact') {
    if ($this->config->get('oxyo_map_style')) {
        $data['oxyo_body_class'] .= ' map-' . $this->config->get('oxyo_map_style');
    }
}

// Title styles
if (isset($this->request->get['route'])) {
    $route = (string)$this->request->get['route'];
    if (isset($this->request->get['product_id'])) {
        $data['oxyo_body_class'] .= ' ' . $this->config->get('oxyo_titles_product');
    } elseif (isset($this->request->get['path']) || isset($this->request->get['manufacturer_id']) || ($route == 'product/search') || ($route == 'product/special')) {
        $data['oxyo_body_class'] .= ' ' . $this->config->get('oxyo_titles_listings');
    } elseif (preg_match('(affiliate|account)', $route) === 1) {
        $data['oxyo_body_class'] .= ' ' . $this->config->get('oxyo_titles_account');
    } elseif (preg_match('(checkout)', $route) === 1) {
        $data['oxyo_body_class'] .= ' ' . $this->config->get('oxyo_titles_checkout');
    } elseif ($route == 'information/contact') {
        $data['oxyo_body_class'] .= ' ' . $this->config->get('oxyo_titles_contact');
    } elseif (substr($route, 0, 15) == 'extension/blog/') {
        $data['oxyo_body_class'] .= ' ' . $this->config->get('oxyo_titles_blog');
    } else {
        $data['oxyo_body_class'] .= ' ' . $this->config->get('oxyo_titles_default');
    }
}

// For page specific css
if (isset($this->request->get['route'])) {
    if (isset($this->request->get['product_id'])) {
        $class = '-' . $this->request->get['product_id'];
    } elseif (isset($this->request->get['path'])) {
        $class = '-' . $this->request->get['path'];
    } elseif (isset($this->request->get['manufacturer_id'])) {
        $class = '-' . $this->request->get['manufacturer_id'];
    } elseif (isset($this->request->get['information_id'])) {
        $class = '-' . $this->request->get['information_id'];
    } else {
        $class = '';
    }
    $data['class'] = str_replace('/', '-', $this->request->get['route']) . $class;
} else {
    $data['class'] = 'common-home';
}

// Top promotion message
$data['notification_status'] = false;
$data['top_promo_width'] = $this->config->get('oxyo_top_promo_width');
$data['top_promo_close'] = $this->config->get('oxyo_top_promo_close');
$data['top_promo_align'] = $this->config->get('oxyo_top_promo_align');
$data['top_promo_text'] = '';
$top_promo_text = $this->config->get('oxyo_top_promo_text');
if (is_array($top_promo_text) && isset($top_promo_text[$lang_id])) {
    $data['top_promo_text'] = html_entity_decode((string)$top_promo_text[$lang_id], ENT_QUOTES, 'UTF-8');
}
if (($this->config->get('oxyo_top_promo_status')) && (!isset($_COOKIE['oxyo_top_promo']))) {
    $data['notification_status'] = true;
}

// Assets cache version.
// It is bumped by the admin controllers every time the theme settings are saved,
// so every generated asset (mandatory CSS, colors, fonts) is invalidated even if
// the cache adapter cannot delete keys by prefix (Redis, Memcached, APC) and even
// if the settings were changed outside of the Oxyo settings form.
$assets_version = (int)$this->config->get('oxyo_assets_version');

// Mandatory CSS
$mandatory_css_key = 'oxyo_mandatory_css_store_' . (int)$this->config->get('config_store_id') . '_v' . $assets_version;
$mandatory_css_cached = $this->cache->get($mandatory_css_key);
if ($mandatory_css_cached !== false && $mandatory_css_cached !== null) {
    $data['oxyo_mandatory_css'] = $mandatory_css_cached;
} else {
    $menu_height_normal = $this->config->get('menu_height_normal');
    $menu_height_sticky = $this->config->get('menu_height_sticky');

    // Pixel based sizes are optional: emit a rule only for a positive value,
    // otherwise the stylesheet would receive invalid declarations like "line-height:px;"
    // (and "#logo img {max-width:0}" would hide the logo completely).
    $top_line_height    = (int)$this->config->get('top_line_height');
    $main_header_height = (int)$this->config->get('main_header_height');
    $header_h_sticky    = (int)$this->config->get('main_header_height_sticky');
    $header_h_mobile    = (int)$this->config->get('main_header_height_mobile');
    $logo_max_width      = (int)$this->config->get('logo_max_width');

    $mandatory_css = '';
    if ($top_line_height > 0) {
        $mandatory_css .= '.top_line {line-height:' . $top_line_height . 'px;}';
    }
    if ($main_header_height > 0) {
        $mandatory_css .= '.header-main, .header-main .sign-in, #logo, .header-main .font-zero {
        line-height:' . $main_header_height . 'px;
        height:' . $main_header_height . 'px;
    }';
    }
    if ($header_h_sticky > 0) {
        $mandatory_css .= '.sticky-enabled.sticky-active .sticky-header.short:not(.slidedown) .header-main,.sticky-enabled.offset250 .sticky-header.slidedown .header-main,.sticky-enabled.sticky-active .sticky-header.short .header-main .sign-in,.sticky-enabled.sticky-active .sticky-header.short:not(.slidedown) .header-main #logo,.sticky-enabled.sticky-active .header6 .sticky-header.short .header-main #logo {line-height:' . $header_h_sticky . 'px;height:' . $header_h_sticky . 'px;}';
    }
    if ($header_h_mobile > 0) {
        $mandatory_css .= '@media (max-width: 1200px) {
        .header-main,
        .sticky-enabled.offset250 .sticky-header.slidedown .header-main,
        #logo,
        .sticky-enabled.sticky-active .sticky-header.short .header-main #logo,
        .sticky-holder,
        .header-main .font-zero {
            line-height:' . $header_h_mobile . 'px;
            height:' . $header_h_mobile . 'px;
        }
    }';
    }
    if ($menu_height_normal !== '' && $menu_height_normal !== 'auto') {
        $mandatory_css .= '.table-cell.menu-cell,.main-menu:not(.vertical) > ul,.main-menu:not(.vertical) > ul > li,.main-menu:not(.vertical) > ul > li > a,.main-menu:not(.vertical) > ul > li.dropdown-wrapper > a .fa-angle-down,.main-menu.vertical .menu-heading {line-height:' . $this->config->get('menu_height_normal') . 'px;height:' . $this->config->get('menu_height_normal') . 'px;}';
    }
    if ($menu_height_sticky !== '' && $menu_height_sticky !== 'auto') {
        $mandatory_css .= '.sticky-enabled.sticky-active .table-cell.menu-cell:not(.vertical),.sticky-enabled.sticky-active .main-menu:not(.vertical) > ul,.sticky-enabled.sticky-active .main-menu:not(.vertical) > ul > li,.sticky-enabled.sticky-active .main-menu:not(.vertical) > ul > li > a,.sticky-enabled.sticky-active .main-menu:not(.vertical) > ul > li.dropdown-wrapper > a .fa-angle-down {line-height:' . $this->config->get('menu_height_sticky') . 'px;height:' . $this->config->get('menu_height_sticky') . 'px;}';
    }
    if ($menu_height_normal !== '' && $menu_height_normal !== 'auto') {
        $search_height = round($this->config->get('menu_height_normal') * 0.7);
        $mandatory_css .= '.full-search-wrapper .search-main input,.full-search-wrapper .search-category select {height:' . $search_height . 'px;min-height:' . $search_height . 'px;}';
    }
    if ($menu_height_sticky !== '' && $menu_height_sticky !== 'auto') {
        $mandatory_css .= '@media (min-width: 992px) {.sticky-enabled.sticky-active .header3 .sticky-header-placeholder,.sticky-enabled.offset250 .header5 .header-main {padding-bottom:' . $this->config->get('menu_height_sticky') . 'px;}}';
    }
    if ($logo_max_width > 0) {
        $mandatory_css .= '#logo img {max-width:' . $logo_max_width . 'px;}';
    }
    $this->cache->set($mandatory_css_key, $mandatory_css);
    $data['oxyo_mandatory_css'] = $mandatory_css;
}

// Custom colors
$styles = '';
// Base server URL used to build absolute image paths
$server = !empty($this->request->server['HTTPS']) ? $this->config->get('config_ssl') : $this->config->get('config_url');

// Image width and height for img in product page.
// The 16:9 aspect ratio is kept whenever one of the sizes is not configured.
$thumb_width  = $this->config->get('theme_default_image_thumb_width');
$thumb_height = $this->config->get('theme_default_image_thumb_height');

$has_thumb_width  = is_numeric($thumb_width) && (int)$thumb_width > 0;
$has_thumb_height = is_numeric($thumb_height) && (int)$thumb_height > 0;

if ($has_thumb_width && $has_thumb_height) {
    // Both settings are valid - use them as is
    $thumb_width  = (int)$thumb_width;
    $thumb_height = (int)$thumb_height;
} elseif ($has_thumb_width) {
    // Height is missing - keep width and derive height from 16:9
    $thumb_width  = (int)$thumb_width;
    $thumb_height = (int)round($thumb_width * 9 / 16);
} elseif ($has_thumb_height) {
    // Width is missing - keep height and derive width from 16:9
    $thumb_height = (int)$thumb_height;
    $thumb_width  = (int)round($thumb_height * 16 / 9);
} else {
    // Nothing is set - fallback to 1920x1080 (16:9)
    $thumb_width  = 1920;
    $thumb_height = 1080;
}

// Guard against a zero size even after the derivation
if ($thumb_height <= 0) {
    $thumb_height = (int)round($thumb_width * 9 / 16);
}
if ($thumb_width <= 0) {
    $thumb_width = (int)round($thumb_height * 16 / 9);
}

// Always expose the normalized sizes to the templates (also on a cache hit)
$data['theme_default_image_thumb_width']  = $thumb_width;
$data['theme_default_image_thumb_height'] = $thumb_height;

// The cache key contains the assets version and the image size schema, so both a
// settings save and a size change invalidate the previously generated stylesheet.
$styles_cache_key = 'oxyo_styles_cache_store_' . (int)$this->config->get('config_store_id') . '_v' . $assets_version . '_' . $thumb_width . 'x' . $thumb_height;

if ($this->config->get('oxyo_design_status')) {
    $data['oxyo_styles_status'] = $this->config->get('oxyo_design_status');
    $data['oxyo_search_scheme'] = $this->config->get('oxyo_search_scheme');
    $styles_cached = $this->cache->get($styles_cache_key);
    if ($styles_cached !== false && $styles_cached !== null) {
        $data['oxyo_styles_cache'] = $styles_cached;
    } else {
        $oxyo_header_bg = (string)$this->config->get('oxyo_header_bg');
        $oxyo_header_bg_rgba = sscanf($oxyo_header_bg, "#%02x%02x%02x");
        if (!is_array($oxyo_header_bg_rgba) || count($oxyo_header_bg_rgba) < 3) {
            $oxyo_header_bg_rgba = array(255, 255, 255);
        }
        $oxyo_header_bg_rgba_main = 'rgba(' . $oxyo_header_bg_rgba[0] . ',' . $oxyo_header_bg_rgba[1] . ',' . $oxyo_header_bg_rgba[2] . ', 1)';
        $oxyo_header_bg_rgba_opacity = 'rgba(' . $oxyo_header_bg_rgba[0] . ',' . $oxyo_header_bg_rgba[1] . ',' . $oxyo_header_bg_rgba[2] . ', 0.5)';
        $styles .= 'a:hover, a:focus, .menu-cell .dropdown-inner a:hover, .link-hover-color:hover, .primary-color, .cm_item .primary-color, .nav-tabs.text-center.nav-tabs-sm > li.active {color:' . $this->config->get('oxyo_primary_accent_color') . ';}';
        $styles .= '.primary-bg-color, .widget-title-style2 .widget .widget-title-separator:after, .nav-tabs.text-center.nav-tabs-sm > li.active > a:after,.nav-tabs > li > a:hover,.nav-tabs > li > a:focus,.nav-tabs > li.active > a,.nav-tabs > li.active > a:hover,.nav-tabs > li.active > a:focus {background-color:' . $this->config->get('oxyo_primary_accent_color') . ';}';
        $styles .= 'div.ui-slider-range.ui-widget-header, .ui-state-default, .ui-widget-content .ui-state-default {background:' . $this->config->get('oxyo_primary_accent_color') . ' !important;}';
        $styles .= '.primary-color-border {border-color:' . $this->config->get('oxyo_primary_accent_color') . '!important;}';
        $styles .= '.top_notification {background-color:' . $this->config->get('oxyo_top_note_bg') . ';}';
        $styles .= '.top_notification, .top_notification a {color:' . $this->config->get('oxyo_top_note_color') . ';}';
        $styles .= '.top_line {background-color:' . $this->config->get('oxyo_top_line_bg') . ';}';
        $styles .= '.top_line, .top_line a {color:' . $this->config->get('oxyo_top_line_color') . ';}';
        $styles .= '.top_line .anim-underline:after, .top_line .links ul > li + li:before, .top_line .links .setting-ul > .setting-li:before {background-color:' . $this->config->get('oxyo_top_line_color') . ';}';

        $styles .= '.header-style, .sticky-holder, .main-menu > ul > li .full-width-dropdown {background-color:' . $oxyo_header_bg_rgba_main . ';}';

        $styles .= '.header-main, .header-main a:not(.btn) {color:' . $this->config->get('oxyo_header_color') . ';}';
        $styles .= '.header-main .menu-element:hover > a, .header-main .menu-element:hover > div > a {color:' . $this->config->get('oxyo_header_accent') . ';}';
        $styles .= '.header-main .sign-in:after, .header-main .anim-underline:after, .header-main .sign-in .anim-underline:after {background-color:' . $this->config->get('oxyo_header_color') . ';}';
        $styles .= '.main-menu:not(.vertical) > ul > li:hover > a > .top, .header-main .shortcut-wrapper:hover .icon-magnifier, .header-main #cart:hover .shortcut-wrapper {opacity:0.8;}';
        $styles .= '.shortcut-wrapper .counter {background-color:' . $this->config->get('oxyo_header_accent') . ';}';
        $styles .= '.header-bottom, .menu-style {background-color:' . $this->config->get('oxyo_header_menu_bg') . ';}';
        $styles .= '.menu-style .main-menu a > .top,.menu-style .main-menu a > .fa-angle-down, .menu-style .main-menu .search-trigger, .main-menu .dropdown-inner h2, .main-menu .dropdown-inner h3, .main-menu .dropdown-inner h4, .main-menu .dropdown-inner ul a:not(:hover) {color:' . $this->config->get('oxyo_header_menu_color') . ';}';
        $styles .= '.menu-style .main-menu > ul > li:hover > a > .top, .menu-style .main-menu > ul > li:hover > a > i, .menu-style .main-menu > ul > li:hover > a {color:' . $this->config->get('oxyo_header_menu_accent') . ';}';
        $styles .= '.menu-tag.sale {background-color:' . $this->config->get('oxyo_menutag_sale_bg') . ';}';
        $styles .= '.menu-tag.sale:before {color:' . $this->config->get('oxyo_menutag_sale_bg') . ';}';
        $styles .= '.menu-tag.new {background-color:' . $this->config->get('oxyo_menutag_new_bg') . ';}';
        $styles .= '.menu-tag.new:before {color:' . $this->config->get('oxyo_menutag_new_bg') . ';}';
        $styles .= '.vertical-menu-bg, .vertical-menu-bg.dropdown-content {background-color:' . $this->config->get('oxyo_vertical_menu_bg') . ';}';
        $styles .= '.main-menu.vertical > ul > li:hover > a {background-color:' . $this->config->get('oxyo_vertical_menu_bg_hover') . ';}';
        $styles .= '.title_in_bc .breadcrumb-holder {background-color:' . $this->config->get('oxyo_bc_bg_color') . ';}';
        $styles .= '.title_in_bc .breadcrumb-holder, .title_in_bc .breadcrumb-holder .oxyo-back-btn {color:' . $this->config->get('oxyo_bc_color') . ';}';
        $styles .= '.title_in_bc .oxyo-back-btn>i,.title_in_bc .oxyo-back-btn>i:after {background-color:' . $this->config->get('oxyo_bc_color') . ';}';

        if ($this->config->get('oxyo_bc_bg_img')) {
            $styles .= '.title_in_bc .breadcrumb-holder {background-position:' . $this->config->get('oxyo_bc_bg_img_pos') . ';background-repeat:' . $this->config->get('oxyo_bc_bg_img_repeat') . ';background-size:' . $this->config->get('oxyo_bc_bg_img_size') . ';background-attachment:' . $this->config->get('oxyo_bc_bg_img_att') . ';background-image:url(' . $server . 'image/' . $this->config->get('oxyo_bc_bg_img') . ');}';
        }

        $styles .= '.btn-primary, a.btn-primary,.btn-neutral {background-color:' . $this->config->get('oxyo_default_btn_bg') . ';color:' . $this->config->get('oxyo_default_btn_color') . ';}';
        $styles .= '.btn-primary:hover,.btn-primary.active,.btn-primary:focus,.btn-default:hover,.btn-default.active,.btn-default:focus {background-color:' . $this->config->get('oxyo_default_btn_bg_hover') . '!important;color:' . $this->config->get('oxyo_default_btn_color_hover') . ' !important;}';
        $styles .= '.btn-contrast-outline {border-color:' . $this->config->get('oxyo_contrast_btn_bg') . ';color:' . $this->config->get('oxyo_contrast_btn_bg') . ';}';
        $styles .= '.btn-contrast, a.btn-contrast, .btn-contrast-outline:hover {background-color:' . $this->config->get('oxyo_contrast_btn_bg') . ';}';
        $styles .= '.price, #cart-content .totals tbody > tr:last-child > td:last-child {color:' . $this->config->get('oxyo_price_color') . '}';
        $styles .= '#footer {background-color:' . $this->config->get('oxyo_footer_bg') . ';}';
        $styles .= '#footer, #footer a, #footer a:hover, #footer h5 {color:' . $this->config->get('oxyo_footer_color') . ';}';
        $styles .= '#footer .footer-copyright:before {background-color:' . $this->config->get('oxyo_footer_color') . ';opacity:0.05;}';
        $styles .= '#footer h5:after {background-color:' . $this->config->get('oxyo_footer_h5_sep') . ';}';
        $styles .= 'body.boxed-layout {background-color:' . $this->config->get('oxyo_body_bg_color') . ';}';

        // Product tabs color
        if ($this->config->get('oxyo_product_tab_bg')) {
            $styles .= '.product-tabs-wrapper, .list-specification.dotted > li > span {background-color:' . $this->config->get('oxyo_product_tab_bg') . ';}';
        }
        if ($this->config->get('oxyo_body_bg_img')) {
            $styles .= 'body.boxed-layout {background-position:' . $this->config->get('oxyo_body_bg_img_pos') . ';background-repeat:' . $this->config->get('oxyo_body_bg_img_repeat') . ';background-size:' . $this->config->get('oxyo_body_bg_img_size') . ';background-attachment:' . $this->config->get('oxyo_body_bg_img_att') . ';background-image:url(' . $server . 'image/' . $this->config->get('oxyo_body_bg_img') . ');}';
        }

        // Stickers
        if ($this->config->get('sticker_sale')) {
            $sticker_sale = $this->config->get('sticker_sale');
            if (isset($sticker_sale['status']) && $sticker_sale['status'] == 1) {
                $styles .= '.sale_badge {background-color:' . $sticker_sale['bg'] . ';color:' . $sticker_sale['color'] . ';}';
            }
        }
        if ($this->config->get('sticker_new')) {
            $sticker_new = $this->config->get('sticker_new');
            if (isset($sticker_new['status']) && $sticker_new['status'] == 1) {
                $styles .= '.new_badge {background-color:' . $sticker_new['bg'] . ';color:' . $sticker_new['color'] . ';}';
            }
        }
        $styles .= '@media (min-width: 1201px) {';
        $styles .= '.common-home.home-fixed-header.sticky-enabled:not(.sticky-active) .fixed-header-possible .header-style, .common-home.home-fixed-header:not(.sticky-enabled) .fixed-header-possible .header-style, .common-home.home-fixed-header.sticky-enabled:not(.sticky-active) .fixed-header-possible .menu-style, .common-home.home-fixed-header:not(.sticky-enabled) .fixed-header-possible .menu-style, .common-home.home-fixed-header.sticky-enabled:not(.sticky-active) .full-width-dropdown {';
        $styles .= 'background-color:' . $oxyo_header_bg_rgba_opacity . ';';
        $styles .= '}';
        $styles .= '}';

        // $thumb_width / $thumb_height are already normalized before the cache lookup
        $styles .= ':root {';
        $styles .= '--border-radius-small: 6px;';
        $styles .= '--border-radius-medium: 12px;';
        $styles .= '--main-img-width:' . $thumb_width . 'px;';
        $styles .= '--main-img-height:' . $thumb_height . 'px;';
        $styles .= '--thumb-width: ' . (int)round($thumb_width / 10) . 'px;';
        $styles .= '--thumb-height: ' . (int)round($thumb_height / 10) . 'px;';
        $styles .= '--gallery-ratio: ' . round($thumb_width / $thumb_height, 2) . ';';
        $styles .= '}';
        $styles .= '.img-aspect-ratio .image-wrapper, .img-aspect-ratio .video-wrapper {aspect-ratio: var(--gallery-ratio);}';
        $styles .= '.product-thumbnails .thumb {width: var(--thumb-width); height: var(--thumb-height); aspect-ratio: calc(var(--thumb-width) / var(--thumb-height));}';

        // ---------------------------------------------------------------
        // SOURCE MAP: which admin tab each style block below comes from
        //   Colors tab    -> top line, promo, header, menu, breadcrumb,
        //                    vertical menu, menu tags, buttons, price,
        //                    footer, body background, product tabs, stickers
        //   Colors tab    -> UI color tokens (--ui-*), see groups below
        //   Image sizes   -> :root {--main-img-*, --thumb-*}, aspect-ratio
        // (fonts/typography are generated in the separate block lower down)
        // ---------------------------------------------------------------

        // UI color tokens (--ui-*), overridable from the "Colors" tab.
        // Grouped exactly like the sections of the admin form (colors.twig):
        // every group key is printed into the generated CSS as a comment so
        // it is obvious which section produced the declaration.
        // Only the primitive tokens are emitted here: derived tokens
        // (--ui-color-text, --ui-color-surface, --ui-color-border, ...) are
        // already expressed through them in new_styles.css.
        $ui_color_groups = array(
            // Group: layout / page backgrounds
            'layout' => array(
                'background-color-main'  => '#000000',
                'background-color-boxed' => '#ffffff'
            ),
            // Group: brand palette
            'brand' => array(
                'color-brand'       => '#f71f80',
                'color-brand-muted' => '#dd3687',
                'color-brand-soft'  => '#fde8f2'
            ),
            // Group: neutral gray scale
            'grays' => array(
                'color-gray-700' => '#444343',
                'color-gray-500' => '#656565',
                'color-gray-400' => '#777777',
                'color-gray-300' => '#b4b4b4',
                'color-gray-200' => '#d9d9d9',
                'color-gray-50'  => '#f8f8f8'
            ),
            // Group: base / ink
            'base' => array(
                'color-white'     => '#ffffff',
                'color-ink'       => '#000000',
                'color-ink-hover' => '#333333'
            ),
            // Group: states & misc surfaces
            'states' => array(
                'color-success'  => '#45c97a',
                'color-error'    => '#f04444',
                'color-dropdown' => '#4b4b4b'
            ),
            // Group: overlays
            'overlays' => array(
                'color-overlay-white-50' => 'rgba(255, 255, 255, 0.51)'
            )
        );

        $ui_color_css = '';
        foreach ($ui_color_groups as $ui_group => $ui_group_tokens) {
            $ui_group_css = '';
            foreach ($ui_group_tokens as $ui_token => $ui_default) {
                $ui_value = trim((string)$this->config->get('oxyo_ui_' . str_replace('-', '_', $ui_token)));

                // Empty value means "keep the base token" from new_styles.css
                if ($ui_value === '') {
                    continue;
                }
                // Same value as the stylesheet default - nothing to override
                if (strcasecmp($ui_value, $ui_default) === 0) {
                    continue;
                }
                // Basic validation so the setting can never break or inject CSS
                if (!preg_match('/^(#[0-9a-fA-F]{3,8}|rgba?\(\s*[\d.,%\s]+\)|hsla?\(\s*[\d.,%\s]+\)|[a-zA-Z]{3,20})$/', $ui_value)) {
                    continue;
                }

                $ui_group_css .= '--ui-' . $ui_token . ':' . $ui_value . ';';
            }
            // Only groups with real overrides are printed, each with its name
            if ($ui_group_css !== '') {
                $ui_color_css .= '/* colors.twig: ' . $ui_group . ' */' . $ui_group_css;
            }
        }

        if ($ui_color_css !== '') {
            $styles .= '/* Colors tab: UI tokens */:root{' . $ui_color_css . '}';
        }

        $this->cache->set($styles_cache_key, $styles);
        $data['oxyo_styles_cache'] = $styles;
    }
}

// Custom Fonts
if ($this->config->get('oxyo_typo_status')) {
    $data['oxyo_typo_status'] = $this->config->get('oxyo_typo_status');
    // Add import link to head tag
    $oxyo_fonts = $this->config->get('oxyo_fonts');
    $data['oxyo_fonts'] = array();
    $font_list = '';
    if (!empty($oxyo_fonts) && is_array($oxyo_fonts)) {
        $font_imports = array();
        foreach ($oxyo_fonts as $oxyo_font) {
            if (!empty($oxyo_font['import'])) {
                $font_imports[] = $oxyo_font['import'];
            }
        }
        $font_list = implode('%7C', $font_imports);
    }
    if ($font_list !== '') {
        $this->document->addStyle('//fonts.googleapis.com/css?family=' . $font_list);
    }
    $fonts_cache_key = 'oxyo_fonts_cache_store_' . (int)$this->config->get('config_store_id') . '_v' . $assets_version;
    $fonts_cached = $this->cache->get($fonts_cache_key);
    if ($fonts_cached !== false && $fonts_cached !== null) {
        $data['oxyo_fonts_cache'] = $fonts_cached;
    } else {
        $font_styles = 'body,.product-name.main-font,.gridlist .single-product .product-name,.gridlist .single-blog .blog-title,#bc-h1-holder #page-title {font-family:' . $this->config->get('body_font_fam') . ';}';
        if (!$this->config->get('body_font_italic_status')) {
            $font_styles .= '.header-main .sign-in .anim-underline,.special_countdown p,.blog .blog_stats i,label i,.cm_item i {font-style:normal;}';
        }
        $font_styles .= 'b, strong, .nav-tabs > li > a, #cart-content .totals tbody > tr:last-child > td, .main-menu .dropdown-inner .static-menu > ul > li.has-sub > a, .main-menu.vertical > ul > li > a, .table-bordered > thead > tr > td, .table-bordered > tbody > tr > td.total-cell, .table-bordered.totals tbody > tr:last-child > td:last-child, .compare-table table tbody tr td:first-child, .totals-slip .table-holder table tr:last-child td, .panel-group .panel-heading .panel-title, .badge i, .product-style1 .grid .single-product .price-wrapper .btn-outline, .options .name label, .dropdown-inner h4.column-title, .product-style6 .grid .single-product .price, .product-style6 .single-product .btn-contrast {font-weight:' . $this->config->get('body_font_bold_weight') . ';}';
        $font_styles .= '.product-name, .blog-title, .product-h1 h1, .contrast-heading, .contrast-font {font-family:' . $this->config->get('contrast_font_fam') . ';}';
        $font_styles .= '.promo-style-2 h3, .promo-style-4 h3,.table-bordered > tbody > tr > td.price-cell,.grid .single-product .price,.menu-product .sale-counter div,.table.specification > tbody > tr > td b, .bordered-list-title {font-size:' . $this->config->get('body_font_size_16') . ';}';
        $font_styles .= '.table.products .remove,.full-search-wrapper .search-category select,.blog_post .blog_comment,.video-jumbotron p,.compare-table table tbody tr td:first-child,.grid .single-product .product-name,.grid .single-product .product-name:hover,.list .single-product .product-name {font-size:' . $this->config->get('body_font_size_15') . ';}';
        $font_styles .= 'body,input,textarea,select,.form-control,.icon-element,.main-menu > ul > li,.grid-holder .item,.cm_content .cm_item,.instruction-box .caption a,.btn,a.button,input.button,button.button,a.button-circle,.single-product .price .price-old,.special_countdown p,.list .item.single-product .price-tax, .form-control,label,.icon-element {font-size:' . $this->config->get('body_font_size_14') . ';}';
        $font_styles .= 'small,.form-control.input-sm,.shortcut-wrapper,.header5 .links > ul > li > a,.header5 .setting-ul > .setting-li > a,.breadcrumb,.sign-up-field .sign-up-respond span,.badge i,.special_countdown div i,.top_line {font-size:' . $this->config->get('body_font_size_13') . ';}';
        $font_styles .= '.tooltip,.links ul > li > a,.setting-ul > .setting-li > a,.table.products .product-name,#cart-content .totals, .main-menu.vertical > ul > li > a,.single-blog .banner_wrap .tags a,.bordered-list a {font-size:' . $this->config->get('body_font_size_12') . ';}';
        $font_styles .= 'h1, h2, h3, h4, h5, h6 {font-family:' . $this->config->get('headings_fam') . ';font-weight:' . $this->config->get('headings_weight') . ';}';
        $font_styles .= '.panel-group .panel-heading .panel-title, legend {font-size:' . $this->config->get('headings_size_sm') . ';}';
        $font_styles .= '.title_in_bc .login-area h2, .panel-body h2, h3.lined-title.lg, .grid1 .single-blog .blog-title, .grid2 .single-blog .blog-title {font-size:' . $this->config->get('headings_size_lg') . ';}';
        $font_styles .= 'h1, .product-info .table-cell.right h1#page-title {font-family:' . $this->config->get('h1_inline_fam') . ';font-size:' . $this->config->get('h1_inline_size') . ';font-weight:' . $this->config->get('h1_inline_weight') . ';text-transform:' . $this->config->get('h1_inline_trans') . ';letter-spacing:' . $this->config->get('h1_inline_ls') . ';}';
        $font_styles .= '.title_in_bc .breadcrumb-holder #title-holder {font-family:' . $this->config->get('h1_breadcrumb_fam') . ';}';

        $font_styles .= '.title_in_bc .breadcrumb-holder #title-holder #page-title, .title_in_bc.tall_height_bc .breadcrumb-holder #title-holder #page-title, .title_in_bc.extra_tall_height_bc .breadcrumb-holder #title-holder #page-title {font-size:' . $this->config->get('h1_breadcrumb_size') . ';font-weight:' . $this->config->get('h1_breadcrumb_weight') . ';text-transform:' . $this->config->get('h1_breadcrumb_trans') . ';letter-spacing:' . $this->config->get('h1_breadcrumb_ls') . ';}';
        $font_styles .= '.widget .widget-title .main-title {font-family:' . $this->config->get('widget_lg_fam') . ';font-size:' . $this->config->get('widget_lg_size') . ';font-weight:' . $this->config->get('widget_lg_weight') . ';text-transform:' . $this->config->get('widget_lg_trans') . ';letter-spacing:' . $this->config->get('widget_lg_ls') . ';}';
        $font_styles .= '.lang-curr-wrapper h4, .column .widget .widget-title .main-title, #footer h5, .dropdown-inner h4.column-title b, .blog_post .section-title {font-family:' . $this->config->get('widget_sm_fam') . ';font-size:' . $this->config->get('widget_sm_size') . ';font-weight:' . $this->config->get('widget_sm_weight') . ';text-transform:' . $this->config->get('widget_sm_trans') . ';letter-spacing:' . $this->config->get('widget_sm_ls') . ';}';
        $font_styles .= '.main-menu:not(.vertical) > ul > li > a > .top {font-family:' . $this->config->get('menu_font_fam') . ';font-size:' . $this->config->get('menu_font_size') . ';font-weight:' . $this->config->get('menu_font_weight') . ';text-transform:' . $this->config->get('menu_font_trans') . ';letter-spacing:' . $this->config->get('menu_font_ls') . ';}';
        $this->cache->set($fonts_cache_key, $font_styles);
        $data['oxyo_fonts_cache'] = $font_styles;
    }
} else {
    $this->document->addStyle('//fonts.googleapis.com/css?family=Karla:400,400i,700,700i%7CLora:400,400i');
}
