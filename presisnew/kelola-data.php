<?php
require_once __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/app-layout.php';
require_once __DIR__ . '/app/Controllers/FeatureController.php';
(new FeatureController())->manageData();
