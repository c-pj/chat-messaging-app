<?php
    $page_title = 'Notifications - Czat';
    require_once 'core/init.php';
    require_once APP_ROOT.'inc/structures/head.php';
    require_once APP_ROOT.'inc/structures/navbar.php';

    $user = new User();

    if(!$user->is_logged_in()){
        Redirect::to('index.php');
    }else{
        $data = $user->data();
        $logged_user_id = $data->id;
    }

    if(Input::exists()){
        if(Token::check(Input::get('token'))){
            if(Input::get('respond-friend-request')){
                $friends = new Friends();
                $friend_request_choice = Input::get('respond-friend-request');
                $requester_user_id = Input::get('friend-requester-id');

                if($friend_request_choice === 'Accept'){
                    $friendship_status = 3;

                    try {
                        $friends->update_friendship_status($logged_user_id, $requester_user_id, $friendship_status);
                    }catch(Exception $e){
                        die($e->getMessage());
                    }
                }else if($friend_request_choice === 'Decline'){
                    $user_id_1 = $logged_user_id;
                    $user_id_2 = $requester_user_id;

                    $friends->delete_relationship($user_id_1, $user_id_2);
                }else{
                    echo 'Adding friend failed.';
                }
            }

            if(Input::get('respond-chat-invite')){
                $chat = new Chat();
                $invite_request_choice = Input::get('respond-chat-invite');
                $chat_inviter_id = Input::get('chat-inviter-id');
                $chat_invite_id = Input::get('invite-id');
                $chat_uid = Input::get('chat-id');

                if($invite_request_choice === 'Accept'){
                    $chat->accept_chat_invite($logged_user_id, $chat_invite_id, $chat_uid);
                }else if($invite_request_choice === 'Decline'){
                    $chat->delete_chat_invite($chat_invite_id);
                }
            }

            }
    }

    if($user->is_logged_in()){
        $page_token = Token::generate();
        $friends = new Friends();

        echo '<div class="wrapper-alt">
                <div class="notif-col-container">
                <section id="grid">
                <div class="container-generic-alt">
                <div class="title-generic">Friend Requests</div>';

        if($friends->get_friend_requester_ids($logged_user_id)){
            $data = $friends->data();
            $stack = array();
            $i = 0;
            $friend_requests_list = '';

            foreach ($data as $result){
                $result = $data[$i]->fk_friend_1_id;
                array_push($stack, $result);
                $i++;
            }

            $requester_ids_sql = implode(" OR id = ", $stack);

            $friends->get_friend_requester_details('users', $requester_ids_sql);
            $data = $friends->data();

            if(!empty($friends)){
                $i = 0;
                $friend_requests_list = '';

                foreach ($data as $result){
                    $r_user_id = $data[$i]->id;
                    $r_user_alias = escape($data[$i]->alias);
                    $r_username = escape($data[$i]->username);

                    $profile_link = '<a href="'.URL_ROOT.'profile.php?user='.$r_username.'"><span class="alias-link">
                                        '.$r_user_alias.'</span><span class="username-link">@'.$r_username.'</span></a>';

                    $html_request_form = '
                                <form action="" method="post">
                                    <input type="hidden" name="friend-requester-id" value="'.$r_user_id.'">
                                    <input type="hidden" name="token" value="'.$page_token.'">
                                    <input class="btn-default" type="submit" name="respond-friend-request" value="Accept">
                                    <input class="btn-default" type="submit" name="respond-friend-request" value="Decline">
                                </form>
                            ';

                    $result = '<div class="friend-link">'.$profile_link.$html_request_form.'</div>';
                    $friend_requests_list .= $result;
                    $i++;
                }
            }
            ?>
            <div class="hyperlink-blended"><?php echo $friend_requests_list; ?></div></div>
            <?php
        }else{
            echo '<p>You have no friend requests.</p></div>';
        }
        echo '<div class="container-generic-alt">
                <div class="title-generic">Chat Invites</div>';

        $chat = new Chat();
        if($chat->get_chat_requests($logged_user_id)){
            $data = $chat->data();
            $chat_requests_list = '';
            $i = 0;

            foreach($data as $result){
                $r_invite_uid = $data[$i]->id;
                $r_chat_uid = $data[$i]->fk_chat_room_id;
                $r_inviter_id = $data[$i]->fk_inviter_id;
                $r_invite_status = $data[$i]->invite_status;
                $data2 = $chat->get_chat_details_by_uid($r_chat_uid)->results();
                $data3 = $user->get_user_details($r_inviter_id)->results();
                $i2 = 0;

                foreach($data2 as $result2){
                    $r_chat_room_name = $data2[0]->chat_room_name;
                    $r_inviter_username = $data3[0]->username;
                    $r_user_alias = $data3[0]->alias;

                    $profile_link = '<a href="'.URL_ROOT.'profile.php?user='.$r_inviter_username.'"><span class="alias-link">
                                        '.$r_user_alias.'</span><span class="username-link">@'.$r_inviter_username.'</span></a>';

                    $html_request_form = '
                                <form action="" method="post">
                                    <input type="hidden" name="chat-inviter-id" value="'.$r_inviter_username.'">
                                    <input type="hidden" name="chat-id" value="'.$r_chat_uid.'">
                                    <input type="hidden" name="invite-id" value="'.$r_invite_uid.'">
                                    <input type="hidden" name="token" value="'.$page_token.'">
                                    <input class="btn-default" type="submit" name="respond-chat-invite" value="Accept">
                                    <input class="btn-default" type="submit" name="respond-chat-invite" value="Decline">
                                </form>
                            ';

                    if($r_invite_status == 2){
                        $result = '<div class="friend-link">'.$profile_link.' invited you to join <span class="chatroom-name">'
                            .$r_chat_room_name.'</span>.'.$html_request_form.'</div>';
                    }else if($r_invite_status == 3){
                        $result = '';
                    }
                    $chat_requests_list .= $result;
                    $i2++;
                }

                $i++;
            }
            ?>
            <div class="hyperlink-blended"><?php echo $chat_requests_list; ?></div>
            <?php if($chat_requests_list == ''){
                echo '<p>You have no chat invites.</p>';
            }
        }else{
            echo '<p>You have no chat invites.</p>';
        }
        echo '</section></div></div>';
    }

    require_once APP_ROOT.'inc/structures/footer.php';