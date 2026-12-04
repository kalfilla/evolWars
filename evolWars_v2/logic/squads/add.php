<?php
if (!defined('IN_MY_SITE')) exit;

$activeTeams = (new teamDAO(databaseConnection()))->listActive();

global_variables::$title_section = 'Squads - Create';
