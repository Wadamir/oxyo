<?php
/*
  Event handling for OpenCart 3 only
  v2.7.1
  2025-10-22
*/
use sergius_sv\RewardCustomer;
class ControllerToolRewardCustomerSV extends Controller
{

    public function exchangeCoupone()
    {
        $this->load->language('account/reward');
        $this->load->language('tool/reward_customer_sv');
        $json = array();
        if (isset($this->request->post['coupon_id'])) {
            $coupons = $this->config->get('reward_coupons_sv');
            $coupon = $coupons[$this->request->post['coupon_id']];
            if (!is_null($coupon)) {
                $this->load->model('account/customer');
                $reward = $this->customer->getRewardPoints();
                if ($reward >= $coupon['value']) {
                    $customer_info = $this->model_account_customer->getCustomer($this->customer->getId());
                    $coupon['customer_id'] = $customer_info['customer_id'];
                    $coupon['code'] = $this->rwcsv->generateCouponeCode();
                    $coupon_id = $this->rwcsv->addCoupon($coupon);
                    $this->rwcsv->writeOffReward($coupon['customer_id'], $coupon['value'], $this->language->get('text_coupon_add') . ' ' . $coupon['code'], $coupon_id);
                    $this->rwcsv->pointConfirm($coupon['customer_id'], $coupon['value'], 0, $coupon_id);
                    $reward -= $coupon['value'];
                    if ($this->rwcsv->sendCustomerEvent($customer_info, RewardCustomer::NOTIFY_COUPON, RewardCustomer::NOTIFY_TRANSPORT_EMAIL)) {
                        //Mail
                        $cDescr = $this->rwcsv->couponDescription($coupon);
                        $this->load->language('mail/reward_customer_sv');
                        $store = $this->rwcsv->getStoreInfo($this->config->get('config_store_id'));
                        $search = array(
                            '{CUSTOMER_NAME}',
                            '{STORE_NAME}',
                            '{STORE_URL}',
                            '{COUPON_CODE}',
                            '{REWARD_OFF}',
                            '{REWARD_TOTAL}',
                            '{COUPON_DESCRIPTION}',
                        );
                        $replace = array(
                            $customer_info['firstname'],
                            $store['name'],
                            $store['url'],
                            $coupon['code'],
                            $this->rwcsv->plural_form(round($coupon['value'], $this->rwcsv->getSetting('ndp')), '', $this->language->get('text_points_forms')),
                            $this->rwcsv->plural_form(round($reward, $this->rwcsv->getSetting('ndp')), '', $this->language->get('text_points_forms')),
                            strip_tags($cDescr['description'])
                        );
                        $data['store_url'] = $store['url'];
                        $data['store_name'] = $store['name'];
                        $data['store_logo'] = $store['url'] . $store['logo'];
                        $data['text_greeting'] = str_replace($search, $replace, $this->language->get('coupon_added_header'));
                        $data['text_message'] = str_replace($search, $replace, $this->language->get('coupon_added_body'));
                        if ($this->language->get('coupon_added_footer')) {
                            $data['text_footer'] = str_replace($search, $replace, $this->language->get('review_reward_footer'));
                        } else {
                            $data['text_footer'] = '';
                        }
                        $subject = str_replace($search, $replace, $this->language->get('coupon_added_subject'));
                        $data['title'] = $this->language->get('coupon_added_title');
                        $mail = new Mail($this->config->get('config_mail_engine'));
                        $mail->parameter = $this->config->get('config_mail_parameter');
                        $mail->smtp_hostname = $this->config->get('config_mail_smtp_hostname');
                        $mail->smtp_username = $this->config->get('config_mail_smtp_username');
                        $mail->smtp_password = html_entity_decode($this->config->get('config_mail_smtp_password'), ENT_QUOTES, 'UTF-8');
                        $mail->smtp_port = $this->config->get('config_mail_smtp_port');
                        $mail->smtp_timeout = $this->config->get('config_mail_smtp_timeout');
                        $mail->setTo($customer_info['email']);
                        $mail->setFrom($store['email']);
                        $mail->setSender(html_entity_decode($store['name'], ENT_QUOTES, 'UTF-8'));
                        $mail->setSubject(html_entity_decode($subject, ENT_QUOTES, 'UTF-8'));
                        $mail->setHtml($this->load->view('mail/rwcsv/notify_coupon', $data));
                        $mail->send();
                    }
                    $json['success']['text'] = $this->language->get('text_coupon_success');
                    $json['success']['coupon'] = array(
                        'caption' => $cDescr['caption'],
                        'description' => $cDescr['description'],
                        'enabled' => true,
                        'code' => $coupon['code'],
                    );
                    $json['success']['result'] = array(
                        'total' => $this->language->get('text_total') . ' <b>' . (float)$reward . '</b>',
                        'date' => date("d.m.Y"),
                        'descr' => $this->language->get('text_coupon_add'),
                        'points' => '-' . $coupon['value'],
                    );
                } else {
                    $json['error'] = $this->language->get('warning_error_reward_total');
                }
            } else {
                $json['error'] = $this->language->get('warning_warning');
            }
        } else {
            $json['error'] = $this->language->get('warning_warning');
        }
        $this->response->addHeader('Content-Type: application/json');
        $this->response->setOutput(json_encode($json));
    }

