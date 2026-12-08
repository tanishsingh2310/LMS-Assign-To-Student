<?php
namespace local_assigntostudents;
defined('MOODLE_INTERNAL') || die();
class observer {
    public static function module_deleted(\core\event\course_module_deleted $event): void {
        global $DB;
        foreach (['local_ats_student','local_ats_history','local_ats_activity'] as $table) {
            $DB->delete_records($table,['cmid'=>$event->objectid]);
        }
    }
    public static function user_deleted(\core\event\user_deleted $event): void {
        global $DB;
        $DB->delete_records('local_ats_student',['userid'=>$event->objectid]);
        $DB->delete_records_select('local_ats_history','userid = :u OR actorid = :a',['u'=>$event->objectid,'a'=>$event->objectid]);
    }
}
