<?php
    $page_title = 'Change Profile Picture - Czat';
    require_once 'core/init.php';
    require_once APP_ROOT.'inc/structures/head.php';
    require_once APP_ROOT.'inc/structures/navbar.php';

    $user = new User();
    $images = new Images();

    if(!$user->is_logged_in()){
        Redirect::to('index.php');
    }else{
        $data = $user->data();
        $logged_user_id = $data->id;
    }

    if(Input::exists()){
        if(Token::check(Input::get('token'))){
            if(file_exists($_FILES['file']['tmp_name'])){
                $filename = $_FILES['file']['name'];

                $images->upload_image(APP_ROOT.'uploads/avi/', 'file', $logged_user_id, 'avatar', null);
            }
        }
    }
    ?>
        <span class="title-generic">Change Profile Picture</span>
        <form action="" method="post" enctype="multipart/form-data">
            <div class="field">
                <label class="field-label" for="image">Upload image</label>
                <input class="input-default" type="file" name="file" id="input-upload-file">
            </div>

            <input type="hidden" name="token" value="<?php echo Token::generate(); ?>">
            <input type="submit" value="Upload" class="form-button">
        </form>
    <?php
    require_once APP_ROOT.'inc/structures/footer.php';