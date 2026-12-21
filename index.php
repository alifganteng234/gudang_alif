<?php

/**
 * index.php
 * Redirect cerdas ke dashboard (jika sudah login) atau login.php (jika belum)
 */
require_once 'koneksi.php';

if (isset($_SESSION['user_id'])) {
    header("Location: dashboard.php");
    exit;
} else {
    header("Location: login.php");
    exit;
}
