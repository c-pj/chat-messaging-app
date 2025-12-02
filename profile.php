<?php
    require_once 'core/init.php';

    if(!$profile_username = Input::get('user')){
        Redirect::to('index.php');
    }else{
        $profile_user = new User($profile_username);

        if(!$profile_user->exists()){
            Redirect::to(404);
        }else{
            $data = $profile_user->data();
            $profile_user_id = $data->id;
            $profile_user_alias = $data->alias;
            $profile_bio = $data->bio;
            if(!$profile_avi = $data->avatar){
                $profile_avi = 'default.png';
            }
            $profile_join_date = $data->creation_date;
            $page_title = $profile_user_alias.' (@'.$profile_username.') - Czat';

            if(isset($_GET['comments']) && is_numeric($_GET['comments'])) $comment_page = $_GET['comments'];
            else $comment_page = 1;
        }

        require_once APP_ROOT.'inc/structures/head.php';
        require_once APP_ROOT.'inc/structures/navbar.php';

        $user = new User();
        $profile = new Profile();
        $urlhandler = new URLHandler();

        if($user->is_logged_in()){
            $data = $user->data();
            $logged_user_id = $data->id;
        }else{
            $logged_user_id = null;
        }

        if(Input::exists()){
            if(Token::check(Input::get('token'))){
                if(Input::get('send-friend-request')){
                    $friend_request_sent = Input::get('send-friend-request');

                    if($friend_request_sent === 'Confirm'){
                        $friends = new Friends();
                        $friendship_status = 2;

                        $friends->add_friend($logged_user_id, $profile_user_id, $friendship_status);
                    }
                }

                if(Input::get('send-private-message')){
                    $friendship_status = Input::get('friendship-status');

                    if($friendship_status == 3){
                        $pm_recipient_id = Input::get('recipient-id');

                        $chat = new Chat();
                        $chat->generate_pm($logged_user_id, $pm_recipient_id);
                    }
                }

                if($message = Input::get('message')){
                    $profile->send_profile_comment($message, $profile_user_id, $logged_user_id);
                }
            }
        }

        $page_token = Token::generate();
    ?>
        <div class="wrapper-alt">
            <section id="grid">
            <div class="container-generic-alt profile-container">
        <div class="profile-avi-container"><img class="profile-avi" src="<?php echo URL_ROOT.'uploads/avi/'.$profile_avi; ?>"></div>
        <div class="details-container">
                <div class="profile-alias">
            <span class="title-generic"><?php echo escape($profile_user_alias);?></span>
        <?php
        if($logged_user_id == $profile_user_id){
            echo '<ul class="hyperlink-generic-inline"><li><a href="'.URL_ROOT.'editprofile.php">Edit Profile</a></li></ul>';
        }else if($user->is_logged_in()){
            $friendship_status = 0;
            $friends = new Friends();

            //friendship_status is enum in database: 2 = request sent, 3 = friends
            $friends->get_friendship_status($logged_user_id, $profile_user_id);
            $data = $friends->data();

            if($data){
                $request_sender_id = $data->fk_friend_1_id;
                $request_receiver_id = $data->fk_friend_2_id;
                $friendship_status = $data->friendship_status;
            }

            if($profile_user_id != $logged_user_id){
                $message_button = '<form action="" method="post">
                                           <input type="hidden" name="recipient-id" value="'.$profile_user_id.'">
                                           <input type="hidden" name="friendship-status" value="'.$friendship_status.'">
                                           <input type="hidden" name="token" value="'.$page_token.'">
                                           <input class="btn-default btn-mini" type="submit" name="send-private-message" value="Message">
                                       </form>';

                echo $message_button;


                if($friendship_status == 0){
                    ?>
                    <button class="btn-default friend-btn">Add Friend</button>

                    <div class="modal friend-request-modal">
                        <div class="modal-content">
                            <span class="modal-close">&times;</span>
                            <p>Add <?php echo escape($profile_user_alias), ' (@', escape($profile_username), ')'; ?> as a friend?
                            <form action="" method="post">
                                <input type="hidden" name="token" value="<?php echo $page_token; ?>">
                                <input class="btn-default friend-request-modal-confirm-btn" type="submit" name="send-friend-request" value="Confirm">
                            </form><button class="btn-default friend-request-modal-close-btn">Cancel</button></p>
                        </div>
                    </div>
                    <?php
                }else if($friendship_status == 2 && $logged_user_id === $request_sender_id){
                    echo '<span class="btn-default-lookalike">Friend request pending.</span>';
                }else if($friendship_status == 2 && $logged_user_id === $request_receiver_id){
                    echo '<span class="btn-default-lookalike">This user has sent a friend request, check your notifications to respond.</span>';
                } else if($friendship_status == 3){
                    echo '<span class="btn-default-lookalike">You are friends.</span>';
                }
            }
        }
    ?>
        </div>
        <div class="profile-user"><?php echo escape($profile_username); ?></div><br>
        <div class="profile-bio"><?php echo escape($profile_bio); ?></div><br>
        <div class="profile-join-date"><?php echo 'Joined '.date('F Y', strtotime($profile_join_date)); ?></div>
            <div class="profile-friends, hyperlink-blended"><a href="<?php echo URL_ROOT; ?>friends.php?user=<?php echo escape($profile_username); ?>">Friends</a></div>
            </div>
            </div>
        <div class="container-generic-alt comments-container">

        <div class="title-generic profile-comments-title">Comments</div>
        <div class="profile-wall-form">
            <div class="inline">
                <form action="" method="post">
                    <label class="hidden" for="message">Message</label>
                    <input type="text" class="message-form" name="message" id="message" autocomplete="off" autofocus placeholder="Add comment...">

                    <input type="hidden" name="token" value="<?php echo $page_token; ?>">
                    <input type="submit" class="message-form" name="send-comment" value="Send">
                </form>
            </div>
        </div>

        <div class="profile-wall-display">
            <?php
                if(!empty($profile->paginate_profile_comments($profile_user_id, $comment_page))){
                    $data = $profile->data();
                    $i = 0;
                    $messages = '';
                    $final_result = end($data);

                    foreach ($data as $result){
                        if($final_result != $result){
                            $user_id = $data[$i]->fk_sender_id;
                            $user->get_user_details($user_id);
                            $data2 = $user->data();

                            $r_user_alias = escape($data2->alias);
                            $r_username = escape($data2->username);
                            $r_message = escape($data[$i]->message);
                            $r_timestamp = $data[$i]->timestamp;

                            $profile_link = '<a href="'.URL_ROOT.'profile.php?user='.$r_username.'"><span class="alias-link">'.$r_user_alias.'</span></a>';
                            $message = '<div class="chat-message word-wrap-break-word">'.$r_message.'</div>';

                            $result = '<span class="hyperlink-chat-profile-link">'.$profile_link.'</span>'.'<span class="text-grey">'.$r_timestamp.'</span><span class="chat-message">'.$message.'</span>';
                            $messages .= '<div class="profile-comment-single">'.$result.'</div>';
                            $i++;
                        }else{
                            $total_pages = $data[$i]['total_pages'];
                            $next_page_btn = '';
                            $prev_page_btn = '';
                            $GET_query_string = 'comments';


                            if($comment_page > 1){
                                $prev_page = $comment_page - 1;
                                $prev_page_btn = '<a class="pagination-btn" href="'.$urlhandler->append_GET_query($GET_query_string, $prev_page).'">'.'&lt</a>';
                            }

                            if($comment_page < $total_pages){
                                $next_page = $comment_page + 1;
                                $next_page_btn = '<a class="pagination-btn" href="'.$urlhandler->append_GET_query($GET_query_string, $next_page).'">'.'&gt</a>';
                            }

                            if($total_pages < 6) $start = 2;
                            elseif($comment_page < 3) $start = 2;
                            elseif( $comment_page > $total_pages-3) $start = $total_pages - 3;
                            else $start = $comment_page - 1;

                            $ellipses = '<span class="pagination-colour">...</span>';
                            $page_nav = 1;
                            if($comment_page == 1) $add_html_class = ' pagination-btn-current';
                            else $add_html_class = '';
                            $output = '<a class="pagination-btn'.$add_html_class.'" href="'.$urlhandler->append_GET_query($GET_query_string, $page_nav).'">'.$page_nav.'</a>';

                            if($start > 2) $output .= $ellipses;

                            for($page_nav = $start; $page_nav < $total_pages; $page_nav++){
                                if($comment_page == $page_nav) $add_html_class = ' pagination-btn-current';
                                else $add_html_class = '';
                                $output .= '<a class="pagination-btn'.$add_html_class.'" href="'.$urlhandler->append_GET_query($GET_query_string, $page_nav).'">'.$page_nav.'</a>';
                                if($page_nav > ($start+1)) break;
                            }

                            if($start < $total_pages - 3) $output .= $ellipses;

                            $page_nav = $total_pages;
                            if($comment_page == $page_nav) $add_html_class = ' pagination-btn-current';
                            else $add_html_class = '';
                            if($total_pages > 1) $output .= '<a class="pagination-btn'.$add_html_class.'" href="'.$urlhandler->append_GET_query($GET_query_string, $page_nav).'">'.$page_nav.'</a>';
                        }
                    }

                    echo '<div class="pagination-nav">'.$prev_page_btn.$output.$next_page_btn.'</div>'.'<div class="profile-comments">'.$messages.'</div>';
                }
            ?>
        </div>
    <?php
    }
    ?>
        </div>
        </div>
    </section>
    <script>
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
    require_once APP_ROOT.'inc/structures/footer.php';