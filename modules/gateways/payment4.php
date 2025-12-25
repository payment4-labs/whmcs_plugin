<?php
/**
 * WHMCS Payment4 Payment Gateway Module
 *
 * Payment Gateway modules allow you to integrate payment solutions with the
 * WHMCS platform.
 *
 */
if (!defined("WHMCS")) {
    die("This file cannot be accessed directly");
}

require_once __DIR__."/payment4/helper.php";
require_once __DIR__."/payment4/class-payment4.php";

/**
 * Define module related meta data.
 *
 * Values returned here are used to determine module related capabilities and
 * settings.
 *
 *
 * @return array
 */
function payment4_MetaData()
{
    return payment4::meta_data();
}

/**
 * Define gateway configuration options.
 *
 * The fields you define here determine the configuration options that are
 * presented to administrator users when activating and configuring your
 * payment gateway module for use.
 *
 * Supported field types include:
 * * text
 * * password
 * * yesno
 * * dropdown
 * * radio
 * * textarea
 *
 *
 * @return array
 */
function payment4_config()
{
    return payment4::config();
}

/**
 * Payment link.
 *
 * Required by third party payment gateway modules only.
 * 
 * @param array $params Payment Gateway Module Parameters
 *
 *
 * @return string
 */
function payment4_link($params)
{
    return payment4::create($params);
}

