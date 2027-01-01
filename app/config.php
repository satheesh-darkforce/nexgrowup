<?php
// Technical settings. Company details, SEBI number and prices are edited in the admin panel.
return [
  'db_dsn'  => 'sqlite:' . __DIR__ . '/../storage/site.sqlite',
  // For MySQL: 'mysql:host=localhost;dbname=YOUR_DB;charset=utf8mb4'
  'db_user' => '',
  'db_pass' => '',
  // Razorpay keys. Leave empty until your account is approved.
  'razorpay_key'    => '',
  'razorpay_secret' => '',
  // Address that login codes are sent from. Must be on your own domain.
  'mail_from' => 'no-reply@example.com',
  // Live prices: 'yahoo' (unofficial, for preview and testing) or '' to switch off.
  // A licensed vendor's storage/market.json always takes priority. See README.md.
  'live_feed' => 'yahoo',
  // Extra sections in /nguadmin besides Plan cards, Site settings and Login details.
  // Available: overview, calls, posts, events, sharks, team, complaints, leads, orders, users
  'admin_sections' => [],
  'timezone'  => 'Asia/Kolkata',
];
