<?php
require_once __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/app/Controllers/AccountController.php';
(new AccountController())->manage();
