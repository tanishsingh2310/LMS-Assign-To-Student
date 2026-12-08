define([], function() {
    'use strict';
    function init(roster, old) {
        var root = document.getElementById('ats-selector'), field = document.querySelector('[name="atsdata"]');
        if (!root || !field) { return; }
        var state; try { state = JSON.parse(field.value); } catch(e) { state = {}; }
        var ids = function(v) { return [...new Set((Array.isArray(v)?v:[]).map(Number))].sort((a,b)=>a-b); };
        state = {mode:state.mode||'', batches:ids(state.batches), students:ids(state.students), revision:Number(state.revision||0), confirmed:false};
        var users = Object.values(roster.users), batches = Object.values(roster.batches);
        var initial = old ? {mode:old.mode,batches:ids(old.batches),students:ids(old.students)} : null;
        var search='', sort='name', ascending=true;
        var make = function(tag,text,cls) { var e=document.createElement(tag); if(text!==undefined){e.textContent=text;} if(cls){e.className=cls;} return e; };
        var add = function(parent,tag,text,cls) {var e=make(tag,text,cls);parent.appendChild(e);return e;};
        var contains = function(arr,v){return arr.indexOf(v)!==-1;};
        var config = function(){return {mode:state.mode,batches:state.mode==='batch'?ids(state.batches):[],students:state.mode==='all'?[]:ids(state.students)};};
        var changed = function(){return initial && JSON.stringify(config())!==JSON.stringify(initial);};
        var sync = function(){field.value=JSON.stringify(Object.assign(config(),{revision:state.revision,confirmed:state.confirmed}));};
        var selected = function(u){return contains(state.students,u.id);};
        var inBatches = function(u,bs){return u.batches.some(b=>contains(bs,b));};
        var eligible = function(u){return state.mode==='individual' || inBatches(u,state.batches) || selected(u);};
        var mutate = function(){state.confirmed=false;sync();render();};
        var checkbox = function(parent,label,checked,handler,disabled) {
            var wrap=add(parent,'label',undefined,'ats-check'); var box=add(wrap,'input');box.type='checkbox';box.checked=checked;box.disabled=!!disabled;
            if(label){add(wrap,'span',label);}box.addEventListener('change',()=>handler(box.checked));return box;
        };
        var button=function(parent,text,handler,cls){var b=add(parent,'button',text,cls||'ats-sort');b.type='button';b.addEventListener('click',handler);return b;};
        function render() {
            root.replaceChildren();
            var modes=add(root,'div',undefined,'ats-modes');
            [['all','All students'],['batch','Batch wise'],['individual','Select individual students']].forEach(function(m){
                var label=add(modes,'label',undefined,'ats-check');var input=add(label,'input');input.type='radio';input.name='ats_ui_mode';input.checked=state.mode===m[0];
                add(label,'span',m[1]);input.addEventListener('change',function(){state.mode=m[0];state.batches=[];state.students=[];search='';mutate();});
            });
            if(state.mode==='all') {
                add(root,'div','All eligible enrolled students, including future enrolments.','ats-summary');
            }
            if(state.mode==='batch') {
                add(root,'h4','Select batches');var list=add(root,'div',undefined,'ats-batches');
                if(!batches.length){add(list,'p','There are no batches yet.');}
                batches.forEach(function(b){
                    checkbox(list,b.name+' ('+b.count+' students)',contains(state.batches,b.id),function(on){
                        var prev=state.batches.slice();state.batches=on?ids(prev.concat(b.id)):prev.filter(id=>id!==b.id);
                        if(on){users.forEach(u=>{if(!u.inactive&&contains(u.batches,b.id)&&!inBatches(u,prev)){state.students.push(u.id);}});}
                        else {state.students=state.students.filter(id=>{var u=users.find(x=>x.id===id);return u && (!inBatches(u,prev)||inBatches(u,state.batches));});}
                        state.students=ids(state.students);mutate();
                    },b.missing&&!contains(state.batches,b.id));
                });
            }
            if(state.mode==='individual'||(state.mode==='batch'&&(state.batches.length||state.students.length))) {
                add(root,'h4','Select students');
                if(state.mode==='batch'){add(root,'p','Students from newly selected batches are checked automatically. Previously saved students remain selected until explicitly removed.','ats-note');}
                var inp=add(root,'input',undefined,'form-control ats-search');inp.type='search';inp.placeholder='Search by name or enrollment no.';inp.value=search;inp.setAttribute('aria-label','Search students');
                var tablewrap=add(root,'div',undefined,'ats-table-wrap');
                var summary=add(root,'div',undefined,'ats-summary');
                function drawTable(){
                    tablewrap.replaceChildren();var table=add(tablewrap,'table',undefined,'ats-table');var thead=add(table,'thead'),tr=add(thead,'tr');
                    var visible=users.filter(u=>eligible(u)&&((u.name+' '+u.username).toLowerCase().includes(search.toLowerCase()))).sort((a,b)=>a[sort].localeCompare(b[sort],undefined,{numeric:true,sensitivity:'base'})*(ascending?1:-1));
                    var selectable=visible.filter(u=>!u.inactive && (state.mode==='individual'||inBatches(u,state.batches)));
                    var all=checkbox(add(tr,'th'),'Select all',selectable.length>0&&selectable.every(selected),function(on){state.students=on?ids(state.students.concat(selectable.map(u=>u.id))):state.students.filter(id=>!selectable.some(u=>u.id===id));mutate();},!selectable.length);
                    all.indeterminate=selectable.some(selected)&&!selectable.every(selected);
                    [['name','Full Name'],['username','Enrollment No.']].forEach(function(col){button(add(tr,'th'),col[1]+(sort===col[0]?(ascending?' ↑':' ↓'):' ↕'),function(){ascending=sort===col[0]?!ascending:true;sort=col[0];drawTable();});});
                    add(tr,'th','Batch');var tbody=add(table,'tbody');
                    visible.forEach(function(u){var row=add(tbody,'tr',undefined,selected(u)?'ats-selected':'');
                        var chk=checkbox(add(row,'td'),'',selected(u),function(on){state.students=on?ids(state.students.concat(u.id)):state.students.filter(id=>id!==u.id);mutate();},!selected(u)&&(u.inactive||(state.mode==='batch'&&!inBatches(u,state.batches))));chk.setAttribute('aria-label','Select '+u.name);
                        add(row,'td',u.name);add(row,'td',u.username||'—');var names=u.batches.map(id=>{var b=batches.find(x=>x.id===id);return b?b.name:'';}).filter(Boolean);add(row,'td',names.join(', ')||'—');
                    });
                    if(!visible.length){var td=add(add(tbody,'tr'),'td','No matching students.');td.colSpan=4;}
                    summary.textContent='Available: '+users.filter(eligible).length+' | Selected: '+state.students.length;
                }
                inp.addEventListener('input',function(){search=inp.value;drawTable();});drawTable();
            }
            if(changed()){
                var now=config();var oldset=initial.mode==='all'?users.filter(u=>!u.inactive).map(u=>u.id):initial.students;
                var newset=now.mode==='all'?users.filter(u=>!u.inactive).map(u=>u.id):now.students;
                var added=newset.filter(id=>!contains(oldset,id)).length, removed=oldset.filter(id=>!contains(newset,id)).length;
                var warning=add(root,'div',undefined,'ats-warning');add(warning,'strong','Confirm assignment changes');
                add(warning,'p','Students added: '+added+' | Students removed: '+removed+'. Existing attempts, submissions and grades will not be deleted by this setting. Removed students may lose access.');
                checkbox(warning,'Confirm these assignment changes',state.confirmed,function(on){state.confirmed=on;sync();});
            }
            sync();
        }
        field.style.display='none';render();
    }
    return {init:init};
});
