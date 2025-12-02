<?php
    class URLHandler{
        private $_db = null,
                $_data = null;

        public function __construct(){
            $this->_db = Database::get_instance();
        }

        public function append_GET_query($GET_query_string, $page_number){
            $url = URL_CURRENT;
            $url_parts = parse_url($url);

            if(isset($url_parts['query'])){
                parse_str($url_parts['query'], $params);
            }else{
                $params = array();
            }

            $params[$GET_query_string] = $page_number;
            $url_parts['query'] = http_build_query($params);
            $new_url = $url_parts['scheme'].'://'.$url_parts['host'].$url_parts['path'].'?'.$url_parts['query'];

            return $new_url;
        }

        public function data(){
            return $this->_data;
        }

    }