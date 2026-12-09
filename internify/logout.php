<?php
require_once 'includes/functions.php';

unset($_SESSION['student_id']);       // log out the student only
session_regenerate_id(true);
flash_set('success', 'You have been logged out.');
redirect('login.php');
