<?php
require_once 'includes/functions.php';

unset($_SESSION['admin_id']);         // log out the admin only
session_regenerate_id(true);
flash_set('success', 'Admin logged out.');
redirect('admin-login.php');
