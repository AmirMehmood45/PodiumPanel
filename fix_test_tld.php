<?php
$file = 'tests/Feature/SyncTldPricingTest.php';
$content = file_get_contents($file);
$content = str_replace(
    "'register_price' => 11.496,",
    "'register_price' => 11.50,",
    $content
);
$content = str_replace(
    "'renew_price' => 12.696,",
    "'renew_price' => 12.70,",
    $content
);
$content = str_replace(
    "'transfer_price' => 10.296,",
    "'transfer_price' => 10.30,",
    $content
);
$content = str_replace(
    "'register_price' => 14.376,",
    "'register_price' => 14.38,",
    $content
);
$content = str_replace(
    "'renew_price' => 15.576,",
    "'renew_price' => 15.58,",
    $content
);
$content = str_replace(
    "'transfer_price' => 13.176,",
    "'transfer_price' => 13.18,",
    $content
);
file_put_contents($file, $content);
