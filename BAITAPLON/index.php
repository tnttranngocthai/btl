<?php
/**
 * Root entrypoint
 *
 * Luồng web chính luôn bắt đầu từ client/index.php.
 * File này chỉ chuyển hướng để tránh xung đột với client/index.php.
 */
header('Location: client/', true, 302);
exit;
