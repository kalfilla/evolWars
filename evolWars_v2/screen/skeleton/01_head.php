<?php if (!defined('IN_MY_SITE')) exit; ?>
<!DOCTYPE html>
<html lang="es" data-bs-theme="dark">
<head>
<base href="/">
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= encoding(global_variables::$title . (global_variables::$title_section === '' ? '' : ' - '.global_variables::$title_section)) ?></title>
<script>try { if (localStorage.getItem('ew-theme') === 'light') document.documentElement.dataset.bsTheme = 'light'; } catch {}</script>
<link rel="icon" href="/images/favicon.ico">
<link rel="stylesheet" href="/css/bootstrap-5.3.9.min.css">
<link rel="stylesheet" href="/css/bootstrap-icons.min.css">
<link rel="stylesheet" href="/css/theme.css">
<script src="/js/bootstrap-5.3.9.bundle.min.js" defer></script>
<script src="/js/app.js" defer></script>
