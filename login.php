<?php
    $page_title = 'Login - Czat';
    require_once 'core/init.php';
    require_once APP_ROOT.'inc/structures/head.php';
    require_once APP_ROOT.'inc/structures/navbar.php';

    if($user->is_logged_in()){
        Redirect::to('index.php');
    }

    if(Input::exists()){
        if(Token::check(Input::get('token'))){
            $validate = new Validate();
            $validation = $validate->check($_POST, array(
                'username' => array(
                    'name' => 'Username',
                    'required' => true
                ),
                'password' => array(
                    'name' => 'Password',
                    'required' => true
                )
            ));

            if($validation->passed()){
                $user = new User();
                $remember = (Input::get('remember') === 'on') ? true:false;
                $login = $user->login(Input::get('username'), Input::get('password'), $remember);

                if($login){
                    Redirect::to('index.php');
                }else{
                    echo '<p>Login Failed.</p>';
                }
            }else{
                foreach($validation->errors() as $error){
                    echo $error, '<br>';
                }
            }
        }
    }
    ?>
    <form action="" method="post">
        <div class="field">
            <label class="hidden" for="username">Username</label>
            <input type="text" name="username" id="username" placeholder="Username" autocomplete="off">
        </div>

        <div class="field">
            <label class="hidden" for="password">Password</label>
            <input type="password" name="password" id="password" placeholder="Password" autocomplete="off">
        </div>

        <div class="field">
            <label class="no-select" for="remember">
                <input type="checkbox" name="remember" id="remember" autocomplete="off"><span>Remember Login</span>
            </label>
        </div>

        <input type="hidden" name="token" value="<?php echo Token::generate(); ?>">
        <input type="submit" value="Login" class="form-button">
    </form>

    <div class="hyperlink-generic">
        Don't have an account? <a href="<?php echo URL_ROOT; ?>register.php">Sign up</a>
    </div>
    <?php
    require_once APP_ROOT.'inc/structures/footer.php';