<?php

require_once __DIR__ . '/../../settings.php';

session_unset();
session_destroy();

redirect(app_url('login.php'));

