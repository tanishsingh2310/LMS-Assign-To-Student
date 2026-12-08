<?php
defined('MOODLE_INTERNAL') || die();
$capabilities = ['local/assigntostudents:manage' => [
    'riskbitmask' => RISK_PERSONAL, 'captype' => 'write', 'contextlevel' => CONTEXT_MODULE,
    'archetypes' => ['manager'=>CAP_ALLOW, 'editingteacher'=>CAP_ALLOW, 'teacher'=>CAP_ALLOW]
]];
