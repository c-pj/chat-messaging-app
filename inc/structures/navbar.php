<nav class="navbar-main-container">
    <div class="navbar-main">
        <div class="navbar-main-left">
            <ul>
                <li><a href="<?php echo URL_ROOT; ?>index.php"><img id="navbar-logo" src="<?php echo URL_ROOT; ?>img/czat100x42.png" width="100" height="43"></a></li>
            </ul>
        </div>

        <div class="navbar-main-right">
<?php
    $user = new User();
    if($user->is_logged_in()){
        if(!$navbar_avi = $user->data()->avatar){
            $navbar_avi = 'default.png';
        }
?>
        <div class="navbar-dropdown">
            <div class="avi-mini"><img class="navbar-avi" src="<?php echo URL_ROOT.'uploads/avi/'.$navbar_avi; ?>" alt=""></div>
            <div class="navbar-dropdown-content">
                <ul>
                    <li class="nav-bar-alias alias-link"><?php echo escape($user->data()->username); ?></li>
                    <?php if($user->has_permission('moderator')){
                        echo '<li><a href="admin.php">Admin</a></li>'; }
                    ?>
                    <li><a href="<?php echo URL_ROOT; ?>profile.php?user=<?php echo escape($user->data()->username); ?>">Profile</a></li>
                    <li><a href="<?php echo URL_ROOT; ?>friends.php?user=<?php echo escape($user->data()->username); ?>">Friends</a></li>
                    <li><a href="<?php echo URL_ROOT; ?>chatrooms.php">Chat Rooms</a></li>
                    <li><a href="<?php echo URL_ROOT; ?>notifications.php">Notifications</a></li>
                    <li><a href="<?php echo URL_ROOT; ?>logout.php">Logout</a></li>
                </ul>
            </div>
        </div>
<?php
    }else{
?>
        <ul class="navbar-login">
            <li><a href="<?php echo URL_ROOT; ?>index.php">Login</a></li>
        </ul>
<?php
    }
?>

        </div>
    </div>
</nav>
<div class="wrapper">