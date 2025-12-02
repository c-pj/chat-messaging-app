<?php
    class Validate{
        private $_passed = false,
                $_errors = array(),
                $_db = null;

        public function __construct(){
            $this->_db = Database::get_instance();
        }

        public function check($source, $items = array()){
            foreach($items as $item => $rules){
                $item_name = $rules['name'];

                foreach($rules as $rule => $rule_value){
                    $value = trim($source[$item]);
                    $item = escape($item);

                    if($rule === 'required' && empty($value)){
                        $this->add_error("{$item_name} is required.");
                    }else if(!empty($value)){
                        switch($rule){
                            case 'min':
                                if(strlen($value) < $rule_value){
                                    $this->add_error("{$item_name} must have a minimum of {$rule_value} characters.");
                                }
                            break;
                            case 'max':
                                if(strlen($value) > $rule_value){
                                    $this->add_error("{$item_name} must have a maximum of {$rule_value} characters.");
                                }
                            break;
                            case 'matches':
                                if($value != $source[$rule_value]){
                                    $compared_item_name = strtolower($items[$rule_value]['name']);

                                    $this->add_error("{$item_name} must match {$compared_item_name}.");
                                }
                            break;
                            case 'unchanged-update':
                                $check = $this->_db->get($rule_value, array($item, '=', $value));

                                $user = new User();
                                $logged_user = $user->data()->username;

                                if($value != $logged_user){
                                    if($value != $this->_db->get($rule_value, array($item, '=', $value))){
                                        if($check->count()){
                                            $this->add_error("{$item_name} already exists in database. {$value} {$logged_user}");
                                        }
                                    }
                                }
                            break;
                            case 'unique':
                                $check = $this->_db->get($rule_value, array($item, '=', $value));

                                if($check->count()){
                                    $this->add_error("{$item_name} already exists in database.");
                                }
                            break;
                            case 'alphanumeric':
                                if(!ctype_alnum($value)){
                                    $this->add_error("{$item_name} needs to be alpha-numeric with no spaces.");
                                }
                            break;
                            case 'numeric':
                                if(is_numeric($value)){
                                    $this->add_error("{$item_name} cannot be a numerical value.");
                                }
                            break;
                        }
                    }
                }
            }

            if(empty($this->_errors)){
                $this->_passed = true;
            }

            return $this;
        }

        private function add_error($error){
            $this->_errors[] = $error;
        }

        public function errors(){
            return $this->_errors;
        }

        public function passed(){
            return $this->_passed;
        }

    }