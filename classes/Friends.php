<?php
    class Friends{
        private $_db = null,
                $_data = null;

        public function __construct(){
            $this->_db = Database::get_instance();
        }

        public function add_friend($logged_user_id, $profile_user_id, $friendship_status){
            $sql = "INSERT INTO friends (fk_friend_1_id, fk_friend_2_id, friendship_status)
                        SELECT {$logged_user_id}, {$profile_user_id}, {$friendship_status}
                        WHERE NOT EXISTS 
                            (SELECT fk_friend_1_id, fk_friend_2_id 
                             FROM friends 
                             WHERE fk_friend_1_id = {$logged_user_id} AND fk_friend_2_id = {$profile_user_id})";
            if(!$this->_db->sql_raw($sql)){
                throw new Exception('Friend request failed.');
            }
        }

        public function get_friendship_status($logged_user_id, $profile_user_id){
            $sql = "SELECT * FROM friends WHERE fk_friend_1_id = {$logged_user_id} AND fk_friend_2_id = {$profile_user_id}
                        UNION
                        SELECT * FROM friends WHERE fk_friend_2_id = {$logged_user_id} AND fk_friend_1_id = {$profile_user_id}";
            $data = $this->_db->sql_raw($sql);

            if($data->count()){
                $this->_data = $data->first_result();
                return $data;
            }

            return false;
        }

        public function update_friendship_status($logged_user_id, $requester_user_id, $friendship_status){
            $sql = "UPDATE friends SET friendship_status = {$friendship_status} WHERE fk_friend_1_id = {$requester_user_id} AND fk_friend_2_id = {$logged_user_id}";

            if(!$this->_db->sql_raw($sql)){
                throw new Exception('Updating friendship failed.');
            }
        }

        public function delete_relationship($user_id_1, $user_id_2){
            $sql = "DELETE FROM friends WHERE (fk_friend_1_id = {$user_id_2} AND fk_friend_2_id = {$user_id_1}) OR 
                     (fk_friend_2_id = {$user_id_2} AND fk_friend_1_id = {$user_id_1})";

            if(!$this->_db->sql_raw($sql)){
                throw new Exception('Updating friendship failed.');
            }
        }

        public function get_friends($user_id, $status){
            $sql = "SELECT fk_friend_1_id FROM friends WHERE fk_friend_2_id = {$user_id} AND friendship_status = {$status}
                        UNION
                        SELECT fk_friend_2_id FROM friends WHERE fk_friend_1_id = {$user_id} AND friendship_status = {$status}";
            $data = $this->_db->sql_raw($sql);

            if($data->count()){
                $this->_data = $data->results();

                $data_str = $this->_db->json_decode_and_concatenate_id($data);
                $sql = "SELECT * FROM users WHERE id = {$data_str}";
                $data = $this->_db->sql_raw($sql);
            }

            if($data->count()){
                $this->_data = $data->results();
                return $data;
            }

            return false;
        }

        public function get_pending_sent_requests($user_id, $status){
            $sql = "SELECT fk_friend_2_id FROM friends WHERE fk_friend_1_id = {$user_id} AND friendship_status = {$status}";
            $data = $this->_db->sql_raw($sql);

            if($data->count()){
                $this->_data = $data->results();

                $data_str = $this->_db->json_decode_and_concatenate_id($data);
                $sql = "SELECT * FROM users WHERE id = {$data_str}";
                $data = $this->_db->sql_raw($sql);
            }

            if($data->count()){
                $this->_data = $data->results();
                return $data;
            }

            return false;
        }

        public function get_friend_requester_ids($logged_user_id){
            $sql = "SELECT fk_friend_1_id FROM friends WHERE fk_friend_2_id = {$logged_user_id} AND friendship_status = 2";
            $data = $this->_db->sql_raw($sql);

            if($data->count()){
                $this->_data = $data->results();
                return $data;
            }

            return false;
        }

        public function get_friend_requester_details($table, $requester_ids){
            $sql = "SELECT * FROM {$table} WHERE id = {$requester_ids}";
            $data = $this->_db->sql_raw($sql);

            if($data->count()){
                $this->_data = $data->results();
                return $data;
            }

            return false;
        }

        public function unfriend_user($logged_user_id, $unfriend_recipient_id){
            $data = $this->get_friendship_status($logged_user_id, $unfriend_recipient_id);
            $friendship_id = $data->first_result()->id;

            $sql = "DELETE FROM friends WHERE (id = {$friendship_id})";

            if(!$this->_db->sql_raw($sql)){
                throw new Exception('Deleting friendship failed.');
            }
        }

        public function data(){
            return $this->_data;
        }

    }