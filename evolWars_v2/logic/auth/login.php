<?php
if (!defined('IN_MY_SITE')) exit;
require_once 'logic/restore-session.php';
if (restoreWebSession()) redirect('/home');
