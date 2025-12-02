<?php
    $page_title = 'Edit Details - Czat';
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
                'username' => array(
                    'name' => 'Username',
                    'required' => true,
                    'min' => 2,
                    'max' => 20,
                    'unchanged-update' => 'users',
                    'alphanumeric' => true,
                    'numeric' => false
                ),
                'bio' => array(
                    'name' => 'Alias',
                    'required' => true,
                    'min' => 2,
                    'max' => 50
                ),
                'alias' => array(
                    'name' => 'Bio',
                    'required' => false,
                    'min' => 0,
                    'max' => 500
                )
            ));

            if($validation->passed()){
                try{
                    $user->update(array(
                        'username' => Input::get('username'),
                        'alias' => Input::get('alias'),
                        'bio' => Input::get('bio')
                    ));
                    Session::flash('home', 'Profile has been updated.');
                    Redirect::to('index.php');
                }catch(Exception $e){
                    die($e->getMessage());
                }
            }else{
                foreach($validation->errors() as $error){
                    echo $error, '<br>';
                }
            }
        }
    }
    ?>
    <span class="title-generic">Edit Details</span>
    <form action="" method="post">
        <div class="field">
            <label class="field-label" for="username">Username</label>
            <input class="input-default" type="text" name="username" id="username" value="<?php echo escape($user->data()->username); ?>" autocomplete="off">
        </div>

        <div class="field">
            <label class="field-label" for="alias">Alias</label>
            <input class="input-default" type="text" name="alias" id="alias" value="<?php echo escape($user->data()->alias); ?>" autocomplete="off">
        </div>

        <div class="field">
            <label class="field-label" for="bio">Bio</label>
            <textarea class="textarea" name="bio" id="bio" autocomplete="off"><?php echo escape($user->data()->bio); ?></textarea>
        </div>

        <input type="hidden" name="token" value="<?php echo Token::generate(); ?>">
        <input type="submit" value="Update" class="form-button">
    </form>
    <?php
    require_once APP_ROOT.'inc/structures/footer.php';