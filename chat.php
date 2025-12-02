<?php
    $page_title = 'Messages - Czat';
    require_once 'core/init.php';

    $user = new User();
    $chat = new Chat();
    $images = new Images();

    if(!$user->is_logged_in()){
        Redirect::to('index.php');
    }else{
        $data = $user->data();
        $logged_user_id = $data->id;
        $logged_username = $data->username;
    }

    if($chat_id = Input::get('id')){
        if(!$chat->check_user_access_permission($chat_id, $logged_user_id)){
            Redirect::to('index.php');
        }

        $chat->get_chat_details($chat_id);
        $data = $chat->data();
        $chat_uid = $data[0]->id;
        $chat_name = $data[0]->chat_room_name;
        $chat_user_privileges = $data[0]->user_privileges; //invite permission: 1 = admin only; 2 = participants of chat; 3 = anyone can join
        $chat_type = $data[0]->type; //1 = private message; 2 = group chat
        $chat_admin = $data[0]->fk_admin_id;
        $participant_list = '';
        $page_title = $chat_name.' - Czat';

        $chat->get_chat_participants($chat_id);
        $data = $chat->data();
        $i = 0;

        foreach ($data as $result){
            $r_user_id = $data[$i]->id;
            $r_user_alias = escape($data[$i]->alias);
            $r_username = escape($data[$i]->username);
            $r_avi_str = $data[$i]->avatar;
            $r_avi_str = $r_avi_str ?? "default.png";
            $r_avi = URL_ROOT.'uploads/avi/'.$r_avi_str;

            $profile_avi = '<a href="'.URL_ROOT.'profile.php?user='.$r_username.'"><img class="chat-avi" src="'.$r_avi.'"></a>';
            $profile_link = '<a href="'.URL_ROOT.'profile.php?user='.$r_username.'">
                            <span class="alias-link">'.$r_user_alias.'</span><span class="username-link">@'.$r_username.'</span></a>';

            $result = '<span class="participants-container"><span class="chat-profile-avi">'.$profile_avi.'</span><span class="hyperlink-blended">'.$profile_link.'</span>';
            $participant_list .= $result.'<br>';
            $i++;
        }

    }else if(!$chat_id = Input::get('id')){
        Redirect::to('index.php');
    }

    require_once APP_ROOT.'inc/structures/head.php';
    require_once APP_ROOT.'inc/structures/navbar.php';

    if(Input::exists()){
        if(Token::check(Input::get('token'))){
            if(Input::get('send-message')){
                if($message = Input::get('message')){
                    $chat->send_message($message, $chat_uid, $logged_user_id);
                    Redirect::to('chat.php?id='.$chat_id);
                }
            }

            if(Input::get('send-image')){
                if(file_exists($_FILES['file']['tmp_name'])){
                    $filename = $_FILES['file']['name'];

                    $images->upload_image(APP_ROOT.'uploads/chat-imgs/', 'file', $logged_user_id, 'chat_image', $chat_uid);
                    Redirect::to('chat.php?id='.$chat_id);
                }
            }

            if(Input::get('join-public-chat')){
                $chat->join_chat($chat_uid, $logged_user_id);
                Redirect::to('chat.php?id='.$chat_id);
            }

            if(Input::get('leave-chat')){
                $chat->get_chat_invite($chat_uid, $logged_user_id);
                $data = $chat->data();
                $chat_invite_id = $data[0]->id;

                $chat->delete_chat_invite($chat_invite_id);
                $chat->delete_participant($chat_uid, $logged_user_id);
                Redirect::to('index.php');
            }

            if(Input::get('delete-chat')){
                $chat->delete_chat($chat_uid);
                Redirect::to('index.php');
            }

        }
    }

    $page_token = Token::generate();

    $invite_btn = '<ul class="hyperlink-generic-inline">
                        <li><a href="'.URL_ROOT.'chatinvite.php?id='.$chat_id.'">Invite Friends</a></li>
                   </ul>';

    $join_btn = '<form action="" method="post">
                       <input type="hidden" name="token" value="'.$page_token.'">
                       <input class="btn-default btn-mini" type="submit" name="join-public-chat" value="Join Chat">
                   </form>';

    $leave_btn = '<button class="btn-default friend-btn">Leave Chat</button>

                    <div class="modal friend-request-modal">
                        <div class="modal-content">
                            <span class="modal-close">&times;</span>
                            <p>Leave '.$chat_name.'?
                            
                            <form action="" method="post">
                                <input type="hidden" name="token" value="'.$page_token.'">
                                <input class="btn-default friend-request-modal-confirm-btn" type="submit" name="leave-chat" value="Confirm">
                            </form><button class="btn-default friend-request-modal-close-btn">Cancel</button></p>
                        </div>
                    </div>';

    $delete_btn = '<button class="btn-default friend-btn">Delete Chat</button>

                    <div class="modal friend-request-modal">
                        <div class="modal-content">
                            <span class="modal-close">&times;</span>
                            <p>Delete '.$chat_name.'?
                            
                            <form action="" method="post">
                                <input type="hidden" name="token" value="'.$page_token.'">
                                <input class="btn-default friend-request-modal-confirm-btn" type="submit" name="delete-chat" value="Confirm">
                            </form><button class="btn-default friend-request-modal-close-btn">Cancel</button></p>
                        </div>
                    </div>';

    echo '<div class="wrapper-alt">
            <section id="grid">
                <div class="container-generic-alt participant-list-chat">
                <h2>'.escape($chat_name).'</h2>';

    switch($chat_user_privileges){
        case 1:
            if($logged_user_id == $chat_admin){
                echo $invite_btn.'<br><br>';
            }
            break;
        case 2:
            echo $invite_btn.'<br>';
            break;
        case 3:
            echo $invite_btn.'<br>';
            if(!$chat->check_user_is_participant($chat_uid, $logged_user_id)){
                echo $join_btn.'<br>';
            }
            break;
    }
    if($logged_user_id != $chat_admin){
        if($chat_name != 'PM'){
            if($chat->check_user_is_participant($chat_uid, $logged_user_id)){
                echo $leave_btn.'<br>';
            }
        }
    }else{
        echo $delete_btn.'<br>';
    }
    ?>
            <br>
            <div class="user-list-generic">
                <div class="title-generic">Participants</div>
                <?php echo $participant_list; ?>
            </div>
        </div>

        <div class="container-generic-alt scroll-bottom">
        <div class="chat-display-input-container">
        <div class="chat-display container-generic">
            <?php
                if(!empty($chat->get_messages($chat_uid))){
                    $data = $chat->data();
                    $i = 0;
                    $messages = '';

                    foreach ($data as $result){
                        $user_id = $data[$i]->fk_sender_id;
                        $user->get_user_details($user_id);
                        $data2 = $user->data();

                        $r_user_alias = escape($data2->alias);
                        $r_username = escape($data2->username);
                        $r_avi = URL_ROOT.'uploads/avi/'.$data2->avatar;
                        $r_message = escape($data[$i]->message);
                        $r_timestamp = $data[$i]->timestamp;

                        if($data[$i]->image){
                            $image_url = URL_ROOT.'uploads/chat-imgs/'.$data[$i]->image;
                            $r_image = '<a href="'.$image_url.'" target="_blank" rel="noopener noreferrer"><img class="chat-img" src="'.$image_url.'"></a>';
                        }else{
                            $r_image = '';
                        }

                        $profile_avi = '<a href="'.URL_ROOT.'profile.php?user='.$r_username.'"><img class="chat-avi" src="'.$r_avi.'"></a>';
                        $profile_link = '<a href="'.URL_ROOT.'profile.php?user='.$r_username.'"><span class="alias-link">'.$r_user_alias.'</span></a>';
                        $message = '<div class="chat-message word-wrap-break-word">'.$r_message.$r_image.'</div>';

                        $result = '<span class="message-container"><span class="chat-profile-avi">'.$profile_avi.'</span><span class="hyperlink-chat-profile-link">'.$profile_link.'</span>'
                                    .'<span class="message-timestamp text-grey">'.$r_timestamp.'</span>'.$message.'</span>';
                        $messages .= $result;
                        $i++;
                    }

                    echo $messages;
                }
            ?>
                </div>
            </section>

           <div class="input-container-whole">

            <div class="inline input-container">
                <form action="" method="post">
                    <label class="hidden" for="message">Message</label>
                    <input type="text" class="message-form message-form-input" name="message" id="message" autocomplete="off" autofocus placeholder="Type message...">

                    <input type="hidden" name="token" value="<?php echo $page_token; ?>">
                    <input type="submit" class="message-form" name="send-message" value="Send">
                </form>
            </div>

            <div class="inline input-container">
                <form action="" method="post" enctype="multipart/form-data">
                    <label class="hidden" for="image">Upload image</label>
                    <input class="input-default" type="file" name="file" id="input-upload-file">
                    <span class="mini-txt">File must be less than 5MB.</span>

                    <input type="hidden" name="token" value="<?php echo $page_token; ?>">
                    <input type="submit" class="message-form" name="send-image" value="Upload">
                </form>
            </div>

            <div class="inline input-container">
                <button class="message-form" onClick="window.location.reload();">Refresh</button>
            </div>

            </div>
        </div>
    </div>

    <script>
        var objDiv = document.getElementsByClassName("scroll-bottom")[0];
        objDiv.scrollTop = objDiv.scrollHeight;

        if (window.history.replaceState ){
            window.history.replaceState(null, null, window.location.href);
        }

        var modal = document.getElementsByClassName("friend-request-modal")[0];
        var confirm_btn = document.getElementsByClassName("friend-btn")[0];
        var span = document.getElementsByClassName("modal-close")[0];
        var span_2 = document.getElementsByClassName("friend-request-modal-close-btn")[0];

        confirm_btn.onclick = function() {
            modal.style.display = "block";
        }

        span.onclick = function() {
            modal.style.display = "none";
        }

        span_2.onclick = function() {
            modal.style.display = "none";
        }

        window.onclick = function(event) {
            if (event.target === modal) {
                modal.style.display = "none";
            }
        }
    </script>
    <?php
    require_once APP_ROOT . 'inc/structures/footer.php';