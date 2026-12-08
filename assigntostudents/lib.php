<?php
defined('MOODLE_INTERNAL') || die();
use local_assigntostudents\store;
use local_assigntostudents\policy;

function local_assigntostudents_coursemodule_standard_elements($formwrapper, $mform) {
    global $PAGE;
    $course = $formwrapper->get_course();
    if ($course->id == SITEID) { return; }
    $cm = $formwrapper->get_coursemodule();
    $old = store::get((int)($cm->id ?? 0));
    $mform->addElement('header','atsheader',get_string('section','local_assigntostudents').' *');
    $mform->setExpanded('atsheader',true);
    if (!store::can_manage($formwrapper->get_context())) {
        $mform->addElement('static','atsdata',get_string('section','local_assigntostudents'),get_string('permission','local_assigntostudents'));
        return;
    }
    if (!store::enabled()) {
        $mform->addElement('static','atsdata',get_string('section','local_assigntostudents'),get_string('availabilitydisabled','local_assigntostudents'));
        return;
    }
    $roster = store::roster($course->id);
    // Preserve prior selections even when the roster or batches change later.
    foreach ($old['students'] ?? [] as $uid) {
        if (!isset($roster['users'][$uid])) {
            $roster['users'][$uid] = ['id'=>$uid,'name'=>'Previously assigned student #'.$uid,'username'=>'','batches'=>[],'inactive'=>true];
        }
    }
    foreach ($old['batches'] ?? [] as $bid) {
        if (!isset($roster['batches'][$bid])) {
            $roster['batches'][$bid] = ['id'=>$bid,'name'=>'Deleted batch #'.$bid,'count'=>0,'missing'=>true];
        }
    }
    $mform->addElement('textarea','atsdata',get_string('selection','local_assigntostudents'),['rows'=>3,'cols'=>50]);
    $mform->setType('atsdata',PARAM_RAW);
    $mform->setDefault('atsdata',json_encode($old ?? ['mode'=>'','batches'=>[],'students'=>[],'revision'=>0]));
    $mform->addElement('html','<div id="ats-selector" class="ats-selector"><p>'.s(get_string('jsrequired','local_assigntostudents')).'</p></div>');
    // No late CSS requirements; plugin stylesheet loads through the standard theme mechanism.
    $PAGE->requires->js_call_amd('local_assigntostudents/selector','init',[$roster,$old]);
}

function local_assigntostudents_coursemodule_validation($formwrapper,$data) {
    $course = $formwrapper->get_course();
    if ($course->id == SITEID) { return []; }
    $cm = $formwrapper->get_coursemodule();
    $old = store::get((int)($cm->id ?? 0));
    if (!store::enabled()) { return ['atsdata'=>get_string('availabilitydisabled','local_assigntostudents')]; }
    if (!store::can_manage($formwrapper->get_context())) {
        return $old ? [] : ['atsdata'=>get_string('permission','local_assigntostudents')];
    }
    $result = store::validate(((array)$data)['atsdata'] ?? '',$old,store::roster($course->id));
    return isset($result['error']) ? ['atsdata'=>get_string($result['error'],'local_assigntostudents')] : [];
}

function local_assigntostudents_coursemodule_edit_post_actions($moduleinfo,$course) {
    global $DB;
    if ($course->id == SITEID || empty($moduleinfo->coursemodule)) { return $moduleinfo; }
    $cmid = (int)$moduleinfo->coursemodule;
    $cm = $DB->get_record('course_modules',['id'=>$cmid,'course'=>$course->id],'id,course,availability',MUST_EXIST);
    $old = store::get($cmid);
    // The callback also runs for non-form integrations. Never overwrite a saved selection when absent.
    if (!isset($moduleinfo->atsdata) && !$old) { return $moduleinfo; }
    if (!store::enabled()) { throw new \moodle_exception('availabilitydisabled','local_assigntostudents'); }
    $lock = \core\lock\lock_config::get_lock_factory('local_assigntostudents')->get_lock('cm:'.$cmid,10);
    if (!$lock) { throw new \moodle_exception('stale','local_assigntostudents'); }
    try {
        $old = store::get($cmid);
        $tx = $DB->start_delegated_transaction();
        try {
            if (isset($moduleinfo->atsdata)) {
                require_capability('local/assigntostudents:manage',\context_module::instance($cmid));
                require_capability('moodle/course:manageactivities',\context_module::instance($cmid));
                $result = store::validate($moduleinfo->atsdata,$old,store::roster($course->id));
                if (isset($result['error'])) { throw new \moodle_exception($result['error'],'local_assigntostudents'); }
                if ($result['changed']) { store::save($cmid,$result['config'],$old); }
            }
            // Force a top-level AND with the assignment condition. Do not discard existing conditions.
            $native = $DB->get_field('course_modules','availability',['id'=>$cmid],MUST_EXIST);
            $json = policy::protect($native ?: null);
            // Validate against the native condition parser before writing.
            new \core_availability\tree(json_decode($json));
            if ($native !== $json) { $DB->set_field('course_modules','availability',$json,['id'=>$cmid]); }
            $moduleinfo->availability = $json;
            $moduleinfo->availabilityconditionsjson = $json;
            $tx->allow_commit();
        } catch (\Throwable $e) { $tx->rollback($e); }
        rebuild_course_cache($course->id,true);
    } finally { $lock->release(); }
    return $moduleinfo;
}
