<?php
if (!defined('IN_MY_SITE')) exit;
require_once 'logic/logout.php';

if (!logoutUser()) echo 'noCookie';
