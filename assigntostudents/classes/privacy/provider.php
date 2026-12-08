<?php
namespace local_assigntostudents\privacy;
defined('MOODLE_INTERNAL') || die();
use core_privacy\local\metadata\collection;
use core_privacy\local\request\contextlist;
use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\userlist;
use core_privacy\local\request\approved_userlist;
use core_privacy\local\request\writer;
class provider implements \core_privacy\local\metadata\provider, \core_privacy\local\request\plugin\provider, \core_privacy\local\request\core_userlist_provider {
    public static function get_metadata(collection $collection): collection {
        $collection->add_database_table('local_ats_student',['cmid'=>'privacy:metadata:cmid','userid'=>'privacy:metadata:userid'],'privacy:metadata:student');
        $collection->add_database_table('local_ats_history',['cmid'=>'privacy:metadata:cmid','userid'=>'privacy:metadata:userid','actorid'=>'privacy:metadata:actorid','action'=>'privacy:metadata:action','timecreated'=>'privacy:metadata:timecreated'],'privacy:metadata:history');
        return $collection;
    }
    public static function get_contexts_for_userid(int $userid): contextlist {
        $list=new contextlist();
        $list->add_from_sql('SELECT c.id FROM {context} c JOIN {local_ats_student} s ON s.cmid=c.instanceid WHERE c.contextlevel=:l AND s.userid=:u',['l'=>CONTEXT_MODULE,'u'=>$userid]);
        $list->add_from_sql('SELECT c.id FROM {context} c JOIN {local_ats_history} h ON h.cmid=c.instanceid WHERE c.contextlevel=:l AND (h.userid=:u OR h.actorid=:a)',['l'=>CONTEXT_MODULE,'u'=>$userid,'a'=>$userid]);
        return $list;
    }
    public static function export_user_data(approved_contextlist $contextlist): void {
        global $DB;
        $uid=$contextlist->get_user()->id;
        foreach ($contextlist->get_contexts() as $ctx) {
            if ($ctx->contextlevel!==CONTEXT_MODULE) { continue; }
            $history=$DB->get_records_select('local_ats_history','cmid=:c AND (userid=:u OR actorid=:a)',['c'=>$ctx->instanceid,'u'=>$uid,'a'=>$uid]);
            $events=[];
            foreach ($history as $h) { $events[]=['action'=>$h->action,'timecreated'=>$h->timecreated,'changed_by_you'=>(int)$h->actorid===$uid,'about_you'=>(int)$h->userid===$uid]; }
            writer::with_context($ctx)->export_data(['Assign to Students'],(object)['selected'=>$DB->record_exists('local_ats_student',['cmid'=>$ctx->instanceid,'userid'=>$uid]),'history'=>$events]);
        }
    }
    public static function delete_data_for_all_users_in_context(\context $context): void {
        global $DB;
        if ($context->contextlevel!==CONTEXT_MODULE) { return; }
        foreach (['local_ats_student','local_ats_history'] as $table) { $DB->delete_records($table,['cmid'=>$context->instanceid]); }
        // Keep the mode and access condition; never widen access by erasing selections.
        rebuild_course_cache($context->get_course_context()->instanceid,true);
    }
    public static function delete_data_for_user(approved_contextlist $contextlist): void {
        foreach ($contextlist->get_contexts() as $ctx) { self::erase($ctx,[$contextlist->get_user()->id]); }
    }
    public static function get_users_in_context(userlist $userlist): void {
        $ctx=$userlist->get_context();if ($ctx->contextlevel!==CONTEXT_MODULE) { return; }
        $userlist->add_from_sql('userid','SELECT userid FROM {local_ats_student} WHERE cmid=:c',['c'=>$ctx->instanceid]);
        $userlist->add_from_sql('userid','SELECT userid FROM {local_ats_history} WHERE cmid=:c AND userid>0',['c'=>$ctx->instanceid]);
        $userlist->add_from_sql('actorid','SELECT actorid FROM {local_ats_history} WHERE cmid=:c AND actorid>0',['c'=>$ctx->instanceid]);
    }
    public static function delete_data_for_users(approved_userlist $userlist): void { self::erase($userlist->get_context(),$userlist->get_userids()); }
    private static function erase(\context $ctx,array $ids): void {
        global $DB;
        if ($ctx->contextlevel!==CONTEXT_MODULE || !$ids) { return; }
        [$in,$p]=$DB->get_in_or_equal($ids,SQL_PARAMS_NAMED,'u');$p['c']=$ctx->instanceid;
        $DB->delete_records_select('local_ats_student','cmid=:c AND userid '.$in,$p);
        $DB->delete_records_select('local_ats_history','cmid=:c AND userid '.$in,$p);
        $DB->delete_records_select('local_ats_history','cmid=:c AND actorid '.$in,$p);
        rebuild_course_cache($ctx->get_course_context()->instanceid,true);
    }
}
