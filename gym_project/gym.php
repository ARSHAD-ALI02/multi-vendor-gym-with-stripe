<?php
/**
 * Legacy entry point — forwards to the new home page.
 */
declare(strict_types=1);

header('Location: index.php', true, 302);
exit;
