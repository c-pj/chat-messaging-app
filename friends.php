<?php
    $page_title = 'Friends - Czat';
    require_once 'core/init.php';
    require_once APP_ROOT.'inc/structures/head.php';
    require_once APP_ROOT.'inc/structures/navbar.php';

    $user = new User();

    if($user->is_logged_in()){
        $data = $user->data();
        $logged_user_id = $data->id;
    }else{
        $logged_user_id = '';
    }

    if(Input::exists()){
        if(Token::check(Input::get('token'))){
            if(Input::get('send-private-message')){
                $pm_recipient_id = Input::get('recipient-id');

                $chat = new Chat();
                $chat->generate_pm($logged_user_id, $pm_recipient_id);
            }

            if(Input::get('unfriend-request')){
                $unfriend_recipient_id = Input::get('recipient-id');

                $friends = new Friends();
                $friends->unfriend_user($logged_user_id, $unfriend_recipient_id);
            }
        }
    }

        if(Input::get('user')){
            $username = Input::get('user');
            $data = $user->get_user_details_by_name($username);
            $target_user = $data->first_result()->id;

            if($logged_user_id != $target_user){
                $user_id = $target_user;
            }else{
                $user_id = $logged_user_id;
            }
        }else{
            Redirect::to('index.php');
        }

        $page_token = Token::generate();
        $friends = new Friends();
        $search_friendship_status = 3;

        if(!empty($friends->get_friends($user_id, $search_friendship_status))){
            $data = $friends->data();
            $i = 0;
            $friends_list = '';

            foreach ($data as $result){
                $r_user_id = $data[$i]->id;
                $r_user_alias = escape($data[$i]->alias);
                $r_username = escape($data[$i]->username);
                $message_btn = '';
                $unfriend_btn = '';

                $profile_link = '<a href="'.URL_ROOT.'profile.php?user='.$r_username.'"><span class="alias-link">'.$r_user_alias.'</span><span class="username-link">@'.$r_username.'</span></a>';

                if($logged_user_id == $target_user){
                    $message_btn = '<form action="" method="post">
                                        <input type="hidden" name="recipient-id" value="'.$r_user_id.'">
                                        <input type="hidden" name="token" value="'.$page_token.'">
                                        <input class="btn-default btn-mini" type="submit" name="send-private-message" value="Message">
                                    </form>';

                    $unfriend_btn = '<form action="" method="post">
                                        <input type="hidden" name="recipient-id" value="'.$r_user_id.'">
                                        <input type="hidden" name="token" value="'.$page_token.'">
                                        <input class="btn-default btn-mini" type="submit" name="unfriend-request" value="Unfriend">
                                    </form>';
                }

                $result = '<div class="friend-link">'.$profile_link.$message_btn.$unfriend_btn.'</div>';
                $friends_list .= $result;
                $i++;
            }

            ?>
            <div class="wrapper-alt">
                <div class="notif-col-container">
                <section id="grid">
            <div class="container-generic-alt">
                <div class="title-generic"><?php if($logged_user_id != $target_user || $logged_user_id == null){echo $username.'\'s ';}else{echo 'Your ';}?>Friends</div>

            <div class="hyperlink-blended">
                <?php echo $friends_list;?>
            </div>
            <?php
        }else{
            if($logged_user_id != $target_user){
                echo '<p>This user has no friends.</p>';
            }else{
                echo '<p>You have no friends.</p>';
            }
        }

        echo '</div>';

        if($logged_user_id == $target_user){
            echo '<div class="container-generic-alt">
                    <div class="title-generic">Pending Requests</div>';
            $search_friendship_status = 2;

            if(!empty($friends->get_pending_sent_requests($user_id, $search_friendship_status))){
                $data = $friends->data();
                $i = 0;
                $pending_requests_list = '';

                foreach ($data as $result){
                    $r_user_id = $data[$i]->id;
                    $r_user_alias = escape($data[$i]->alias);
                    $r_username = escape($data[$i]->username);
                    $message_btn = '';

                    $profile_link = '<a href="'.URL_ROOT.'profile.php?user='.$r_username.'"><span class="alias-link">'.$r_user_alias.'</span><span class="username-link">@'.$r_username.'</span></a>';

                    if($logged_user_id == $target_user){
                        $message_btn = '<form action="" method="post">
                                        <input type="hidden" name="recipient-id" value="'.$r_user_id.'">
                                        <input type="hidden" name="token" value="'.$page_token.'">
                                        <input class="btn-default btn-mini" type="submit" name="send-private-message" value="Message">
                                    </form>';

                        $cancel_request_btn = '<form action="" method="post">
                                        <input type="hidden" name="recipient-id" value="'.$r_user_id.'">
                                        <input type="hidden" name="token" value="'.$page_token.'">
                                        <input class="btn-default btn-mini" type="submit" name="unfriend-request" value="Cancel Request">
                                    </form>';
                    }

                    $result = '<div class="friend-link">'.$profile_link.$message_btn.$cancel_request_btn.'</div>';
                    $pending_requests_list .= $result;
                    $i++;
                }
                ?>
                        <div class="hyperlink-blended">
                        <?php echo $pending_requests_list;?>
                        </div>
                    </div>
                <?php
            }
        }
        ?>
                        </section>
                    </div>
                    </div>
            <script>
        var i_ceiling = "<?php echo $i + 1; ?>";

        for (let i = 0; i < i_ceiling; i++) {
            var modal = document.getElementsByClassName("unfriend-request-modal")[i];
            var confirm_btn = document.getElementsByClassName("unfriend-btn")[i];
            var span = document.getElementsByClassName("modal-close")[i];
            var span_2 = document.getElementsByClassName("unfriend-request-modal-close-btn")[i];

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
        }
    </script>
    <?php
    require_once APP_ROOT.'inc/structures/footer.php';