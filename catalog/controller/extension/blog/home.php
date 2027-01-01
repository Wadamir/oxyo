<?php
class ControllerExtensionBlogHome extends Controller
{
    private $error = array();

    public function index()
    {

        $this->language->load('blog/blog');

        $this->load->model('extension/blog/blog');

        $this->load->model('tool/image');

        $limit = (int)$this->config->get('blog_setting_blogs_per_page');
        if ($limit < 1) {
            $limit = 5;
        }
        $img_width = (int)$this->config->get('blog_setting_thumbs_w');
        $img_height = (int)$this->config->get('blog_setting_thumbs_h');
        if ($img_width < 1) {
            $img_width = 1140;
        }
        if ($img_height < 1) {
            $img_height = 700;
        }
        $data['date_added_status'] = $this->config->get('blog_setting_date_added');
        $data['comments_count_status'] = $this->config->get('blog_setting_comments_count');
        $data['page_view_status'] = $this->config->get('blog_setting_page_view');
        $data['author_status'] = $this->config->get('blog_setting_author');
        $data['list_columns'] = (int)$this->config->get('blog_setting_layout');
        if ($data['list_columns'] < 1) {
            $data['list_columns'] = 1;
        }

        $data['breadcrumbs'] = array();

        $data['breadcrumbs'][] = array(
            'text'      => $this->language->get('text_home'),
            'href'      => $this->url->link('common/home')
        );

        $data['breadcrumbs'][] = array(
            'text'      => $this->language->get('text_blog'),
            'href'      => $this->url->link('extension/blog/home')
        );

        if (isset($this->request->get['page'])) {
            $page = $this->request->get['page'];
        } else {
            $page = 1;
        }

        $pagefix = ($page - 1) * $limit;

        if ($pagefix < 1) {
            $pagefix = 0;
        }

        if (isset($this->request->get['tag'])) {
            $filter_tag = $this->request->get['tag'];
        } else {
            $filter_tag = '';
        }

        $data['blogs'] = array();

        $filter_data = array(
            'start' => ($page - 1) * $limit,
            'limit' => $limit,
            'filter_tag'  => $filter_tag,
        );


        $blog_total = $this->model_extension_blog_blog->getTotalBlogs($filter_data);

        $results = $this->model_extension_blog_blog->getBlogs($filter_data, $pagefix, $limit);


        foreach ($results as $result) {

            if ($result['tags']) {
                $tags = explode(',', $result['tags']);
            } else {
                $tags = false;
            }

            $data['blogs'][] = array(
                'count_read'         => $result['count_read'],
                'comment_total'     => $this->model_extension_blog_blog->getTotalCommentsByBlogId($result['blog_id']),
                'blog_id'             => $result['blog_id'],
                'tags'                 => $tags,
                'title'             => $result['title'],
                'short_description' => html_entity_decode($result['short_description'], ENT_QUOTES, 'UTF-8'),
                'date_added_full'     => $result['date_added'],
                'author'             => $result['author'],
                'image'               => $this->model_tool_image->resize($result['image'], $img_width, $img_height),
                'href'                 => $this->url->link('extension/blog/blog', 'blog_id=' . $result['blog_id'])
            );
        }

        // Home page title
        $language_id = (int)$this->config->get('config_language_id');
        $blog_page_title = $this->config->get('blog_setting_home_page_title');
        if (is_array($blog_page_title) && !empty($blog_page_title[$language_id])) {
            $this->document->setTitle($blog_page_title[$language_id]);
        } else {
            $this->document->setTitle($this->language->get('text_blog'));
        }

        // Home title
        $blog_title = $this->config->get('blog_setting_home_title');
        if (is_array($blog_title) && !empty($blog_title[$language_id])) {
            $data['heading_title'] = $blog_title[$language_id];
        } else {
            $data['heading_title'] = $this->language->get('text_blog');
        }

        // Home description
        $blog_description = $this->config->get('blog_setting_home_description');
        $description_text = is_array($blog_description) && isset($blog_description[$language_id]) ? $blog_description[$language_id] : '';
        if (empty($description_text) || ($description_text == '&lt;p&gt;&lt;br&gt;&lt;/p&gt;')) {
            $data['description'] = false;
        } else {
            $data['description'] = html_entity_decode($description_text, ENT_QUOTES, 'UTF-8');
        }

        // If searched on a blog tag
        if ($filter_tag) {
            $data['heading_title'] = $this->language->get('text_filter_by') . $filter_tag;
            $this->document->setTitle($this->language->get('text_filter_by') . $filter_tag);
            $data['description'] = false;
        }

        $blog_page_meta_description = $this->config->get('blog_setting_home_meta_description');
        if (is_array($blog_page_meta_description) && !empty($blog_page_meta_description[$language_id])) {
            $this->document->setDescription($blog_page_meta_description[$language_id]);
        }

        $blog_page_meta_keyword = $this->config->get('blog_setting_home_meta_keyword');
        if (is_array($blog_page_meta_keyword) && !empty($blog_page_meta_keyword[$language_id])) {
            $this->document->setKeywords($blog_page_meta_keyword[$language_id]);
        }

        $data['text_posted_on'] = $this->language->get('text_posted_on');
        $data['text_read'] = $this->language->get('text_read');
        $data['text_posted_by'] = $this->language->get('text_posted_by');
        $data['text_comments'] = $this->language->get('text_comments');
        $data['text_no_blog_posts'] = $this->language->get('text_no_blog_posts');
        $data['text_read_more'] = $this->language->get('text_read_more');

        $url = '';

        /*if (isset($this->request->get['page'])) {
			$url .= '&page=' . $this->request->get['page'];
		}*/

        if (isset($this->request->get['tag'])) {
            $url .= '&tag=' . $filter_tag;
        }

        $pagination = new Pagination();
        $pagination->total = $blog_total;
        $pagination->page = $page;
        $pagination->limit = $this->config->get('blog_setting_blogs_per_page');
        if (empty($pagination->limit)) {
            $pagination->limit = 5;
        }
        $pagination->text = $this->language->get('text_pagination');
        $pagination->url = $this->url->link('extension/blog/home', $url . '&page={page}');

        $data['pagination'] = $pagination->render();

        $data['results'] = sprintf($this->language->get('text_pagination'), ($blog_total) ? ($pagefix) + 1 : 0, ((($page - 1) * $limit) > ($blog_total - $limit)) ? $blog_total : (($pagefix) + $limit), $blog_total, ceil($blog_total / $limit));

        $data['column_left'] = $this->load->controller('common/column_left');
        $data['column_right'] = $this->load->controller('common/column_right');
        $data['content_top'] = $this->load->controller('common/content_top');
        $data['content_bottom'] = $this->load->controller('common/content_bottom');
        $data['footer'] = $this->load->controller('common/footer');
        $data['header'] = $this->load->controller('common/header');

        $this->response->setOutput($this->load->view('blog/blog_home', $data));
    }
}
