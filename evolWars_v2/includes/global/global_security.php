<?php
require_once __DIR__.'/global_functions.php';
require_once __DIR__.'/../auth/restore-session.php';

if (!restoreWebSession()) redirect('/login');
