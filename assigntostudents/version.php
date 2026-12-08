<?php
defined('MOODLE_INTERNAL') || die();
$plugin->component = 'local_assigntostudents';
$plugin->version = 2026120800;
$plugin->requires = 2022112800;
$plugin->release = '1.0.0';
$plugin->maturity = MATURITY_BETA;
$plugin->dependencies = ['availability_assigntostudents' => 2026120800, 'enrol_batches' => 2026120504];
