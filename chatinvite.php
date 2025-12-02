<?php
    $page_title = 'Invite To Chat - Czat';
    require_once 'core/init.php';

    $user = new User();

    if(!$user->is_logged_in()){
        Redirect::to('index.php');
    }else{
        $data = $user->data();
        $logged_user_id = $data->id;
    }

    $chat_id = Input::get('id');
    $chat = new Chat();
    $chat->get_chat_details($chat_id);

    if($chat_id = Input::get('id')){
        if(!$chat->check_user_access_permission($chat_id, $logged_user_id)){
            Redirect::to('index.php');
        }
        $chat->get_chat_details($chat_id);
        $data = $chat->data();
        $chat_uid = $data[0]->id;
        $chat_name = $data[0]->chat_room_name;
        $page_title = 'Invite To '.$chat_name.' - Czat';
    }else if(!$chat_id = Input::get('id')){
        Redirect::to('index.php');
    }

    require_once APP_ROOT.'inc/structures/head.php';
    require_once APP_ROOT.'inc/structures/navbar.php';

    if(Input::exists()){
        if(Token::check(Input::get('token'))){
            if(Input::get('invite-to-chat')){
                $target_user_id = Input::get('recipient-id');
                if(!$chat->check_invite_exists($chat_uid, $logged_user_id, $target_user_id)){
                    $chat->invite_friend_to_chat($logged_user_id, $target_user_id, $chat_uid);
                    Redirect::to('chat.php?id='.$chat_id);
                }
            }
        }
    }

    $page_token = Token::generate();

    if($user->is_logged_in()){
        $friends = new Friends();
        $search_friendship_status = 3;
        $qr_friends = $friends->get_friends($logged_user_id, $search_friendship_status);
        $data = $friends->data();

        echo '<div class="title-generic">Invite Friends</div>';

        if(!empty($friends->get_friends($logged_user_id, $search_friendship_status))){
            $data = $friends->data();
            $i = 0;
            $friends_list = '';

            foreach ($data as $result){
                $r_user_id = $data[$i]->id;
                $r_user_alias = escape($data[$i]->alias);
                $r_username = escape($data[$i]->username);
                $profile_link = '';
                $invite_btn = '';

                if(!$chat->check_user_is_participant($chat_uid, $r_user_id)){
                    $profile_link = '<a href="'.URL_ROOT.'profile.php?user='.$r_username.'"><span class="alias-link">'.$r_user_alias.'</span><span class="username-link">(@'.$r_username.')</span></a>';
                    $invite_btn = '<form action="" method="post">
                                        <input type="hidden" name="recipient-id" value="'.$r_user_id.'">
                                        <input type="hidden" name="token" value="'.$page_token.'">
                                        <input class="btn-default btn-mini" type="submit" name="invite-to-chat" value="Invite">
                                    </form>';
                }

                if(!$chat->check_invite_exists($chat_uid, $logged_user_id, $r_user_id)){
                    $result = '<div class="friend-link">'.$profile_link.$invite_btn.'</div>';
                }else{
                    $result = '';
                }

                $friends_list .= $result;
                $i++;
            }

            ?>
            <div class="hyperlink-blended">
                <?php if(!empty($friends_list)){ echo $friends_list; }else{ echo '<p>You have no friends eligible for invite.</p>'; } ?>
            </div>
            <?php
        }else{
            echo '<p>You have no friends.</p>';
        }
    }
    ?>
    <?php
    require_once APP_ROOT.'inc/structures/footer.php';