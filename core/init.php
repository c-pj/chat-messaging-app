<?php
    session_start();

    $GLOBALS['config'] = array(
        'mysql' => array(
            'host' => '127.0.0.1',
            'username' => 'root',
            'password' => '',
            'db' => 'czat_main'
        ),
        'remember' => array(
            'cookie_name' => 'hash',
            'cookie_expiry' => 1209600
        ),
        'session' => array(
            'session_name' => 'user',
            'token_name' => 'token'
        )
    );

    define('APP_ROOT', dirname(dirname(__FILE__)).'/');
    define('URL_ROOT', 'http://localhost/czat_main/');
    define('SITE_NAME', 'Czat');
    define('URL_CURRENT', (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http")."://$_SERVER[HTTP_HOST]$_SERVER[REQUEST_URI]");

    spl_autoload_register(function($class){
        require_once 'classes/'.$class.'.php';
    });

    require_once 'functions/sanitise.php';

    if(Cookie::exists(Config::get('remember/cookie_name')) && !Session::exists(Config::get('session/session_name'))){
        $hash = Cookie::get(Config::get('remember/cookie_name'));
        $hash_check = Database::get_instance()->get('users_session', array('hash', '=', $hash));

        if($hash_check->count()){
            echo $hash_check->first_result()->user_id;
            $user = new User($hash_check->first_result()->user_id);
            $user->login();
        }
    }