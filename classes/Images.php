<?php
    class Images{
        private $_db = null,
                $_data = null;

        public function __construct(){
            $this->_db = Database::get_instance();
        }

        public function upload_image($dir, $file, $logged_user_id, $upload_type, $relevant_uid){
            $extension = explode('.', $_FILES[$file]['name']);
            $file_size = $_FILES['file']['size'];
            $extension = $extension[count($extension)-1];
            $new_filename = uniqid(rand()).'.'.$extension;
            $path = $dir.$new_filename;

            if($upload_type == 'avatar'){
                $sql = "UPDATE users SET avatar = '{$new_filename}' WHERE id = '{$logged_user_id}'";
            }else if($upload_type == 'chat_image'){
                $sql = "INSERT INTO chat_messages (image, timestamp, fk_chat_room_id, fk_sender_id) VALUES ('{$new_filename}', now(), '{$relevant_uid}', '{$logged_user_id}');
                            UPDATE chat_rooms SET fk_chat_timestamp_id = LAST_INSERT_ID() WHERE id = {$relevant_uid}";
            }

            if(in_array($extension, array('jpg', 'jpeg', 'png', 'gif'))){
                if($file_size < 5000000){
                    if(is_uploaded_file($_FILES[$file]['tmp_name'])){
                        if(move_uploaded_file($_FILES[$file]['tmp_name'], $path)){
                            if(!$this->_db->sql_raw($sql)){
                                throw new Exception('Uploading image failed.');
                            }

                            return $path;
                        }
                    }
                }
            }

            return false;
        }

        public function data(){
            return $this->_data;
        }

    }