<?php
/**
 * ShopKenya - Safaricom Daraja (M-Pesa) API Configuration
 *
 * Get your credentials from https://developer.safaricom.co.ke
 * Create an app there to obtain a Consumer Key / Consumer Secret,
 * and get a sandbox Shortcode + Passkey for testing STK Push.
 *
 * IMPORTANT: Never commit real production keys to version control.
 * In production, load these from environment variables instead.
 */

define('MPESA_ENV', 'sandbox'); // 'sandbox' or 'production'

define('MPESA_CONSUMER_KEY', 'YOUR_CONSUMER_KEY');
define('MPESA_CONSUMER_SECRET', 'YOUR_CONSUMER_SECRET');

// Sandbox test shortcode/passkey supplied by Safaricom docs (replace for production)
define('MPESA_SHORTCODE', '174379');
define('MPESA_PASSKEY', 'YOUR_LIPA_NA_MPESA_PASSKEY');

// Publicly reachable URL that Safaricom will POST payment results to.
// During local development you can use a tool like ngrok to expose XAMPP.
define('MPESA_CALLBACK_URL', 'https://yourdomain.com/mpesa/callback.php');

define('MPESA_BASE_URL', MPESA_ENV === 'production'
    ? 'https://api.safaricom.co.ke'
    : 'https://sandbox.safaricom.co.ke');
