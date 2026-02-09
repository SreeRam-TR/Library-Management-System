<?php
require_once __DIR__ . '/config/session.php';
require_once __DIR__ . '/includes/helpers.php';

destroyUserSession();
setFlashMessage('success', 'You have been logged out successfully.');
redirect('/login.php');

