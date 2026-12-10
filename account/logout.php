<?php
require dirname(__DIR__) . '/inc/bootstrap.php';
logout_user();
redirect(url('/'));
