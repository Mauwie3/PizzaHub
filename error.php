<?php
require_once __DIR__ . '/includes/bootstrap.php';
$code=inputText($_GET,'code');
friendlyError($code==='403'?403:404, $code==='403'?'This page is unavailable.':'That page is missing.', 'Let’s get you back to something delicious.');
