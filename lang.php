<?php
// includes/lang.php
session_start();

// Valid languages
$valid_langs = ['ar', 'en'];

// Check GET request
if (isset($_GET['lang']) && in_array($_GET['lang'], $valid_langs)) {
    $_SESSION['lang'] = $_GET['lang'];
}

// Default to Arabic
if (!isset($_SESSION['lang'])) {
    $_SESSION['lang'] = 'ar';
}

$lang_code = $_SESSION['lang'];
$dir = $lang_code === 'ar' ? 'rtl' : 'ltr';

// Load Language File
$lang_file = "lang/$lang_code.php";
if (file_exists($lang_file)) {
    $lang = include($lang_file);
} else {
    // Fallback to parent dir if running from subfolder
    $lang_file = "../lang/$lang_code.php";
    if (file_exists($lang_file)) {
        $lang = include($lang_file);
    } else {
         $lang = []; // Empty or error
    }
}

// Helper function
function __($key) {
    global $lang;
    return $lang[$key] ?? $key;
}
