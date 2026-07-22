<?php
/**
 * Admin login shares the same authentication as the customer login page,
 * since role (customer/admin) determines redirect destination there.
 */
require_once __DIR__ . '/../includes/functions.php';
redirect('/customer/login.php');
