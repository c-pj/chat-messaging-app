<?php
    class Profile{
        private $_db = null,
                $_data = null;

        public function __construct(){
            $this->_db = Database::get_instance();
        }

        public function send_profile_comment($message, $profile_user_id, $logged_user_id){
            $sql = "INSERT INTO profile_comments (message, timestamp, fk_profile_user_id, fk_sender_id) VALUES ('{$message}', now(), '{$profile_user_id}', '{$logged_user_id}')";

            if(!$this->_db->sql_raw($sql)){
                throw new Exception('Sending comment failed.');
            }

            return false;
        }

        public function count_profile_comments($uid){
            $sql = "SELECT COUNT(id) as id FROM profile_comments WHERE fk_profile_user_id = {$uid}";
            $data = $this->_db->sql_raw($sql);

            if($data->count()){
                $this->_data = $data->results();
                return $data;
            }

            return false;
        }

        public function paginate_profile_comments($uid, $current_page){
            $data = $this->count_profile_comments($uid);

            if($data->count()){
                $this->_data = $data->results();
                $qr_count = $this->data()[0]->id;
                $results_per_page = 10;
                $total_pages = array(
                    'total_pages' => ceil($qr_count/$results_per_page)
                );
                $table_row_range = ($current_page-1)*$results_per_page;

                $sql = "SELECT * FROM profile_comments WHERE fk_profile_user_id = {$uid} ORDER BY timestamp DESC LIMIT {$table_row_range}, {$results_per_page}";
                $data = $this->_db->sql_raw($sql);

                if($data->count()){
                    $this->_data = $data->results();
                    array_push($this->_data, $total_pages);
                    return $data;
                }
            }

        return false;
        }

        public function data(){
            return $this->_data;
        }

    }