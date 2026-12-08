<?php
defined('MOODLE_INTERNAL') || die();
$observers = [
 ['eventname'=>'\core\event\course_module_deleted','callback'=>'\local_assigntostudents\observer::module_deleted'],
 ['eventname'=>'\core\event\user_deleted','callback'=>'\local_assigntostudents\observer::user_deleted']
];
