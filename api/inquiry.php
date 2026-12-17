<?php
/** Catering / contact enquiries from the public site. */
require dirname(__DIR__) . '/inc/bootstrap.php';

if (!is_post()) json_out(['ok' => false, 'error' => 'Method not allowed'], 405);
$t = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? ($_POST['_csrf'] ?? '');
if (!is_string($t) || !hash_equals(csrf_token(), $t)) json_out(['ok' => false, 'error' => 'Your session expired. Please refresh and try again.'], 419);
if (input('website') !== '') json_out(['ok' => true]); // honeypot: pretend success

$_SESSION['inq_times'] = array_filter($_SESSION['inq_times'] ?? [], fn($x) => $x > time() - 600);
if (count($_SESSION['inq_times']) >= 4) json_out(['ok' => false, 'error' => 'Please wait a few minutes before sending another request.']);

$d = [
    'type' => input('type') === 'catering' ? 'catering' : 'contact',
    'name' => mb_substr(input('name'), 0, 120), 'email' => mb_substr(input('email'), 0, 190), 'phone' => mb_substr(input('phone'), 0, 40),
    'event_date' => mb_substr(input('event_date'), 0, 40), 'guests' => mb_substr(input('guests'), 0, 20),
    'event_time' => mb_substr(input('event_time'), 0, 20),
    'duration' => in_array(input('duration'), catering_durations(), true) ? input('duration') : null,
    'venue' => mb_substr(input('venue'), 0, 300),
    'service_style' => isset(catering_styles()[input('service_style')]) ? catering_styles()[input('service_style')][0] : null,
    'message' => mb_substr(input('message'), 0, 3000), 'status' => 'new', 'created_at' => now(),
];
if ($d['name'] === '' || ($d['phone'] === '' && $d['email'] === '')) json_out(['ok' => false, 'error' => 'Please add your name and a phone number or email.']);
if ($d['email'] !== '' && !filter_var($d['email'], FILTER_VALIDATE_EMAIL)) json_out(['ok' => false, 'error' => 'Please check your email address.']);

insert('inquiries', $d);
$_SESSION['inq_times'][] = time();
notify_mail(setting('order_email', setting('contact_email')), ucfirst($d['type']) . " request from {$d['name']}",
    "Name: {$d['name']}\nPhone: {$d['phone']}\nEmail: {$d['email']}\nEvent date: {$d['event_date']} {$d['event_time']}\nDuration: {$d['duration']}\nGuests: {$d['guests']}\nVenue: {$d['venue']}\nService: {$d['service_style']}\n\n{$d['message']}", $d['email']);
json_out(['ok' => true]);
