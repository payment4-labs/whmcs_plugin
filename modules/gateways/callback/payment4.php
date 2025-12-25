<?php
/**
 * Payment4 Callback File
 */

// Require libraries needed for gateway module functions.
require_once __DIR__ . '/../../../init.php';
require_once __DIR__ . '/../../../includes/gatewayfunctions.php';
require_once __DIR__ . '/../../../includes/invoicefunctions.php';
require_once __DIR__.'/../payment4/helper.php';
require_once __DIR__.'/../payment4/class-payment4.php';

// Detect module name from filename.
$gatewayModuleName = basename(__FILE__, '.php');

// Fetch gateway configuration parameters.
$params = getGatewayVariables($gatewayModuleName);

// Die if module is not active.
if (!$params['type']) {
    die("Module Not Activated");
}

//verify payment
Payment4::verify($params);