    public function orderHistoryAdd30($route, $input_data)
    {
        $data = array(
            'order_id' => $input_data[0],
            'order_status_id' => $input_data[1]
        );
        $this->orderAddRemoveRewards($data);
    }

    //Handles the order history added event for OpenCart 2.3
    public function orderAddRemoveRewards($data)
    {
        /*
            $data = array(
                'order_id'		    => $order_id,
                'order_status_id' => $order_status_id,
                'comment'		      => $comment,
                'notify'		      => $notify
            );
        */
        if (is_array($data)) {
            //Order history added
            if ($this->rwcsv->getSetting('reward_auto_add') && in_array($data['order_status_id'], $this->rwcsv->getSetting('reward_order_add_ids'))) {
                //Automatically award reward points
                $this->rwcsv->addRewardByOrderId($data['order_id']);
            }
            if ($this->rwcsv->getSetting('reward_auto_remove') && in_array($data['order_status_id'], $this->rwcsv->getSetting('reward_order_remove_ids'))) {
                //Automatically deduct reward points
                $this->rwcsv->removeRewardByOrderId($data['order_id']);
            }
            if (($this->rwcsv->getSetting('auto_group_change') && in_array($data['order_status_id'], $this->rwcsv->getSetting('group_change_order_ids'))) || $this->rwcsv->getSetting('auto_group_down')) {
                $customer_id = $this->rwcsv->getCustomerIdByOrderId($data['order_id']);
                $this->rwcsv->changeGroupCustomer($customer_id);
            }
        }
    }

    public function editOrder($order_id)
    {
        $this->rwcsv->removeRewardByOrderId2X($order_id);
    }

    //New user registration event for OpenCart 3.0
    public function addCustomer30($route, $input_data, $customer_id)
    {
        $customer_group_id = $input_data[0]['customer_group_id'] ?? $this->config->get('config_customer_group_id');
        $this->rwcsv->addPointsRegister($customer_id, $customer_group_id);
        if (!empty($input_data[0]['newsletter'])) {
            $this->rwcsv->addRewardNewsLetter($customer_id, $customer_group_id);
        }
    }

    public function getProductEvent30($route, $product_id, &$data)
    { //Calculate product reward points for OpenCart 2.3
        if (!empty($data)) {
            if ((!isset($this->rwcsv) || !is_object($this->rwcsv)) && class_exists('sergius_sv\\RewardCustomer')) {
                $this->rwcsv = new \sergius_sv\RewardCustomer($this->registry);
            }
            if (isset($this->rwcsv) && is_object($this->rwcsv)) {
                $this->rwcsv->product_reward_points($data);
            }
        }
    }

