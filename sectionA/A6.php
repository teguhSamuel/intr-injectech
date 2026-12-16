<?php

$maxStarInput = readline("Enter a value (n): ");

if ($maxStarInput === false || !is_numeric($maxStarInput)) {
    echo "Invalid input\n";
    exit();
}

$n = (int) $maxStarInput;

if ($n < 1) {
    echo "The input must be greater than 1\n";
    exit();
}

if ($n % 2 == 0) {
    echo "n must be odd\n";
    exit();
}

for ($sub_r = 1; $sub_r <= $n; $sub_r++) {
    $rows = "";

    for ($sub_i = 1; $sub_i <= $n; $sub_i++) {
        if ($sub_i == $sub_r || $sub_i == ($n - $sub_r + 1)) {
            $rows .= "*";
        } else {
            $rows .= " ";
        }
    }

    echo $rows . "\n";
}
