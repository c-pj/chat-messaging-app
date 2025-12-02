<?php
    $page_title = 'Create Chat Room - Czat';
    require_once 'core/init.php';
    require_once APP_ROOT.'inc/structures/head.php';
    require_once APP_ROOT.'inc/structures/navbar.php';

    $user = new User();

    if(!$user->is_logged_in()){
        Redirect::to('index.php');
    }else{
        $data = $user->data();
        $logged_user_id = $data->id;
        $logged_username = $data->username;
    }

    if(Input::exists()){
        if(Token::check(Input::get('token'))){
            $validate = new Validate();
            $validation = $validate->check($_POST, array(
                'chat-name' => array(
                    'name' => 'Chat name',
                    'required' => true,
                    'min' => 1,
                    'max' => 30
                ),
                'privileges' => array(
                    'name' => 'Privileges',
                    'required' => true,
                )
            ));

            if($validation->passed()){
                $chat_room_name = Input::get('chat-name');
                $creation_date = date("Y-m-d H:i:s");
                $privileges = Input::get('privileges');
                $chat_room_type = 2;
                $fk_admin_id = $logged_user_id;

                if(!is_numeric($privileges)||$privileges>3||$privileges<0){
                    $privileges = 1;
                }

                try{
                    $chat = new Chat();
                    $chat->generate_chat_room($logged_user_id, $chat_room_name, $creation_date, $privileges, $chat_room_type, $fk_admin_id);

                    Session::flash('home', 'Chat successfully created.');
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
                <label class="hidden" for="chat-name">Username</label>
                <input type="text" name="chat-name" id="chat-name" placeholder="Chat Name" autocomplete="off">
            </div>

            <div class="field">
                <label for="privileges">Chat Entry:</label>
                <select name="privileges" id="privileges">
                    <option value="1">Admin Invite</option>
                    <option value="2">Participant Invite</option>
                    <option value="3">Public Access</option>
                </select>
            </div>

            <input type="hidden" name="token" value="<?php echo Token::generate(); ?>">
            <input type="submit" value="Create Chat">
        </form>
    <?php
    require_once APP_ROOT.'inc/structures/footer.php';