<?php
    $page_title = 'Edit Profile - Czat';
    require_once 'core/init.php';
    require_once APP_ROOT.'inc/structures/head.php';
    require_once APP_ROOT.'inc/structures/navbar.php';

    $user = new User();

    if(!$user->is_logged_in()){
        Redirect::to('index.php');
    }
    ?>
        <span class="title-generic">Edit Profile</span>
        <ul class="hyperlink-generic">
            <li><a href="<?php echo URL_ROOT; ?>changedetails.php">Change Details</a></li>
            <li><a href="<?php echo URL_ROOT; ?>changepassword.php">Change Password</a></li>
            <li><a href="<?php echo URL_ROOT; ?>changeavatar.php">Change Profile Picture</a></li>
        </ul>
    <?php
    require_once APP_ROOT.'inc/structures/footer.php';