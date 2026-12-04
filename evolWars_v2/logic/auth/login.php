<?php
if (!defined('IN_MY_SITE')) exit;
require_once 'includes/auth/restore-session.php';
if (restoreWebSession()) redirect('/home');
