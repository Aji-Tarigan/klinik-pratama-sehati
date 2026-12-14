<?php
if (!empty($_SESSION['user_id']) && !empty($_SESSION['role'])) {
    redirect(dashboardPath($_SESSION['role']));
}
redirect('auth/login.php');
