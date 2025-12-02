<?php
    $page_title = 'Register - Czat';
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
                    'required' => true,
                    'min' => 2,
                    'max' => 20,
                    'unique' => 'users',
                    'alphanumeric' => true,
                    'numeric' => false
                ),
                'password' => array(
                    'name' => 'Password',
                    'required' => true,
                    'min' => 5
                ),
                'password-confirm' => array(
                    'name' => 'Password confirmation',
                    'required' => true,
                    'matches' => 'password'
                ),
                'alias' => array(
                    'name' => 'Alias',
                    'required' => true,
                    'min' => 2,
                    'max' => 50
                )
            ));

            if($validation->passed()){
                $user = new User();
                $salt = Hash::salt(16);

                try{
                    $user->create(array(
                        'username' => Input::get('username'),
                        'password' => Hash::make(Input::get('password'), $salt),
                        'salt' => $salt,
                        'alias' => Input::get('alias'),
                        'creation_date' => date('Y-m-d H:i:s'),
                        'role' => 1
                    ));

                    Session::flash('home', 'Registration successful, you can now log in.');
                    Redirect::to('index.php');
                }catch(Exception $e){
                    die($e->getMessage());
                }
            }else{
                foreach ($validation->errors() as $error){
                    echo $error, '<br>';
                }
            }
        }
    }
    ?>
    <form action="" method="post">
        <div class="field">
            <label class="hidden" for="username">Username</label>
            <input type="text" name="username" id="username" value="<?php echo escape(Input::get('username')); ?>" placeholder="Username" autocomplete="off">
        </div>

        <div class="field">
            <label class="hidden" for="password">Password</label>
            <input type="password" name="password" id="password" placeholder="Password">
        </div>

        <div class="field">
            <label class="hidden" for="password-confirm">Confirm Password</label>
            <input type="password" name="password-confirm" id="password-confirm" placeholder="Confirm Password">
        </div>

        <div class="field">
            <label class="hidden" for="alias">Alias</label>
            <input type="text" name="alias" id="alias" value="<?php echo escape(Input::get('alias')); ?>" placeholder="Alias">
        </div>

        <input type="hidden" name="token" value="<?php echo Token::generate(); ?>">
        <input type="submit" value="Register" class="form-button">
    </form>

    <div class="hyperlink-generic">
        Already have an account? <a href="<?php echo URL_ROOT; ?>login.php">Login</a>
    </div>
    <?php
    require_once APP_ROOT.'inc/structures/footer.php';