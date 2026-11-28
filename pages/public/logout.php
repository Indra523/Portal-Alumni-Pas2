<?php
/**
 * =====================================================
 * LOGOUT PAGE
 * Portal Alumni SMK Pasundan 2 Bandung
 * =====================================================
 */

// Log activity before clearing session
if (isLoggedIn()) {
    logActivity(getUserId(), 'Logout', 'User logged out');
}

// Perform logout
logout();

setFlash('success', 'Anda telah berhasil logout. Sampai jumpa kembali!');

// Redirect to home page
header('Location: ' . base_url('/'));
exit;
