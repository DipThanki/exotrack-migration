<?php

$logfile = 'storage/logs/laravel.log';

if (file_exists($logfile)) {
    $lines = array_slice(array_reverse(file($logfile)), 0, 20);

    foreach ($lines as $line) {
        echo $line;
    }
} else {
    echo "Log file does not exist.";
}
