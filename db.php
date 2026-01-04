<?php

date_default_timezone_set('Europe/Tallinn');

$dbFile = __DIR__ . '/clicks.db';
$schema = __DIR__ . '/init.sql';

$db = new PDO('sqlite:' . $dbFile);
$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

$db->exec(file_get_contents($schema));

return $db;