    public function productTemplateLoad($route, &$data)
    {
        if ((!isset($this->rwcsv) || !is_object($this->rwcsv)) && class_exists('sergius_sv\\RewardCustomer')) {
            $this->rwcsv = new \sergius_sv\RewardCustomer($this->registry);
        }
        if (isset($this->rwcsv) && is_object($this->rwcsv)) {
            $this->rwcsv->getReviewMessage($data);
        }
    }

    public function getCoupon30($route, $input_data, $return_data)
    { //Coupon retrieval event for OpenCart 3.0
        if (!$return_data && $input_data) {
            $code = $input_data[0];
            return $this->getCoupon($code);
        }
    }

    private function getCoupon($code)
    { //Retrieve coupon data for OpenCart 2.2+
        $customer_id = $this->customer->getId();
        if (!$customer_id && isset($this->request->get['order_id'])) {
            $customer_id = $this->rwcsv->getCustomerIdByOrderId($this->request->get['order_id']);
        }
        $admin = false;
        if (isset($this->request->get['route']) && preg_match("/^api/", $this->request->get['route'])) {
            $admin = true;
        }
        $coupon_query = $this->rwcsv->getCoupon($code, $customer_id, $admin);
        $status = false;
        if ($coupon_query->num_rows) {
            if ($coupon_query->row['total'] <= $this->cart->getSubTotal()) {
                $status = true;
            }
        }
        if ($status) {
            return array(
                'coupon_id' => $coupon_query->row['coupon_id'],
                'code' => $coupon_query->row['code'],
                'name' => $coupon_query->row['name'],
                'type' => $coupon_query->row['type'],
                'discount' => $coupon_query->row['discount'],
                'shipping' => $coupon_query->row['shipping'],
                'total' => $coupon_query->row['total'],
                'product' => false,
                'date_start' => $coupon_query->row['date_start'],
                'date_end' => $coupon_query->row['date_end'],
                'uses_total' => $coupon_query->row['uses_total'],
                'uses_customer' => $coupon_query->row['uses_customer'],
                'status' => $coupon_query->row['status'],
                'standart' => false,
                'date_added' => $coupon_query->row['date_added']
            );
        }
    }

    public function apply_coupon30($route)
    { //Coupon application event
        if ($this->rwcsv->getSetting('off_coupons_reward') && !empty($this->request->post['coupon']) && isset($this->session->data['reward'])) {
            unset($this->session->data['reward']);
        }
    }

    public function apply_reward30($route)
    { //Reward points application event
        if ($this->rwcsv->getSetting('off_coupons_reward') && !empty($this->request->post['reward']) && isset($this->session->data['coupon'])) {
            unset($this->session->data['coupon']);
        }
    }

    public function eventPaymentGetMethod($route, $input = null, &$output = null)
    {
        if ($output) {
            $reward = $this->rwcsv->calcRewardByPaymentCode($this->customer->getId(), $output['code'], $this->customer->getGroupId())['reward'];
            $label = '';
            if ($reward) {
                $this->language->load('tool/reward_customer_sv');
                $label = $this->rwcsv->plural_form($reward, '', $this->language->get('text_points_forms'));
                $label = sprintf($this->language->get('label_reward_shipping_payment'), $label);
            }
            $output['label_reward'] = $label;
        }
    }

    public function eventShippingGetQuote($route, $input = null, &$output = null)
    {
        if (isset($output['quote'])) {
            foreach ($output['quote'] as $key => $quote) {
                $reward = $this->rwcsv->calcRewardByShippingCode($this->customer->getId(), $quote['code'], $this->customer->getGroupId())['reward'];
                $label = '';
                if ($reward) {
                    $this->language->load('tool/reward_customer_sv');
                    $label = $this->rwcsv->plural_form($reward, '', $this->language->get('text_points_forms'));
                    $label = sprintf($this->language->get('label_reward_shipping_payment'), $label);
                }
                $output['quote'][$key]['label_reward'] = $label;
            }
        }
    }

