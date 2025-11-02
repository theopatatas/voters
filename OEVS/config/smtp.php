<?php
// config/smtp.php - SMTP Configuration
define('SMTP_HOST', 'smtp.gmail.com'); // or your SMTP server
define('SMTP_PORT', 587);
define('SMTP_USERNAME', 'your-email@gmail.com'); // your email
define('SMTP_PASSWORD', 'your-app-password'); // your app password
define('SMTP_FROM_EMAIL', 'no-reply@oevs.edu.ph');
define('SMTP_FROM_NAME', 'OEVS Voting System');
define('SMTP_SECURE', 'tls'); // tls or ssl
define('SMTP_DEBUG', 0); // 0 = off, 1 = client messages, 2 = client and server messages
?>