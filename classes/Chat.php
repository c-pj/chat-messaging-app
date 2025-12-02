<?php
    class Chat{
        private $_db = null,
                $_data = null;

        public function __construct(){
            $this->_db = Database::get_instance();
        }

        public function check_pm_exists($logged_user_id, $pm_recipient_id){
            $sql = "SELECT fk_chat_room_id  FROM chat_pm_participants WHERE fk_pm_friend_1 = {$logged_user_id} AND fk_pm_friend_2 = {$pm_recipient_id}
                        UNION
                        SELECT fk_chat_room_id  FROM chat_pm_participants WHERE fk_pm_friend_2 = {$logged_user_id} AND fk_pm_friend_1 = {$pm_recipient_id}";
            $data = $this->_db->sql_raw($sql);

            if($data->count()){
                $this->_data = $data->first_result();
                return $data;
            }

            return false;
        }

        public function get_pm_public_id($logged_user_id, $pm_recipient_id){
            $pm_exists = $this->check_pm_exists($logged_user_id, $pm_recipient_id);

            if($pm_exists){
                $data = $this->data();
                $chat_room_id = $data->fk_chat_room_id;

                $sql = "SELECT public_id  FROM chat_rooms WHERE id = {$chat_room_id}";
                $data = $this->_db->sql_raw($sql);

                if($data->count()){
                    $this->_data = $data->first_result();
                    return $data;
                }
            }

            return false;
        }

        public function generate_pm($logged_user_id, $pm_recipient_id){
            $pm_exists = $this->get_pm_public_id($logged_user_id, $pm_recipient_id);

            if($pm_exists){
                $data = $this->data();
                $pm_id = $data->public_id;
                Redirect::to('chat.php?id='.$pm_id);
            }else{
                $public_id = hash('sha256', $logged_user_id.$pm_recipient_id.'chat room salt');
                $chat_room_name = 'PM';
                $user_privileges = 1;
                $chat_room_type = 1;

                $sql = "INSERT INTO chat_rooms (public_id, chat_room_name, creation_date, user_privileges, type) VALUES ('{$public_id}', '{$chat_room_name}', now(),
                            '{$user_privileges}', '{$chat_room_type}');
                        INSERT INTO chat_pm_participants (fk_chat_room_id, fk_pm_friend_1, fk_pm_friend_2) VALUES (LAST_INSERT_ID(), '{$logged_user_id}', '{$pm_recipient_id}')";

                if($this->_db->sql_raw($sql)){
                    $pm_exists = $this->get_pm_public_id($logged_user_id, $pm_recipient_id);

                    if($pm_exists){
                        $data = $this->data();
                        $pm_id = $data->public_id;
                        Redirect::to('chat.php?id='.$pm_id);
                    }
                }else{
                    throw new Exception('Private message failed.');
                }
            }

            return false;
        }

        public function generate_chat_room($logged_user_id, $chat_room_name, $creation_date, $privileges, $chat_room_type, $fk_admin_id){
            $public_id = hash('sha256', $logged_user_id.$creation_date.'chat room salt');

            $sql = "INSERT INTO chat_rooms (public_id, chat_room_name, creation_date, user_privileges, type, fk_admin_id) VALUES ('{$public_id}', '{$chat_room_name}', now(),
                        '{$privileges}', '{$chat_room_type}', '{$fk_admin_id}');
                    INSERT INTO chat_participants (fk_chat_room_id, fk_user_id) VALUES (LAST_INSERT_ID(), '{$logged_user_id}')";

            if($this->_db->sql_raw($sql)){
                Redirect::to('index.php');
            }else{
                throw new Exception('Chat creation failed.');
            }

            return false;
        }

        public function check_chat_exists($chat_id){
            $sql = "SELECT id FROM chat_rooms WHERE public_id = '{$chat_id}'";
            $data = $this->_db->sql_raw($sql);

            if(!$data->count()){
                Redirect::to('index.php');
            }else{
                return true;
            }

            return false;
        }

        public function get_chat_details($chat_id){
            $data = $this->check_chat_exists($chat_id);

            if($data){
                $sql = "SELECT * FROM chat_rooms WHERE public_id = '{$chat_id}'";
                $data = $this->_db->sql_raw($sql);

                if($data->count()){
                    $this->_data = $data->results();
                    return $data;
                }
            }

            return false;
        }

        public function get_chat_details_by_uid($chat_uid){
            $sql = "SELECT * FROM chat_rooms WHERE id = '{$chat_uid}'";
            $data = $this->_db->sql_raw($sql);

            if($data->count()){
                $this->_data = $data->first_result();
                return $data;
            }

            return false;
        }

        public function get_chat_participants($chat_id){
            $data = $this->get_chat_details($chat_id);

            if($data->count()){
                $this->_data = $data->first_result();
                $chat_uid = $this->data()->id;
                $chat_type = $this->data()->type;

                if($chat_type == 2){
                    $sql = "SELECT * FROM chat_participants WHERE fk_chat_room_id = '{$chat_uid}'";
                }else if($chat_type == 1){
                    $sql = "SELECT fk_pm_friend_1 FROM chat_pm_participants WHERE fk_chat_room_id = '{$chat_uid}'
                            UNION
                            SELECT fk_pm_friend_2 FROM chat_pm_participants WHERE fk_chat_room_id = '{$chat_uid}'";
                }

                $data = $this->_db->sql_raw($sql);

                $data_str = $this->_db->json_decode_and_concatenate_id($data);
                $sql = "SELECT id, username, alias, avatar FROM users WHERE id = {$data_str}";
                $data = $this->_db->sql_raw($sql);

                if($data->count()){
                    $this->_data = $data->results();
                    return $data;
                }
            }

            return false;
        }

        public function send_message($message, $chat_uid, $logged_user_id){
            $sql = "INSERT INTO chat_messages (message, timestamp, fk_chat_room_id, fk_sender_id) VALUES ('{$message}', now(), '{$chat_uid}', '{$logged_user_id}');
                        UPDATE chat_rooms SET fk_chat_timestamp_id = LAST_INSERT_ID() WHERE id = {$chat_uid}";

            if(!$this->_db->sql_raw($sql)){
                throw new Exception('Sending message failed.');
            }

            return false;
        }

        public function get_messages($uid){
            //limited to 100 messages to prevent too much data being retrieved
            $sql = "SELECT * FROM (SELECT * FROM chat_messages WHERE fk_chat_room_id = {$uid} ORDER BY id DESC LIMIT 100) id ORDER BY timestamp ASC";

            $data = $this->_db->sql_raw($sql);

            if($data->count()){
                $this->_data = $data->results();
                return $data;
            }

            return false;
        }

        public function check_user_access_permission($chat_id, $logged_user_id){
            $data = $this->get_chat_details($chat_id);
            $user_privileges = $data->first_result()->user_privileges;

            if($user_privileges == 1 || $user_privileges == 2){
                if($data->count()){
                    $this->_data = $data->first_result();
                    $chat_uid = $this->data()->id;
                    $sql = "SELECT id FROM chat_participants WHERE fk_chat_room_id = {$chat_uid} AND fk_user_id = {$logged_user_id}
                                UNION
                                SELECT id FROM chat_pm_participants WHERE fk_chat_room_id = {$chat_uid} AND (fk_pm_friend_1 = {$logged_user_id}
                                OR fk_pm_friend_2  = {$logged_user_id})";
                    $data = $this->_db->sql_raw($sql);

                    if(!$data->count()){
                        return false;
                    }else{
                        return true;
                    }
                }
            }else if($user_privileges == 3){
                return true;
            }

            return false;
        }

        public function invite_friend_to_chat($logged_user_id, $target_user_id, $chat_uid){
            $invite_status = 2;
            $sql = "INSERT INTO chat_invites (fk_chat_room_id, invite_status, fk_inviter_id, fk_recipient_id ) VALUES ('{$chat_uid}', '{$invite_status}', '{$logged_user_id}', '{$target_user_id}')";

            if(!$this->_db->sql_raw($sql)){
                throw new Exception('Invite failed.');
            }

            return false;
        }

        public function check_user_is_participant($chat_uid, $target_user_id){
            $sql = "SELECT id FROM chat_participants WHERE fk_chat_room_id = {$chat_uid} AND fk_user_id = {$target_user_id}
                        UNION
                        SELECT id FROM chat_pm_participants WHERE fk_chat_room_id = {$chat_uid} AND (fk_pm_friend_1 = {$target_user_id}
                        OR fk_pm_friend_2  = {$target_user_id})";
            $data = $this->_db->sql_raw($sql);

            if(!$data->count()){
                return false;
            }else{
                return true;
            }
        }

        public function get_chat_requests($user_id){
            $data = $this->_db->get('chat_invites', array('fk_recipient_id', '=', $user_id));

            if($data->count()){
                $this->_data = $data->results();
                return $data;
            }

            return false;
        }

        public function check_invite_exists($chat_uid, $logged_user_id, $target_user_id){
            $sql = "SELECT * FROM chat_invites WHERE fk_chat_room_id = {$chat_uid} AND fk_recipient_id = {$target_user_id} AND fk_inviter_id = {$logged_user_id}";
            $data = $this->_db->sql_raw($sql);

            if($data->count()){
                $this->_data = $data->results();
                return $data;
            }

            return false;
        }

        public function join_chat($chat_uid, $logged_user_id){
            $sql = "INSERT INTO chat_participants (fk_chat_room_id, fk_user_id) VALUES ('{$chat_uid}', '{$logged_user_id}')";

            if(!$this->_db->sql_raw($sql)){
                throw new Exception('Invite failed.');
            }

            return false;
        }

        public function accept_chat_invite($logged_user_id, $chat_invite_id, $chat_uid){
            $invite_status = 3;
            $sql = "UPDATE chat_invites SET invite_status = {$invite_status} WHERE id = {$chat_invite_id} AND fk_recipient_id  = {$logged_user_id}";

            if($this->_db->sql_raw($sql)){
                $this->join_chat($chat_uid, $logged_user_id);
            }else{
                throw new Exception('Updating invite failed.');
            }
        }

        public function get_chat_invite($chat_uid, $logged_user_id){
            $sql = "SELECT id FROM chat_invites WHERE (fk_chat_room_id = '{$chat_uid}' AND fk_inviter_id = '{$logged_user_id}') OR (fk_chat_room_id = '{$chat_uid}' AND fk_recipient_id = '{$logged_user_id}')";
            $data = $this->_db->sql_raw($sql);

            if($data->count()){
                $this->_data = $data->results();
                return $data;
            }

            return false;
        }

        public function delete_chat_invite($chat_invite_id){
            $this->_db->delete('chat_invites', array('id', '=', $chat_invite_id));
        }

        public function delete_participant($chat_uid, $logged_user_id){
            $sql = "DELETE FROM chat_participants WHERE (fk_chat_room_id = {$chat_uid} AND fk_user_id  = {$logged_user_id})";

            if(!$this->_db->sql_raw($sql)){
                throw new Exception('Deleting participant failed.');
            }
        }

        public function get_chat_list_details($logged_user_id){
            $sql = "SELECT * FROM chat_rooms WHERE id IN (SELECT fk_chat_room_id FROM chat_participants WHERE fk_user_id = '{$logged_user_id}') ORDER BY chat_room_name ASC";
            $data = $this->_db->sql_raw($sql);

            if($data->count()){
                $this->_data = $data->results();
                return $data;
            }

            return false;
        }

        public function get_pm_list_details($logged_user_id, $friend_user_id){
            $sql = "SELECT fk_chat_room_id FROM chat_pm_participants WHERE fk_pm_friend_1 = {$logged_user_id} AND fk_pm_friend_2 = {$friend_user_id}
                        UNION
                        SELECT fk_chat_room_id FROM chat_pm_participants WHERE fk_pm_friend_2 = {$logged_user_id} AND fk_pm_friend_1 = {$friend_user_id}";
            $data = $this->_db->sql_raw($sql);

            if($data->count()){
                $this->_data = $data->results();

                $data_str = $this->_db->json_decode_and_concatenate_id($data);
                $sql = "SELECT * FROM chat_rooms WHERE id = {$data_str}";
                $data = $this->_db->sql_raw($sql);

                if($data->count()){
                    $this->_data = $data->results();
                    return $data;
                }
            }

            return false;
        }

        public function get_chat_preview($id){
            $sql = "SELECT * FROM (SELECT * FROM chat_messages WHERE fk_chat_room_id  = '{$id}' ORDER BY id DESC LIMIT 3) id ORDER BY timestamp ASC";
            $data = $this->_db->sql_raw($sql);

            if($data->count()){
                $this->_data = $data->results();
                return $data;
            }

            return false;
        }

        public function delete_chat($chat_uid){
            $this->_db->delete('chat_rooms', array('id', '=', $chat_uid));
        }

        public function data(){
            return $this->_data;
        }

    }