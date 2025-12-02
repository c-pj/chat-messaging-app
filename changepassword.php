<?php
    $page_title = 'Change Password - Czat';
    require_once 'core/init.php';
    require_once APP_ROOT.'inc/structures/head.php';
    require_once APP_ROOT.'inc/structures/navbar.php';

    $user = new User();

    if(!$user->is_logged_in()){
        Redirect::to('index.php');
    }

    if(Input::exists()){
        if(Token::check(Input::get('token'))){
            $validate = new Validate();
            $validation = $validate->check($_POST, array(
                'password-current' => array(
                    'name' => 'Password',
                    'required' => true,
                    'min' => 5
                ),
                'password-new' => array(
                    'name' => 'New password',
                    'required' => true,
                    'min' => 5,
                ),
                'password-new-confirm' => array(
                    'name' => 'Password confirmation',
                    'required' => true,
                    'min' => 5,
                    'matches' => 'password-new'
                )
            ));

            if($validation->passed()){
                if(Hash::make(Input::get('password-current'), $user->data()->salt) !== $user->data()->password){
                    echo 'Incorrect Password.';
                }else{
                    $salt = Hash::salt(16);
                    $user->update(array(
                        'password' => Hash::make(Input::get('password-new'), $salt),
                        'salt' => $salt
                    ));

                    Session::flash('home', 'Password changed successfully.');
                    Redirect::to('index.php');
                }
            }else{
                foreach($validation->errors() as $error){
                    echo $error, '<br>';
                }
            }
        }
    }
    ?>
    <span class="title-generic">Change Password</span>
    <form action="" method="post">
        <div class="field">
            <label class="field-label" for="password-current">Current Password</label>
            <input type="password" name="password-current" id="password-current">
        </div>

        <div class="field">
            <label class="field-label" for="password-new">New Password</label>
            <input type="password" name="password-new" id="password-new">
        </div>

        <div class="field">
            <label class="field-label" for="password-new-confirm">Confirm New Password</label>
            <input type="password" name="password-new-confirm" id="password-new-confirm">
        </div>

        <input type="hidden" name="token" value="<?php echo Token::generate(); ?>">
        <input type="submit" value="Update" class="form-button">
    </form>
    <?php
    require_once APP_ROOT.'inc/structures/footer.php';