    public function eventCheckout($route, $input = null, &$output = null)
    {
        $theme_path = $this->rwcsv->getThemeDir();
        if (file_exists(DIR_TEMPLATE . $theme_path . '/stylesheet/reward_customer_sv.css')) {
            $this->document->addStyle('catalog/view/theme/' . $theme_path . '/stylesheet/reward_customer_sv.css');
        } else {
            $this->document->addStyle('catalog/view/theme/default/stylesheet/reward_customer_sv.css');
        }
    }

    public function eventOrderAddAfter($route, $input, $output = null)
    {
        if ($input) {
            if ($output !== null) {
                //Order creation
                $data = $input[0];
                $order_id = $output;
            } else {
                //Order edit
                $data = $input[1];
                $order_id = $input[0];
            }
            if (!empty($data['products'])) { //Add reward point expiration to order products
                foreach ($data['products'] as $product) {
                    if (isset($product['reward_days'])) {
                        $this->rwcsv->updateOrderProductRewardDays($order_id, $product['product_id'], $product['reward_days']);
                    }
                }
            }
        }
    }

    public function eventViewAccountRewardBefore($route, &$input, &$output) {}

    public function eventOrderProGetReward($route, $input, &$output)
    {
        $data = $input[0];
        $output['reward_total'] = '0';
        $output['reward_possibly'] = '0';
        //$output['reward_recived'] = 0;
        $output['reward_cart'] = 0;
        $output['points'] = 0;
        $this->config->set('config_customer_group_id', $data['customer_group_id']);
        $rwcsv = new \sergius_sv\RewardCustomer($this->registry);
        if ($data['order_product']) {
            foreach ($data['order_product'] as $order_product) {
                $product_query = $this->db->query("SELECT * FROM " . DB_PREFIX . "product_to_store p2s LEFT JOIN " . DB_PREFIX . "product p ON (p2s.product_id = p.product_id) LEFT JOIN " . DB_PREFIX . "product_description pd ON (p.product_id = pd.product_id) WHERE p2s.store_id = '" . (int)$this->config->get('config_store_id') . "' AND p2s.product_id = '" . (int)$order_product['product_id'] . "' AND pd.language_id = '" . (int)$this->config->get('config_language_id') . "' AND p.date_available <= NOW() AND p.status = '1'");
                $option_data = array();
                if (isset($order_product['option'])) {
                    foreach ($order_product['option'] as $product_option_id => $value) {
                        $option_query = $this->db->query("SELECT po.product_option_id, po.option_id, od.name, o.type FROM " . DB_PREFIX . "product_option po LEFT JOIN `" . DB_PREFIX . "option` o ON (po.option_id = o.option_id) LEFT JOIN " . DB_PREFIX . "option_description od ON (o.option_id = od.option_id) WHERE po.product_option_id = '" . (int)$product_option_id . "' AND po.product_id = '" . (int)$order_product['product_id'] . "' AND od.language_id = '" . (int)$this->config->get('config_language_id') . "'");
                        if ($option_query->num_rows) {
                            if ($option_query->row['type'] == 'select' || $option_query->row['type'] == 'radio') {
                                $option_value_query = $this->db->query("SELECT pov.option_value_id, ovd.name, pov.quantity, pov.subtract, pov.price, pov.price_prefix, pov.points, pov.points_prefix, pov.weight, pov.weight_prefix FROM " . DB_PREFIX . "product_option_value pov LEFT JOIN " . DB_PREFIX . "option_value ov ON (pov.option_value_id = ov.option_value_id) LEFT JOIN " . DB_PREFIX . "option_value_description ovd ON (ov.option_value_id = ovd.option_value_id) WHERE pov.product_option_value_id = '" . (int)$value . "' AND pov.product_option_id = '" . (int)$product_option_id . "' AND ovd.language_id = '" . (int)$this->config->get('config_language_id') . "'");
                                if ($option_value_query->num_rows) {
                                    $option_data[] = array(
                                        'product_option_id' => $product_option_id,
                                        'product_option_value_id' => $value,
                                        'option_id' => $option_query->row['option_id'],
                                        'option_value_id' => $option_value_query->row['option_value_id'],
                                        'name' => $option_query->row['name'],
                                        'value' => $option_value_query->row['name'],
                                        'type' => $option_query->row['type'],
                                        'quantity' => $option_value_query->row['quantity'],
                                        'subtract' => $option_value_query->row['subtract'],
                                        'price' => $option_value_query->row['price'],
                                        'price_prefix' => $option_value_query->row['price_prefix'],
                                        'points' => $option_value_query->row['points'],
                                        'points_prefix' => $option_value_query->row['points_prefix'],
                                        'weight' => $option_value_query->row['weight'],
                                        'weight_prefix' => $option_value_query->row['weight_prefix']
                                    );
                                }
                            } else {
                                if ($option_query->row['type'] == 'checkbox' && is_array($value)) {
                                    foreach ($value as $product_option_value_id) {
                                        $option_value_query = $this->db->query("SELECT pov.option_value_id, pov.quantity, pov.subtract, pov.price, pov.price_prefix, pov.points, pov.points_prefix, pov.weight, pov.weight_prefix, ovd.name FROM " . DB_PREFIX . "product_option_value pov LEFT JOIN " . DB_PREFIX . "option_value_description ovd ON (pov.option_value_id = ovd.option_value_id) WHERE pov.product_option_value_id = '" . (int)$product_option_value_id . "' AND pov.product_option_id = '" . (int)$product_option_id . "' AND ovd.language_id = '" . (int)$this->config->get('config_language_id') . "'");
                                        if ($option_value_query->num_rows) {
                                            $option_data[] = array(
                                                'product_option_id' => $product_option_id,
                                                'product_option_value_id' => $product_option_value_id,
                                                'option_id' => $option_query->row['option_id'],
                                                'option_value_id' => $option_value_query->row['option_value_id'],
                                                'name' => $option_query->row['name'],
                                                'value' => $option_value_query->row['name'],
                                                'type' => $option_query->row['type'],
                                                'quantity' => $option_value_query->row['quantity'],
                                                'subtract' => $option_value_query->row['subtract'],
                                                'price' => $option_value_query->row['price'],
                                                'price_prefix' => $option_value_query->row['price_prefix'],
                                                'points' => $option_value_query->row['points'],
                                                'points_prefix' => $option_value_query->row['points_prefix'],
                                                'weight' => $option_value_query->row['weight'],
                                                'weight_prefix' => $option_value_query->row['weight_prefix']
                                            );
                                        }
                                    }
                                }
                            }
                        }
                    }
                }
                $product_discount_query = $this->db->query("SELECT price FROM " . DB_PREFIX . "product_discount WHERE product_id = '" . (int)$order_product['product_id'] . "' AND customer_group_id = '" . $rwcsv->getIdenticalCustomerGroupId() . "' AND quantity <= '" . (int)$order_product['quantity'] . "' AND ((date_start = '0000-00-00' OR date_start < NOW()) AND (date_end = '0000-00-00' OR date_end > NOW())) ORDER BY quantity DESC, priority ASC, price ASC LIMIT 1");
                $product_special_query = $this->db->query("SELECT price FROM " . DB_PREFIX . "product_special WHERE product_id = '" . (int)$order_product['product_id'] . "' AND customer_group_id = '" . $rwcsv->getIdenticalCustomerGroupId() . "' AND ((date_start = '0000-00-00' OR date_start < NOW()) AND (date_end = '0000-00-00' OR date_end > NOW())) ORDER BY priority ASC, price ASC LIMIT 1");
                $rp = array();
                $rwcsv->system_library_cart($rp, $order_product['price'], $product_special_query->num_rows, $product_discount_query->num_rows, $product_query->row, $option_data, 0, $order_product['quantity']);
                $output['points'] += $rp['points'];
                $output['reward_cart'] += round($rp['reward'], $rwcsv->getSetting('ndp'));
            }
        }
        $output['reward_total'] = $rwcsv->getRewardTotalByCustomerId($data['customer_id']);
        if ($data['order_id']) {
            $order_use_reward = $this->db->query("SELECT SUM(points) AS total FROM `" . DB_PREFIX . "customer_reward` WHERE `order_id` = '" . (int)$data['order_id'] . "' AND `points` < '0'");
            if ($order_use_reward->num_rows) {
                $output['reward_total'] += abs($order_use_reward->row['total']);
            }
            $order_recived_reward = $this->db->query("SELECT SUM(points) AS total FROM `" . DB_PREFIX . "customer_reward` WHERE `order_id` = '" . (int)$data['order_id'] . "' AND `points` > '0'");
            if ($order_recived_reward->num_rows) {
                $output['reward_possibly'] = $output['reward_total'] - abs($order_recived_reward->row['total']);
                $output['reward_recived'] = abs($order_recived_reward->row['total']);
            } else {
                $output['reward_possibly'] = $output['reward_total'];
            }
            if ($output['reward_possibly'] < 0) {
                $output['reward_possibly'] = '0';
            }
        }
    }

