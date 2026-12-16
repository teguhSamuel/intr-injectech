<?php

$maxStarInput = readline("Enter a value (n): ");

if ($maxStarInput === false || !is_numeric($maxStarInput) ) {
    echo "The input must be an integer\n";
    exit();
}

$n = (int) $maxStarInput;

if ($n < 1) {
    echo "The input must be greater than 1\n";
    exit();
}

for ($sub_r = 1; $sub_r <= $n; $sub_r++) {
    $rows = "";

    for ($space = 1; $space <= ($n - $sub_r); $space++) {
        $rows .= " ";
    }

    $maxWidth = 2 * $sub_r - 1;

    for ($sub_i = 1; $sub_i <= $maxWidth; $sub_i++) {
        if ($sub_r == $n || $sub_i == 1 || $sub_i == $maxWidth) {
            $rows .= "*";
        } else {
            $rows .= " ";
        }
    }

    echo $rows . "\n";
}
