<?php
namespace local_assigntostudents;
defined('MOODLE_INTERNAL') || die();
class store {
    public static function enabled(): bool {
        global $CFG;
        return !empty($CFG->enableavailability) && array_key_exists('assigntostudents',
            \core_plugin_manager::instance()->get_enabled_plugins('availability'));
    }
    public static function can_manage(\context $context): bool {
        return has_capability('local/assigntostudents:manage', $context) &&
            has_capability('moodle/course:manageactivities', $context);
    }
    public static function get(int $cmid): ?array {
        global $DB;
        if (!$cmid || !$row = $DB->get_record('local_ats_activity', ['cmid'=>$cmid])) { return null; }
        $ids = $DB->get_fieldset_select('local_ats_student','userid','cmid = :cmid',['cmid'=>$cmid]);
        return policy::normalise(['mode'=>$row->mode,'batches'=>json_decode($row->batches,true),'students'=>$ids])
            + ['revision'=>(int)$row->revision];
    }
    public static function student(int $courseid, int $userid): bool {
        global $DB;
        $u = $DB->get_record('user',['id'=>$userid], 'id,deleted,suspended,username');
        if (!$u || $u->deleted || $u->suspended || isguestuser($userid) || is_siteadmin($userid)) { return false; }
        $ctx = \context_course::instance($courseid);
        if (!is_enrolled($ctx, $userid, '', true)) { return false; }
        $roleid = $DB->get_field('role','id',['shortname'=>'students']);
        if (!$roleid) { return false; }
        [$in,$params] = $DB->get_in_or_equal($ctx->get_parent_context_ids(true), SQL_PARAMS_NAMED, 'ctx');
        $params += ['uid'=>$userid,'rid'=>$roleid];
        return $DB->record_exists_select('role_assignments', 'userid=:uid AND roleid=:rid AND contextid '.$in, $params);
    }
    public static function roster(int $courseid): array {
        global $DB;
        $ctx = \context_course::instance($courseid);
        $roleid = $DB->get_field('role','id',['shortname'=>'students']);
        $users = [];
        if ($roleid) {
            [$in,$params] = $DB->get_in_or_equal($ctx->get_parent_context_ids(true), SQL_PARAMS_NAMED, 'ctx');
            $params['rid'] = $roleid;
            $assigned = $DB->get_records_sql('SELECT DISTINCT userid FROM {role_assignments} WHERE roleid=:rid AND contextid '.$in,$params);
            foreach (get_enrolled_users($ctx,'',0,'u.*','u.id ASC',0,0,true) as $u) {
                if (!isset($assigned[$u->id]) || $u->deleted || $u->suspended || isguestuser($u) || is_siteadmin($u->id)) { continue; }
                $users[(int)$u->id] = ['id'=>(int)$u->id,'name'=>fullname($u),'username'=>$u->username,'batches'=>[]];
            }
        }
        $batches = [];
        foreach ($DB->get_records('enrol_batches_batch',['courseid'=>$courseid],'name ASC') as $b) {
            $batches[(int)$b->id] = ['id'=>(int)$b->id,'name'=>html_entity_decode(str_replace('&emp;', '&amp;', $b->name),ENT_QUOTES|ENT_HTML5,'UTF-8'),'count'=>0];
        }
        $rs = $DB->get_recordset_sql('SELECT s.userid,s.batchid FROM {enrol_batches_student} s JOIN {enrol_batches_batch} b ON b.id=s.batchid WHERE b.courseid=:cid',['cid'=>$courseid]);
        try { foreach ($rs as $s) {
            if (isset($users[$s->userid],$batches[$s->batchid])) { $users[$s->userid]['batches'][]=(int)$s->batchid; $batches[$s->batchid]['count']++; }
        }} finally { $rs->close(); }
        return ['users'=>$users,'batches'=>$batches];
    }
    public static function validate($raw, ?array $old, array $roster): array {
        try {
            $data = json_decode((string)$raw,true,512,JSON_THROW_ON_ERROR);
            if (!is_array($data)) { throw new \InvalidArgumentException('data'); }
            $new = policy::normalise($data);
        } catch (\Throwable $e) { return ['error'=>'required']; }
        $oldconfig = $old ? policy::normalise($old) : null;
        if ((int)($data['revision'] ?? -1) !== (int)($old['revision'] ?? 0)) { return ['error'=>'stale']; }
        if ($new === $oldconfig) { return ['config'=>$new,'changed'=>false]; }
        if ($new['mode'] !== 'all' && !$new['students']) { return ['error'=>'required']; }
        if ($new['mode'] === 'batch' && !$new['batches']) { return ['error'=>'required']; }
        $oldids = $old['students'] ?? [];
        foreach ($new['batches'] as $bid) {
            if (!isset($roster['batches'][$bid]) && !in_array($bid,$old['batches'] ?? [],true)) { return ['error'=>'invalidselection']; }
        }
        foreach ($new['students'] as $uid) {
            // Existing saved selections can survive later enrolment/batch changes.
            if (in_array($uid,$oldids,true)) { continue; }
            if (!isset($roster['users'][$uid]) || ($new['mode']==='batch' && !array_intersect($new['batches'],$roster['users'][$uid]['batches']))) {
                return ['error'=>'invalidselection'];
            }
        }
        if ($old && empty($data['confirmed'])) { return ['error'=>'confirm']; }
        return ['config'=>$new,'changed'=>true];
    }
    public static function save(int $cmid,array $config,?array $old): void {
        global $DB,$USER;
        $record = (object)['cmid'=>$cmid,'mode'=>$config['mode'],'batches'=>json_encode($config['batches']), 'revision'=>($old['revision'] ?? 0)+1];
        if ($id = $DB->get_field('local_ats_activity','id',['cmid'=>$cmid])) { $record->id=$id; $DB->update_record('local_ats_activity',$record); }
        else { $DB->insert_record('local_ats_activity',$record); }
        $before = $old['students'] ?? [];
        foreach (array_diff($before,$config['students']) as $uid) {
            $DB->delete_records('local_ats_student',['cmid'=>$cmid,'userid'=>$uid]); self::audit($cmid,$uid,'removed');
        }
        foreach (array_diff($config['students'],$before) as $uid) {
            $DB->insert_record('local_ats_student',(object)['cmid'=>$cmid,'userid'=>$uid]); self::audit($cmid,$uid,'added');
        }
        self::audit($cmid,0,'mode_'.$config['mode']);
    }
    private static function audit(int $cmid,int $uid,string $action): void {
        global $DB,$USER;
        $DB->insert_record('local_ats_history',(object)['cmid'=>$cmid,'userid'=>$uid,'actorid'=>$USER->id,'action'=>$action,'timecreated'=>time()]);
    }
}
