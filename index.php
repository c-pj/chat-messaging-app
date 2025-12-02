<?php
    $page_title = 'Czat';
    require_once 'core/init.php';
    require_once APP_ROOT.'inc/structures/head.php';

    if(Session::exists('home')){
        echo '<div class="home-flash-notif">'.Session::flash('home').'</div>';
    }

    $user = new User();
    $chat = new Chat();

    if($user->is_logged_in()){
        require_once APP_ROOT.'inc/structures/navbar.php';

        $data = $user->data();
        $logged_user_id = $data->id;

        $friends = new Friends();
        $search_friendship_status = 3;
        $qr_friends = $friends->get_friends($logged_user_id, $search_friendship_status);
        $data = $friends->data();

        echo '<div class="index-list container-generic"><div class="title-generic">DIRECT MESSAGES</div>';

        if(empty($qr_friends)){
            echo '<div class="message-previews-container">';
        }

        if(!empty($qr_friends)){
            $i = 0;

            echo '<div class="message-previews-container">';

            foreach ($data as $result){
                $r_id = $data[$i]->id;
                $r_username = $data[$i]->username;

                if($chat->get_pm_list_details($logged_user_id, $r_id)){
                    $data2 = $chat->data();
                    $pm_id = $data2[0]->id;
                    $pm_public_id = $data2[0]->public_id;
                    $pm_updated_timestamp = $data2[0]->fk_chat_timestamp_id;

                    if($chat->get_chat_preview($pm_id)){
                        $data3 = $chat->data();
                        $m = 0;
                        $chat_url = URL_ROOT.'chat.php?id='.$pm_public_id;

                        echo '<div class="message-preview-whole" id="'.$pm_updated_timestamp.'"><span class="username-preview"><a href="'.URL_ROOT.'profile.php?user='.escape($r_username).'">'
                                .$r_username.'</a></span>';

                        foreach ($data3 as $message){
                            if($data3[$m]){
                                $pm_message = $data3[$m]->message;
                                $pm_image = $data3[$m]->image;
                                $pm_sender = $data3[$m]->fk_sender_id;
                                $pm_timestamp = $data3[$m]->timestamp;

                                $user->get_user_details($pm_sender);
                                $data4 = $user->data();

                                $pm_username = $data4->username;
                                $pm_avatar = $data4->avatar;

                                $pm_sender_url = '<a href="'.URL_ROOT.'profile.php?user='.escape($pm_username).'"><span class="preview-alias">'.$pm_username.'</span></a>';
                                $pm_sender_avi = '<a href="'.URL_ROOT.'profile.php?user='.escape($pm_username).'"><img class="chat-preview-avi" src="'.URL_ROOT.'uploads/avi/'.$pm_avatar.'"></a>';

                                if($pm_message = '<a href="'.$chat_url.'">'.escape($data3[$m]->message).'</a>'){
                                    $r_image = '';
                                }

                                if($pm_image){
                                    $image_url = URL_ROOT.'uploads/chat-imgs/'.$data3[$m]->image;
                                    $pm_image = '<a href="'.$chat_url.'"><img class="chat-preview-image" src="'.$image_url.'"></a>';
                                    $pm_message = '';
                                }

                                echo '<div class="message-preview" onclick="location.href=\''.$chat_url.'\';">'.$pm_sender_avi.$pm_sender_url.'<span class="message-preview-timestamp"><a href="'.$chat_url.'">'.$pm_timestamp.
                                        '</span><div class="message-preview-msg word-wrap-break-word">'.$pm_message.$pm_image.'</div> '.'</a></div>';

                                $m++;
                            }
                        }


                        echo '</div>';
                    }
                }

                $i++;
            }
        }else{
            echo '<p>You have no private chats.</p>';
        }

        echo '</div>';

        $chat = new Chat();
        $chat->get_chat_list_details($logged_user_id);
        $data = $chat->data();


        if(empty($data)){
            echo '</div><div class="index-list container-generic"><div class="title-generic">CHAT ROOMS</div>';
        }

        if(!empty($data)){
            $i = 0;

            echo '</div><div class="index-list container-generic"><div class="title-generic">CHAT ROOMS</div>
                    <div class="message-previews-container-2">';

            foreach ($data as $result){
                $chat_uid = $data[$i]->id;
                $chat_name = $data[$i]->chat_room_name;
                $chat_id = $data[$i]->public_id;
                $pm_updated_timestamp = $data[$i]->fk_chat_timestamp_id;

                if($chat->get_chat_preview($chat_uid)){
                    $data3 = $chat->data();
                    $m = 0;
                    $chat_url = URL_ROOT.'chat.php?id='.$chat_id;

                    echo '<div class="message-preview-whole" id="'.$pm_updated_timestamp.'"><span class="username-preview"><a href="'.URL_ROOT.'chat.php?id='.$chat_id.'">'
                        .$chat_name.'</a></span>';

                    foreach ($data3 as $message){
                        if($data3[$m]){
                            $pm_message = $data3[$m]->message;
                            $pm_image = $data3[$m]->image;
                            $pm_sender = $data3[$m]->fk_sender_id;
                            $pm_timestamp = $data3[$m]->timestamp;

                            $user->get_user_details($pm_sender);
                            $data4 = $user->data();

                            $pm_username = $data4->username;
                            $pm_avatar = $data4->avatar;

                            $pm_sender_url = '<a href="'.URL_ROOT.'profile.php?user='.escape($pm_username).'"><span class="preview-alias">'.$pm_username.'</span></a>';
                            $pm_sender_avi = '<a href="'.URL_ROOT.'profile.php?user='.escape($pm_username).'"><img class="chat-preview-avi" src="'.URL_ROOT.'uploads/avi/'.$pm_avatar.'"></a>';

                            if($pm_message = '<a href="'.$chat_url.'">'.escape($data3[$m]->message).'</a>'){
                                $r_image = '';
                            }

                            if($pm_image){
                                $image_url = URL_ROOT.'uploads/chat-imgs/'.$data3[$m]->image;
                                $pm_image = '<a href="'.$chat_url.'"><img class="chat-preview-image" src="'.$image_url.'"></a>';
                                $pm_message = '';
                            }

                            echo '<div class="message-preview" onclick="location.href=\''.$chat_url.'\';">'.$pm_sender_avi.$pm_sender_url.'<span class="message-preview-timestamp"><a href="'.$chat_url.'">'.$pm_timestamp.
                                '</span><div class="message-preview-msg word-wrap-break-word">'.$pm_message.$pm_image.'</div> '.'</a></div>';

                            $m++;
                        }
                    }

                    echo '</div>';
                }

                $i++;
            }

            echo '</div></div>';
        }else{
            echo '<p>You are not in any chat rooms.</p>';
        }echo '</div>';
    }else{
        $notification = null;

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
                        $notification = 'Login Failed.';
                    }
                }else{
                    foreach($validation->errors() as $error){
                        $notification = $error.'<br>';
                    }
                }
            }
        }
        ?>
        <div class="wrapper index-login-wrapper">
            <div class="login-form-container">
                <a href="<?php echo URL_ROOT; ?>index.php"><img id="navbar-logo" src="<?php echo URL_ROOT; ?>img/czat100x42.png" width="100" height="auto"></a>

                <div class="login-input-container">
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
                if($notification){
                    echo '<div class="notif-generic">'.$notification.'</div></div>';
                }else{
                    echo '</div>';
                }?>
            </div>
        <?php
    }
    ?>
        </div>
    <script>
        const main = document.querySelector('.message-previews-container');
        const divs = [...main.children];
        divs.sort((a, b) => a.id - b.id);
        divs.forEach(div => main.prepend(div));

        const main2 = document.querySelector('.message-previews-container-2');
        const divs2 = [...main2.children];
        divs2.sort((a, b) => a.id - b.id);
        divs2.forEach(div => main2.prepend(div));
    </script>
    <?php
    require_once APP_ROOT.'inc/structures/footer.php';