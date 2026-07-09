<?php
$phpunit = file_get_contents('phpunit.xml');
if (!strpos($phpunit, '<env name="APP_KEY"')) {
    $phpunit = str_replace(
        '<env name="APP_ENV" value="testing"/>',
        '<env name="APP_ENV" value="testing"/>' . "\n" . '        <env name="APP_KEY" value="base64:pU6/Rex3KVfcHckSVU0h0GIEDCztVPvFG7Q4/u10oZE="/>',
        $phpunit
    );
    file_put_contents('phpunit.xml', $phpunit);
}
