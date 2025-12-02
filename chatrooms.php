<?php
    $page_title = 'Chat Rooms - Czat';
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
    ?>
    <div class="wrapper-alt">
    <div class="notif-col-container">
        <section id="no-grid">
            <div class="container-generic-alt">
                <span class="title-generic">Chat Rooms</span>

                <ul class="hyperlink-generic">
                    <li><a href="<?php echo URL_ROOT; ?>createchat.php">Create Chat</a></li>
                </ul>

                <?php
                    $chat = new Chat();
                    $chat->get_chat_list_details($logged_user_id);
                    $data = $chat->data();

                    echo '<div class="index-list container-generic">';

                    if(!empty($data)){
                        $i = 0;

                        echo '<div class="message-previews-container-2">';

                        foreach ($data as $result){
                            $chat_uid = $data[$i]->id;
                            $chat_name = $data[$i]->chat_room_name;
                            $chat_id = $data[$i]->public_id;
                            $pm_updated_timestamp = $data[$i]->fk_chat_timestamp_id;

                            $data3 = $chat->data();
                            $m = 0;
                            $chat_url = URL_ROOT.'chat.php?id='.$chat_id;

                            echo '<div class="" id="'.$pm_updated_timestamp.'"><span class="username-preview"><a href="'.URL_ROOT.'chat.php?id='.$chat_id.'">'
                                .$chat_name.'</a></span></div>';

                            $i++;
                        }

                        echo '</div>';
                    }else{
                        echo '<p>You are not in any chat rooms.</p>';
                    }
                ?>
            </div>
        </section>
    </div>
    </div>
    <?php
    require_once APP_ROOT.'inc/structures/footer.php';