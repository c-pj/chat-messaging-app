<?php
    class User{
        private $_db,
                $_data,
                $_session_name,
                $_cookie_name,
                $_is_logged_in;

        public function __construct($user = null){
            $this->_db = Database::get_instance();

            $this->_session_name = Config::get('session/session_name');
            $this->_cookie_name = Config::get('remember/cookie_name');

            if(!$user){
                if(Session::exists($this->_session_name)){
                    $user = Session::get($this->_session_name);

                    if($this->find($user)){
                        $this->_is_logged_in = true;
                    }else{
                        $this->_is_logged_in = false;
                        $this->logout();
                    }
                }
            }else{
                $this->find($user);
            }
        }

        public function update($fields = array(), $id = null){
            if(!$id && $this->is_logged_in()){
                $id = $this->data()->id;
            }

            if(!$this->_db->update('users', $id, $fields)){
                throw new Exception('Update unsuccessful.');
            }
        }

        public function create($fields = array()){
            if(!$this->_db->insert('users', $fields)){
                throw new Exception('Registration unsuccessful.');
            }
        }

        public function find($user_id = null){
            if($user_id){
                $field = (is_numeric($user_id) ? 'id':'username');
                $data = $this->_db->get('users', array($field, '=', $user_id));

                if($data->count()){
                    $this->_data = $data->first_result();
                    return true;
                }
            }

            return false;
        }

        public function login($username = null, $password = null, $remember = false){
            if(!$username && !$password && $this->exists()){
                Session::put($this->_session_name, $this->data()->id);
            }else{
                $user = $this->find($username);

                if($user){
                    if($this->data()->password === Hash::make($password, $this->data()->salt)){
                        Session::put($this->_session_name, $this->data()->id);

                        if($remember){
                            $hash = Hash::unique();
                            $hash_check = $this->_db->get('users_session', array('user_id', '=', $this->data()->id));

                            if(!$hash_check->count()){
                                $this->_db->insert('users_session', array(
                                    'user_id' => $this->data()->id,
                                    'hash' => $hash
                                ));
                            }else{
                                $hash = $hash_check->first_result()->hash;
                            }

                            Cookie::put($this->_cookie_name, $hash, Config::get('remember/cookie_expiry'));
                        }

                        return true;
                    }
                }
            }

            return false;
        }

        public function has_permission($key){
            $role = $this->_db->get('roles', array('id', '=', $this->data()->role));

            if($role->count()){
                $permissions = json_decode($role->first_result()->permissions, true);

                if($permissions[$key] == true){
                    return true;
                }
            }

            return false;
        }

        public function exists(){
            return(!empty($this->_data)) ? true:false;
        }

        public function logout(){
            $this->_db->delete('users_session', array('user_id', '=', $this->data()->id));

            Session::delete($this->_session_name);
            Cookie::delete($this->_cookie_name);
        }

        public function get_user_details($user_id){
            $data = $this->_db->get('users', array('id', '=', $user_id));

            if($data->count()){
                $this->_data = $data->first_result();
                return $data;
            }

            return false;
        }

        public function get_user_details_by_name($username){
            $data = $this->_db->get('users', array('username', '=', $username));

            if($data->count()){
                $this->_data = $data->first_result();
                return $data;
            }

            return false;
        }

        public function data(){
            return $this->_data;
        }

        public function is_logged_in(){
            return $this->_is_logged_in;
        }
    }