    public function eventOrderProRecalculate($route, $input = null, $output = null)
    {
        if (($this->request->server['REQUEST_METHOD'] == 'POST') && isset($this->request->get['user_token']) && ($this->request->get['user_token'] == $this->session->data['user_token'])) {
            $order_id = (int)$this->request->get['order_id'];
            if ($order_id) {
                $this->rwcsv->pointUnconfirm($order_id);
            }
        }
    }

    public function eventOrderProRecalculateAfter()
    {
        $json = array();
        if (!empty($this->request->post['order_id']) && isset($this->request->post['order_status_id'])) {
            $this->load->model('checkout/order');
            $order_id = (int)$this->request->post['order_id'];
            $order_status_id = (int)$this->request->post['order_status_id'];
            $order_info = $this->rwcsv->getOrderInfo($order_id);
            $json['reward'] = 0;
            if ($order_info && $order_info['customer_id']) {
                $payment_code = '';
                if (!empty($this->request->post['payment_code'])) {
                    $payment_code = $this->request->post['payment_code'];
                }
                $json['reward'] += $this->rwcsv->calcRewardByPaymentCode($order_info['customer_id'], $payment_code, $order_info['customer_group_id'])['reward'];
                $shipping_code = '';
                if (!empty($this->request->post['shipping_code'])) {
                    $shipping_code = $this->request->post['shipping_code'];
                }
                $json['reward'] += $this->rwcsv->calcRewardByShippingCode($order_info['customer_id'], $shipping_code, $order_info['customer_group_id'])['reward'];
                if (in_array($order_status_id, array_merge($this->config->get('config_processing_status'), $this->config->get('config_complete_status'))) && isset($this->request->post['order_total'])) {
                    $order_totals = $this->request->post['order_total'];
                    foreach ($order_totals as $total) {
                        if ($total['code'] == 'reward') {
                            $points_use = $this->rwcsv->getOrderPointsUse($order_id);
                            if ($points_use) {
                                $this->rwcsv->pointConfirm($order_info['customer_id'], $points_use, $order_id);
                            }
                        }
                    }
                }
            }
        }
        $this->response->addHeader('Content-Type: application/json');
        $this->response->setOutput(json_encode($json));
    }
}
