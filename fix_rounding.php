<?php
$file = 'app/Console/Commands/SyncTldPricing.php';
$content = file_get_contents($file);
$content = str_replace(
    "\$registerPrice = isset(\$pricing['register']) ? \$pricing['register'] * (1 + (\$markupPercentage / 100)) : null;",
    "\$registerPrice = isset(\$pricing['register']) ? round(\$pricing['register'] * (1 + (\$markupPercentage / 100)), 2) : null;",
    $content
);
$content = str_replace(
    "\$renewPrice = isset(\$pricing['renew']) ? \$pricing['renew'] * (1 + (\$markupPercentage / 100)) : null;",
    "\$renewPrice = isset(\$pricing['renew']) ? round(\$pricing['renew'] * (1 + (\$markupPercentage / 100)), 2) : null;",
    $content
);
$content = str_replace(
    "\$transferPrice = isset(\$pricing['transfer']) ? \$pricing['transfer'] * (1 + (\$markupPercentage / 100)) : null;",
    "\$transferPrice = isset(\$pricing['transfer']) ? round(\$pricing['transfer'] * (1 + (\$markupPercentage / 100)), 2) : null;",
    $content
);
file_put_contents($file, $content);
