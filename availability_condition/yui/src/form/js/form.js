M.availability_assigntostudents = M.availability_assigntostudents || {};
M.availability_assigntostudents.form = Y.Object(M.core_availability.plugin);
M.availability_assigntostudents.form.getNode = function() {
    return Y.Node.create('<span class="ats-managed-condition">Managed by Assign to Students</span>');
};
M.availability_assigntostudents.form.fillValue = function() {};
M.availability_assigntostudents.form.fillErrors = function() {};
