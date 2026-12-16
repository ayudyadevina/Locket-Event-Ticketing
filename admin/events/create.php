<?php

require_once __DIR__ . '/../../includes/auth.php';

requireAdmin();

header('Location: ' . BASE_URL . '/admin/events/index.php', true, 302);
exit;
