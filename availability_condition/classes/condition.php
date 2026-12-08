<?php
namespace availability_assigntostudents;
defined('MOODLE_INTERNAL') || die();
class condition extends \core_availability\condition {
    public function __construct($structure) { }
    public function save() { return (object)['type'=>'assigntostudents']; }
    public function is_available($not, \core_availability\info $info, $grabthelot, $userid) {
        global $DB;
        // A condition copied into a new activity without its local records fails closed.
        if (!$info instanceof \core_availability\info_module || !class_exists('\local_assigntostudents\store')) { return false; }
        $cm = $info->get_course_module();
        $ctx = \context_module::instance($cm->id);
        // Normal staff editing capabilities remain independent of student targeting.
        if (has_capability('moodle/course:manageactivities',$ctx,$userid)) { return true; }
        $record = $DB->get_record('local_ats_activity',['cmid'=>$cm->id]);
        if (!$record || !\local_assigntostudents\store::student((int)$info->get_course()->id,(int)$userid)) { return false; }
        // This is a mandatory positive condition, never an inverted student list.
        if ($not) { return false; }
        if ($record->mode === 'all') { return true; }
        return in_array($record->mode,['batch','individual'],true) &&
            $DB->record_exists('local_ats_student',['cmid'=>$cm->id,'userid'=>$userid]);
    }
    public function get_description($full,$not,\core_availability\info $info) {
        return get_string('requires','availability_assigntostudents');
    }
    protected function get_debug_string() { return 'managed student assignment'; }
    // Do not filter grading/reporting user lists: historic student work must remain visible.
    public function is_applied_to_user_lists() { return false; }
}
