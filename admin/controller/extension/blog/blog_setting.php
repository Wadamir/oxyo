<?php
class ControllerExtensionBlogBlogSetting extends Controller
{
    private $error = array();

    public function index()
    {

        if ((float)VERSION >= 3.0) {
            $token_prefix = 'user_token';
        } else {
            $token_prefix = 'token';
        }

        $this->load->language('blog/blog_setting');

        $this->document->setTitle($this->language->get('heading_title'));

        $this->load->model('extension/blog/blog_setting');

        $this->load->model('setting/setting');

        if (($this->request->server['REQUEST_METHOD'] == 'POST') && $this->validate()) {

            if ((float)VERSION >= 3.0) {
                // IF VERSION 3.X
                $this->model_extension_blog_blog_setting->saveBlogHomeKeyword('blogsetting', $this->request->post);
            } else {
                // IF VERSION 2.3
                $this->model_extension_blog_blog_setting->saveHomeKeyword('blogsetting', $this->request->post);
            }

            $this->model_setting_setting->editSetting('blogsetting', $this->request->post);

            $this->session->data['success'] = $this->language->get('text_success');

            $this->response->redirect($this->url->link('extension/blog/blog_setting', $token_prefix . '=' . $this->session->data[$token_prefix], true));
        }

        $data['heading_title'] = $this->language->get('heading_title');
        $data['heading_blog_home'] = $this->language->get('heading_blog_home');
        $data['heading_blog_listing'] = $this->language->get('heading_blog_listing');
        $data['heading_blog_listing_h'] = $this->language->get('heading_blog_listing_h');
        $data['heading_blog_post'] = $this->language->get('heading_blog_post');
        $data['heading_related'] = $this->language->get('heading_related');
        $data['heading_related_products'] = $this->language->get('heading_related_products');
        $data['heading_comments'] = $this->language->get('heading_comments');
        $data['heading_author'] = $this->language->get('heading_author');

        $data['text_yes'] = $this->language->get('text_yes');
        $data['text_no'] = $this->language->get('text_no');

        $data['entry_blog_setting_home_title'] = $this->language->get('entry_blog_setting_home_title');
        $data['entry_blog_setting_home_page_title'] = $this->language->get('entry_blog_setting_home_page_title');
        $data['entry_blog_setting_home_description'] = $this->language->get('entry_blog_setting_home_description');
        $data['entry_blog_setting_home_meta_description'] = $this->language->get('entry_blog_setting_home_meta_description');
        $data['entry_blog_setting_home_meta_keyword'] = $this->language->get('entry_blog_setting_home_meta_keyword');
        $data['entry_blog_setting_home_url'] = $this->language->get('entry_blog_setting_home_url');
        $data['entry_blog_setting_home_url_h'] = $this->language->get('entry_blog_setting_home_url_h');
        $data['entry_blog_setting_blogs_per_page'] = $this->language->get('entry_blog_setting_blogs_per_page');
        $data['entry_blog_setting_layout'] = $this->language->get('entry_blog_setting_layout');
        $data['entry_blog_setting_thumbs_w'] = $this->language->get('entry_blog_setting_thumbs_w');
        $data['entry_blog_setting_thumbs_h'] = $this->language->get('entry_blog_setting_thumbs_h');
        $data['entry_blog_setting_date_added'] = $this->language->get('entry_blog_setting_date_added');
        $data['entry_blog_setting_comments_count'] = $this->language->get('entry_blog_setting_comments_count');
        $data['entry_blog_setting_page_view'] = $this->language->get('entry_blog_setting_page_view');
        $data['entry_blog_setting_author'] = $this->language->get('entry_blog_setting_author');
        $data['entry_blog_setting_share'] = $this->language->get('entry_blog_setting_share');
        $data['entry_blog_setting_post_thumb'] = $this->language->get('entry_blog_setting_post_thumb');
        $data['entry_blog_setting_rel_characters'] = $this->language->get('entry_blog_setting_rel_characters');
        $data['entry_blog_setting_rel_blog_per_row'] = $this->language->get('entry_blog_setting_rel_blog_per_row');
        $data['entry_blog_setting_rel_thumb'] = $this->language->get('entry_blog_setting_rel_thumb');
        $data['entry_blog_setting_rel_thumbs_w'] = $this->language->get('entry_blog_setting_rel_thumbs_w');
        $data['entry_blog_setting_rel_thumbs_h'] = $this->language->get('entry_blog_setting_rel_thumbs_h');
        $data['entry_blog_setting_rel_prod_per_row'] = $this->language->get('entry_blog_setting_rel_prod_per_row');
        $data['entry_blog_setting_rel_prod_thumbs_size'] = $this->language->get('entry_blog_setting_rel_prod_thumbs_size');
        $data['entry_blog_setting_post_date_added'] = $this->language->get('entry_blog_setting_post_date_added');
        $data['entry_blog_setting_post_comments_count'] = $this->language->get('entry_blog_setting_post_comments_count');
        $data['entry_blog_setting_post_page_view'] = $this->language->get('entry_blog_setting_post_page_view');
        $data['entry_blog_setting_post_author'] = $this->language->get('entry_blog_setting_post_author');
        $data['entry_blog_setting_comment_per_page'] = $this->language->get('entry_blog_setting_comment_per_page');
        $data['entry_blog_setting_comment_approve'] = $this->language->get('entry_blog_setting_comment_approve');
        $data['entry_blog_setting_comment_approve_h'] = $this->language->get('entry_blog_setting_comment_approve_h');
        $data['entry_blog_setting_comment_notification'] = $this->language->get('entry_blog_setting_comment_notification');
        $data['entry_blog_setting_comment_notification_h'] = $this->language->get('entry_blog_setting_comment_notification_h');
        $data['entry_blog_setting_author_change'] = $this->language->get('entry_blog_setting_author_change');
        $data['entry_blog_setting_author_change_h'] = $this->language->get('entry_blog_setting_author_change_h');
        $data['entry_blog_setting_thumb_size'] = $this->language->get('entry_blog_setting_thumb_size');
        $data['entry_blog_setting_rel_thumbs'] = $this->language->get('entry_blog_setting_rel_thumbs');


        $data['button_save'] = $this->language->get('button_save');

        $data['token'] = $this->session->data[$token_prefix];

        if (isset($this->error['warning'])) {
            $data['error_warning'] = $this->error['warning'];
        } else {
            $data['error_warning'] = '';
        }

        $url = '';

        $data['breadcrumbs'] = array();

        $data['breadcrumbs'][] = array(
            'text'      => $this->language->get('text_home'),
            'href'      => $this->url->link('common/home', $token_prefix . '=' . $this->session->data[$token_prefix], true)
        );

        $data['breadcrumbs'][] = array(
            'text'      => $this->language->get('heading_title'),
            'href'      => $this->url->link('extension/blog/blog_setting', $token_prefix . '=' . $this->session->data[$token_prefix] . $url, true)
        );

        if (isset($this->session->data['success'])) {
            $data['success'] = $this->session->data['success'];

            unset($this->session->data['success']);
        } else {
            $data['success'] = '';
        }

        $data['action'] = $this->url->link('extension/blog/blog_setting', $token_prefix . '=' . $this->session->data[$token_prefix], true);

        $this->load->model('localisation/language');

        $data['languages'] = $this->model_localisation_language->getLanguages();

        $this->load->model('setting/store');

        $data['stores'] = array();

        $data['stores'][] = array(
            'store_id' => 0,
            'name'     => $this->language->get('text_default')
        );

        $stores = $this->model_setting_store->getStores();

        foreach ($stores as $store) {
            $data['stores'][] = array(
                'store_id' => $store['store_id'],
                'name'     => $store['name']
            );
        }


        if ((float)VERSION >= 3.0) {
            // IF VERSION 3.X
            if (isset($this->request->post['blog_home_seo_url'])) {
                $data['blog_home_seo_url'] = $this->request->post['blog_home_seo_url'];
            } else {
                $data['blog_home_seo_url'] = $this->model_extension_blog_blog_setting->getBlogHomeSeoUrls();
            }
        } else {
            // IF VERSION 2.3
            $home_url = $this->model_extension_blog_blog_setting->getHomeKeyword();
            if (isset($this->request->post['blog_home_url'])) {
                $data['blog_home_url'] = $this->request->post['blog_home_url'];
            } else if (isset($home_url['keyword'])) {
                $data['blog_home_url'] = $home_url['keyword'];
            } else {
                $data['blog_home_url'] = false;
            }
        }

        if (isset($this->request->post['blog_setting_home_title'])) {
            $data['blog_setting_home_title'] = $this->request->post['blog_setting_home_title'];
        } else {
            $data['blog_setting_home_title'] = $this->config->get('blog_setting_home_title');
        }

        if (isset($this->request->post['blog_setting_home_page_title'])) {
            $data['blog_setting_home_page_title'] = $this->request->post['blog_setting_home_page_title'];
        } else {
            $data['blog_setting_home_page_title'] = $this->config->get('blog_setting_home_page_title');
        }

        if (isset($this->request->post['blog_setting_home_description'])) {
            $data['blog_setting_home_description'] = $this->request->post['blog_setting_home_description'];
        } else {
            $data['blog_setting_home_description'] = $this->config->get('blog_setting_home_description');
        }

        if (isset($this->request->post['blog_setting_home_meta_description'])) {
            $data['blog_setting_home_meta_description'] = $this->request->post['blog_setting_home_meta_description'];
        } else {
            $data['blog_setting_home_meta_description'] = $this->config->get('blog_setting_home_meta_description');
        }

        if (isset($this->request->post['blog_setting_home_meta_keyword'])) {
            $data['blog_setting_home_meta_keyword'] = $this->request->post['blog_setting_home_meta_keyword'];
        } else {
            $data['blog_setting_home_meta_keyword'] = $this->config->get('blog_setting_home_meta_keyword');
        }

        if (isset($this->request->post['blog_setting_blogs_per_page'])) {
            $data['blog_setting_blogs_per_page'] = $this->request->post['blog_setting_blogs_per_page'];
        } elseif ($this->config->has('blog_setting_blogs_per_page')) {
            $data['blog_setting_blogs_per_page'] = $this->config->get('blog_setting_blogs_per_page');
        } else {
            $data['blog_setting_blogs_per_page'] = 5;
        }

        if (isset($this->request->post['blog_setting_layout'])) {
            $data['blog_setting_layout'] = $this->request->post['blog_setting_layout'];
        } elseif ($this->config->has('blog_setting_layout')) {
            $data['blog_setting_layout'] = $this->config->get('blog_setting_layout');
        } else {
            $data['blog_setting_layout'] = 1;
        }

        if (isset($this->request->post['blog_setting_thumbs_w'])) {
            $data['blog_setting_thumbs_w'] = $this->request->post['blog_setting_thumbs_w'];
        } elseif ($this->config->has('blog_setting_thumbs_w')) {
            $data['blog_setting_thumbs_w'] = $this->config->get('blog_setting_thumbs_w');
        } else {
            $data['blog_setting_thumbs_w'] = 1140;
        }

        if (isset($this->request->post['blog_setting_thumbs_h'])) {
            $data['blog_setting_thumbs_h'] = $this->request->post['blog_setting_thumbs_h'];
        } elseif ($this->config->has('blog_setting_thumbs_h')) {
            $data['blog_setting_thumbs_h'] = $this->config->get('blog_setting_thumbs_h');
        } else {
            $data['blog_setting_thumbs_h'] = 700;
        }

        if (isset($this->request->post['blog_setting_post_thumbs_w'])) {
            $data['blog_setting_post_thumbs_w'] = $this->request->post['blog_setting_post_thumbs_w'];
        } elseif ($this->config->has('blog_setting_post_thumbs_w')) {
            $data['blog_setting_post_thumbs_w'] = $this->config->get('blog_setting_post_thumbs_w');
        } else {
            $data['blog_setting_post_thumbs_w'] = 1140;
        }

        if (isset($this->request->post['blog_setting_post_thumbs_h'])) {
            $data['blog_setting_post_thumbs_h'] = $this->request->post['blog_setting_post_thumbs_h'];
        } elseif ($this->config->has('blog_setting_post_thumbs_h')) {
            $data['blog_setting_post_thumbs_h'] = $this->config->get('blog_setting_post_thumbs_h');
        } else {
            $data['blog_setting_post_thumbs_h'] = 700;
        }

        if (isset($this->request->post['blog_setting_date_added'])) {
            $data['blog_setting_date_added'] = $this->request->post['blog_setting_date_added'];
        } elseif ($this->config->has('blog_setting_date_added')) {
            $data['blog_setting_date_added'] = $this->config->get('blog_setting_date_added');
        } else {
            $data['blog_setting_date_added'] = 1;
        }

        if (isset($this->request->post['blog_setting_comments_count'])) {
            $data['blog_setting_comments_count'] = $this->request->post['blog_setting_comments_count'];
        } elseif ($this->config->has('blog_setting_comments_count')) {
            $data['blog_setting_comments_count'] = $this->config->get('blog_setting_comments_count');
        } else {
            $data['blog_setting_comments_count'] = 1;
        }

        if (isset($this->request->post['blog_setting_page_view'])) {
            $data['blog_setting_page_view'] = $this->request->post['blog_setting_page_view'];
        } elseif ($this->config->has('blog_setting_page_view')) {
            $data['blog_setting_page_view'] = $this->config->get('blog_setting_page_view');
        } else {
            $data['blog_setting_page_view'] = 1;
        }

        if (isset($this->request->post['blog_setting_author'])) {
            $data['blog_setting_author'] = $this->request->post['blog_setting_author'];
        } elseif ($this->config->has('blog_setting_author')) {
            $data['blog_setting_author'] = $this->config->get('blog_setting_author');
        } else {
            $data['blog_setting_author'] = 1;
        }

        if (isset($this->request->post['blog_setting_share'])) {
            $data['blog_setting_share'] = $this->request->post['blog_setting_share'];
        } elseif ($this->config->has('blog_setting_share')) {
            $data['blog_setting_share'] = $this->config->get('blog_setting_share');
        } else {
            $data['blog_setting_share'] = 1;
        }

        if (isset($this->request->post['blog_setting_post_thumb'])) {
            $data['blog_setting_post_thumb'] = $this->request->post['blog_setting_post_thumb'];
        } elseif ($this->config->has('blog_setting_post_thumb')) {
            $data['blog_setting_post_thumb'] = $this->config->get('blog_setting_post_thumb');
        } else {
            $data['blog_setting_post_thumb'] = 1;
        }

        if (isset($this->request->post['blog_setting_rel_characters'])) {
            $data['blog_setting_rel_characters'] = $this->request->post['blog_setting_rel_characters'];
        } elseif ($this->config->has('blog_setting_rel_characters')) {
            $data['blog_setting_rel_characters'] = $this->config->get('blog_setting_rel_characters');
        } else {
            $data['blog_setting_rel_characters'] = 100;
        }

        if (isset($this->request->post['blog_setting_rel_blog_per_row'])) {
            $data['blog_setting_rel_blog_per_row'] = $this->request->post['blog_setting_rel_blog_per_row'];
        } elseif ($this->config->has('blog_setting_rel_blog_per_row')) {
            $data['blog_setting_rel_blog_per_row'] = $this->config->get('blog_setting_rel_blog_per_row');
        } else {
            $data['blog_setting_rel_blog_per_row'] = 2;
        }

        if (isset($this->request->post['blog_setting_rel_thumb'])) {
            $data['blog_setting_rel_thumb'] = $this->request->post['blog_setting_rel_thumb'];
        } elseif ($this->config->has('blog_setting_rel_thumb')) {
            $data['blog_setting_rel_thumb'] = $this->config->get('blog_setting_rel_thumb');
        } else {
            $data['blog_setting_rel_thumb'] = 1;
        }

        if (isset($this->request->post['blog_setting_rel_thumbs_w'])) {
            $data['blog_setting_rel_thumbs_w'] = $this->request->post['blog_setting_rel_thumbs_w'];
        } elseif ($this->config->has('blog_setting_rel_thumbs_w')) {
            $data['blog_setting_rel_thumbs_w'] = $this->config->get('blog_setting_rel_thumbs_w');
        } else {
            $data['blog_setting_rel_thumbs_w'] = 570;
        }

        if (isset($this->request->post['blog_setting_rel_thumbs_h'])) {
            $data['blog_setting_rel_thumbs_h'] = $this->request->post['blog_setting_rel_thumbs_h'];
        } elseif ($this->config->has('blog_setting_rel_thumbs_h')) {
            $data['blog_setting_rel_thumbs_h'] = $this->config->get('blog_setting_rel_thumbs_h');
        } else {
            $data['blog_setting_rel_thumbs_h'] = 350;
        }

        if (isset($this->request->post['blog_setting_rel_prod_width'])) {
            $data['blog_setting_rel_prod_width'] = $this->request->post['blog_setting_rel_prod_width'];
        } elseif ($this->config->has('blog_setting_rel_prod_width')) {
            $data['blog_setting_rel_prod_width'] = $this->config->get('blog_setting_rel_prod_width');
        } else {
            $data['blog_setting_rel_prod_width'] = 262;
        }

        if (isset($this->request->post['blog_setting_rel_prod_height'])) {
            $data['blog_setting_rel_prod_height'] = $this->request->post['blog_setting_rel_prod_height'];
        } elseif ($this->config->has('blog_setting_rel_prod_height')) {
            $data['blog_setting_rel_prod_height'] = $this->config->get('blog_setting_rel_prod_height');
        } else {
            $data['blog_setting_rel_prod_height'] = 334;
        }

        if (isset($this->request->post['blog_setting_rel_prod_per_row'])) {
            $data['blog_setting_rel_prod_per_row'] = $this->request->post['blog_setting_rel_prod_per_row'];
        } elseif ($this->config->has('blog_setting_rel_prod_per_row')) {
            $data['blog_setting_rel_prod_per_row'] = $this->config->get('blog_setting_rel_prod_per_row');
        } else {
            $data['blog_setting_rel_prod_per_row'] = 3;
        }

        if (isset($this->request->post['blog_setting_post_date_added'])) {
            $data['blog_setting_post_date_added'] = $this->request->post['blog_setting_post_date_added'];
        } elseif ($this->config->has('blog_setting_post_date_added')) {
            $data['blog_setting_post_date_added'] = $this->config->get('blog_setting_post_date_added');
        } else {
            $data['blog_setting_post_date_added'] = 1;
        }

        if (isset($this->request->post['blog_setting_post_comments_count'])) {
            $data['blog_setting_post_comments_count'] = $this->request->post['blog_setting_post_comments_count'];
        } elseif ($this->config->has('blog_setting_post_comments_count')) {
            $data['blog_setting_post_comments_count'] = $this->config->get('blog_setting_post_comments_count');
        } else {
            $data['blog_setting_post_comments_count'] = 1;
        }

        if (isset($this->request->post['blog_setting_post_page_view'])) {
            $data['blog_setting_post_page_view'] = $this->request->post['blog_setting_post_page_view'];
        } elseif ($this->config->has('blog_setting_post_page_view')) {
            $data['blog_setting_post_page_view'] = $this->config->get('blog_setting_post_page_view');
        } else {
            $data['blog_setting_post_page_view'] = 1;
        }

        if (isset($this->request->post['blog_setting_post_author'])) {
            $data['blog_setting_post_author'] = $this->request->post['blog_setting_post_author'];
        } elseif ($this->config->has('blog_setting_post_author')) {
            $data['blog_setting_post_author'] = $this->config->get('blog_setting_post_author');
        } else {
            $data['blog_setting_post_author'] = 1;
        }

        if (isset($this->request->post['blog_setting_comment_per_page'])) {
            $data['blog_setting_comment_per_page'] = $this->request->post['blog_setting_comment_per_page'];
        } elseif ($this->config->has('blog_setting_comment_per_page')) {
            $data['blog_setting_comment_per_page'] = $this->config->get('blog_setting_comment_per_page');
        } else {
            $data['blog_setting_comment_per_page'] = 5;
        }

        if (isset($this->request->post['blog_setting_comment_approve'])) {
            $data['blog_setting_comment_approve'] = $this->request->post['blog_setting_comment_approve'];
        } elseif ($this->config->has('blog_setting_comment_approve')) {
            $data['blog_setting_comment_approve'] = $this->config->get('blog_setting_comment_approve');
        } else {
            $data['blog_setting_comment_approve'] = 1;
        }

        if (isset($this->request->post['blog_setting_comment_notification'])) {
            $data['blog_setting_comment_notification'] = $this->request->post['blog_setting_comment_notification'];
        } elseif ($this->config->has('blog_setting_comment_notification')) {
            $data['blog_setting_comment_notification'] = $this->config->get('blog_setting_comment_notification');
        } else {
            $data['blog_setting_comment_notification'] = 1;
        }

        if (isset($this->request->post['blog_setting_author_change'])) {
            $data['blog_setting_author_change'] = $this->request->post['blog_setting_author_change'];
        } elseif ($this->config->has('blog_setting_author_change')) {
            $data['blog_setting_author_change'] = $this->config->get('blog_setting_author_change');
        } else {
            $data['blog_setting_author_change'] = 1;
        }

        /////////////////////////


        $sql = "CREATE TABLE IF NOT EXISTS `" . DB_PREFIX . "blog` ( ";
        $sql .= "`blog_id` int(11) NOT NULL AUTO_INCREMENT, ";
        $sql .= "`allow_comment` int(1) NOT NULL DEFAULT '1', ";
        $sql .= "`count_read` int(11) NOT NULL DEFAULT '0', ";
        $sql .= "`sort_order` int(3) NOT NULL, ";
        $sql .= "`status` int(1) NOT NULL DEFAULT '1', ";
        $sql .= "`author` varchar(255) CHARACTER SET utf8 COLLATE utf8_bin DEFAULT NULL, ";
        $sql .= "`date_added` datetime NOT NULL DEFAULT '0000-00-00 00:00:00', ";
        $sql .= "`image` varchar(255) CHARACTER SET utf8 COLLATE utf8_bin DEFAULT NULL, ";
        $sql .= "PRIMARY KEY (`blog_id`) ";
        $sql .= ") ENGINE=MyISAM  DEFAULT CHARSET=latin1 AUTO_INCREMENT=16 ; ";
        $this->db->query($sql);

        $sql = "CREATE TABLE IF NOT EXISTS `" . DB_PREFIX . "blog_category` ( ";
        $sql .= "`blog_category_id` int(11) NOT NULL AUTO_INCREMENT, ";
        $sql .= "`parent_id` int(11) NOT NULL DEFAULT '0', ";
        $sql .= "`sort_order` int(3) NOT NULL DEFAULT '0', ";
        $sql .= "`date_added` datetime NOT NULL DEFAULT '0000-00-00 00:00:00', ";
        $sql .= "`status` int(1) NOT NULL DEFAULT '1', ";
        $sql .= "PRIMARY KEY (`blog_category_id`) ";
        $sql .= ") ENGINE=MyISAM  DEFAULT CHARSET=utf8 COLLATE=utf8_bin AUTO_INCREMENT=49 ; ";
        $this->db->query($sql);

        $sql = "CREATE TABLE IF NOT EXISTS `" . DB_PREFIX . "blog_category_description` ( ";
        $sql .= "`blog_category_id` int(11) NOT NULL, ";
        $sql .= "`language_id` int(11) NOT NULL, ";
        $sql .= "`name` varchar(255) COLLATE utf8_bin NOT NULL DEFAULT '', ";
        $sql .= "`page_title` varchar(255) COLLATE utf8_bin NOT NULL DEFAULT '', ";
        $sql .= "`meta_keywords` varchar(255) COLLATE utf8_bin NOT NULL, ";
        $sql .= "`meta_description` varchar(255) COLLATE utf8_bin NOT NULL, ";
        $sql .= "`description` text COLLATE utf8_bin NOT NULL, ";
        $sql .= "PRIMARY KEY (`blog_category_id`,`language_id`), ";
        $sql .= "KEY `name` (`name`) ";
        $sql .= ") ENGINE=MyISAM DEFAULT CHARSET=utf8 COLLATE=utf8_bin; ";
        $this->db->query($sql);

        $sql = "CREATE TABLE IF NOT EXISTS `" . DB_PREFIX . "blog_category_to_layout` ( ";
        $sql .= "`blog_category_id` int(11) NOT NULL, ";
        $sql .= "`store_id` int(11) NOT NULL, ";
        $sql .= "`layout_id` int(11) NOT NULL, ";
        $sql .= "PRIMARY KEY (`blog_category_id`,`store_id`) ";
        $sql .= ") ENGINE=MyISAM DEFAULT CHARSET=utf8 COLLATE=utf8_bin; ";
        $this->db->query($sql);

        $sql = "CREATE TABLE IF NOT EXISTS `" . DB_PREFIX . "blog_category_to_store` ( ";
        $sql .= "`blog_category_id` int(11) NOT NULL, ";
        $sql .= "`store_id` int(11) NOT NULL, ";
        $sql .= "PRIMARY KEY (`blog_category_id`,`store_id`) ";
        $sql .= ") ENGINE=MyISAM DEFAULT CHARSET=utf8 COLLATE=utf8_bin; ";
        $this->db->query($sql);

        $sql = "CREATE TABLE IF NOT EXISTS `" . DB_PREFIX . "blog_comment` ( ";
        $sql .= "`blog_comment_id` int(11) NOT NULL AUTO_INCREMENT, ";
        $sql .= "`blog_id` int(11) NOT NULL DEFAULT '0', ";
        $sql .= "`name` varchar(255) CHARACTER SET utf8 COLLATE utf8_bin NOT NULL, ";
        $sql .= "`email` varchar(255) CHARACTER SET utf8 COLLATE utf8_bin NOT NULL, ";
        $sql .= "`comment` text CHARACTER SET utf8 COLLATE utf8_bin NOT NULL, ";
        $sql .= "`date_added` datetime DEFAULT '0000-00-00 00:00:00', ";
        $sql .= "`status` int(1) NOT NULL DEFAULT '1', ";
        $sql .= "PRIMARY KEY (`blog_comment_id`) ";
        $sql .= ") ENGINE=MyISAM  DEFAULT CHARSET=latin1 AUTO_INCREMENT=21 ; ";
        $this->db->query($sql);

        $sql = "CREATE TABLE IF NOT EXISTS `" . DB_PREFIX . "blog_description` ( ";
        $sql .= "`blog_id` int(11) NOT NULL, ";
        $sql .= "`language_id` int(11) NOT NULL, ";
        $sql .= "`title` varchar(128) CHARACTER SET utf8 COLLATE utf8_bin NOT NULL, ";
        $sql .= "`page_title` varchar(255) CHARACTER SET utf8 COLLATE utf8_bin NOT NULL, ";
        $sql .= "`meta_keyword` varchar(255) CHARACTER SET utf8 COLLATE utf8_bin NOT NULL, ";
        $sql .= "`meta_description` varchar(255) CHARACTER SET utf8 COLLATE utf8_bin NOT NULL, ";
        $sql .= "`short_description` text CHARACTER SET utf8 COLLATE utf8_bin NOT NULL, ";
        $sql .= "`description` text CHARACTER SET utf8 COLLATE utf8_bin NOT NULL, ";
        $sql .= "`tags` varchar(255) CHARACTER SET utf8 COLLATE utf8_bin NOT NULL ";
        $sql .= ") ENGINE=MyISAM DEFAULT CHARSET=utf8 COLLATE=utf8_bin; ";
        $this->db->query($sql);

        $sql = "CREATE TABLE IF NOT EXISTS `" . DB_PREFIX . "blog_related` ( ";
        $sql .= "`parent_blog_id` int(11) NOT NULL DEFAULT '0', ";
        $sql .= "`child_blog_id` int(11) NOT NULL DEFAULT '0' ";
        $sql .= ") ENGINE=MyISAM DEFAULT CHARSET=latin1; ";
        $this->db->query($sql);

        $sql = "CREATE TABLE IF NOT EXISTS `" . DB_PREFIX . "blog_to_category` ( ";
        $sql .= "`blog_id` int(11) NOT NULL, ";
        $sql .= "`blog_category_id` int(11) NOT NULL, ";
        $sql .= "PRIMARY KEY (`blog_id`,`blog_category_id`) ";
        $sql .= ") ENGINE=MyISAM DEFAULT CHARSET=utf8 COLLATE=utf8_bin; ";
        $this->db->query($sql);

        $sql = "CREATE TABLE IF NOT EXISTS `" . DB_PREFIX . "blog_to_layout` ( ";
        $sql .= "`blog_id` int(11) NOT NULL, ";
        $sql .= "`store_id` int(11) NOT NULL, ";
        $sql .= "`layout_id` int(11) NOT NULL, ";
        $sql .= "PRIMARY KEY (`blog_id`,`store_id`) ";
        $sql .= ") ENGINE=MyISAM DEFAULT CHARSET=utf8 COLLATE=utf8_bin; ";
        $this->db->query($sql);

        $sql = "CREATE TABLE IF NOT EXISTS `" . DB_PREFIX . "blog_related_products` ( ";
        $sql .= "`blog_id` int(11) NOT NULL, ";
        $sql .= "`related_id` int(11) NOT NULL, ";
        $sql .= "PRIMARY KEY (`blog_id`,`related_id`) ";
        $sql .= ") ENGINE=MyISAM DEFAULT CHARSET=utf8 COLLATE=utf8_bin; ";
        $this->db->query($sql);

        $sql = "CREATE TABLE IF NOT EXISTS `" . DB_PREFIX . "blog_to_store` ( ";
        $sql .= "`blog_id` int(11) NOT NULL, ";
        $sql .= "`store_id` int(11) NOT NULL ";
        $sql .= ") ENGINE=MyISAM DEFAULT CHARSET=latin1; ";
        $this->db->query($sql);

        ////////////////////////////////////////

        $data['header'] = $this->load->controller('common/header');
        $data['column_left'] = $this->load->controller('common/column_left');
        $data['footer'] = $this->load->controller('common/footer');

        $this->response->setOutput($this->load->view('extension/blog/blog_setting', $data));
    }

    private function validate()
    {
        if (!$this->user->hasPermission('modify', 'extension/blog/blog_setting')) {
            $this->error['warning'] = $this->language->get('error_permission');
        }

        return !$this->error;
    }
}
