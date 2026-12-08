<?php
namespace availability_assigntostudents;
defined('MOODLE_INTERNAL') || die();
class frontend extends \core_availability\frontend {
    protected function allow_add($course, ?\cm_info $cm = null, ?\section_info $section = null) { return false; }
}
