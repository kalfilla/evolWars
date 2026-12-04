<?php
if (!defined('IN_MY_SITE')) exit;
require_once 'includes/auth/logout.php';

if (!logoutUser()) echo 'noCookie';
