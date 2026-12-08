# Assign to Students

Assign to Students is an LMS plugin designed to simplify the selective assignment of activities and resources to students. It provides Teaching Staff with a mandatory student assignment section within activity settings, allowing activities to be assigned to all students, selected batches or individual students.

The plugin maintains student assignment settings independently of other activity configurations and preserves existing academic records.

## Features

- Mandatory Assign to Students section.
- Assignment to all enrolled students.
- Batch-wise student assignment.
- Multiple batch selection.
- Individual student selection within selected batches.
- Automatic selection of students from selected batches.
- Individual and bulk checkbox selection.
- Search by Full Name and Enrollment No.
- Ascending and descending sorting.
- Duplicate student prevention.
- Integration with Smart Batches.
- Independent student assignment storage.
- Assignment change confirmation.
- Assignment change history.
- Dedicated Teaching Staff permissions.
- Server-side activity access control.
- Preservation of previous submissions, attempts and grades.
- Responsive orange and blue user interface.
- No core file modifications.

## Supported Activities and Resources

The plugin is designed for activities and resources using the standard activity settings and access interfaces, including:

- Quiz
- Assignment
- VPL
- Forum
- Lesson
- Workshop
- Feedback
- SCORM
- H5P
- File
- Folder
- Page
- URL
- Book
- Other compatible activities and resources

Third-party activity compatibility must be verified before production deployment.

## Plugin Components

The project consists of two cooperating components.

| Component | Purpose |
|---|---|
| local_assigntostudents | Student assignment interface, validation, storage and permissions |
| availability_assigntostudents | Server-side activity access enforcement |

Both components are required.

## Dependencies

- LMS version 4.1 or above as the initial compatibility target.
- Smart Batches v1.4.0 or a compatible version.
- Restricted access functionality enabled.
- Assign to Students availability condition enabled.
- Student role shortname: `students`.

## Installation

1. Download both installation ZIP packages from the Releases section.
2. Log in to the LMS as an administrator.
3. Navigate to Site administration → Plugins → Install plugins.
4. Install the availability_assigntostudents component.
5. Install the local_assigntostudents component.
6. Navigate to Site administration → General → Advanced features.
7. Enable restricted access.
8. Navigate to Plugins → Availability restrictions → Manage restrictions.
9. Enable the Assign to Students condition.
10. Purge all caches.

## Usage

1. Open the desired course.
2. Create or edit an activity or resource.
3. Locate the Assign to Students section.
4. Select the required assignment type.
5. Select batches or individual students where applicable.
6. Save the activity settings.

## Assignment Types

### All Students

Assigns the activity to all eligible enrolled students, including future eligible course enrolments.

### Batch Wise

Displays students belonging to the selected batches. Teaching Staff can select or deselect individual students before saving.

The exact selected student IDs are saved independently of future batch membership changes.

### Individual Students

Displays eligible enrolled students within the course and allows selective assignment using checkboxes.

## Independent Settings

Changing unrelated activity settings does not modify saved student assignments.

Similarly, modifying student assignments does not directly modify activity timing, deadlines, grading configurations, attempt limits or other standard settings.

Existing access restrictions are retained.

## Academic Record Preservation

The plugin does not directly modify or delete existing academic records when changing student assignments.

The following records are preserved:

- Quiz attempts and answers.
- Assignment submissions.
- Submitted files.
- VPL submissions and evaluation results.
- Grades and marks.
- Teacher feedback.
- Completion records.
- Activity logs.

Students removed from an assignment may lose activity access, but their existing academic records remain stored.

## Permissions

The plugin introduces a dedicated capability:

`local/assigntostudents:manage`

Administrators can grant this capability to authorised institutional roles, including Teaching Staff.

Users must also have the normal permissions required to create or edit the corresponding activity.

## Database Architecture

| Table | Purpose |
|---|---|
| local_ats_activity | Stores activity assignment configuration and revision |
| local_ats_student | Stores selected student IDs |
| local_ats_history | Stores assignment change history |

Smart Batches data is used as a source for student selection without modifying batch membership or standard course groups.

## Technical Specifications

| Property | Value |
|---|---|
| Project name | Assign to Students |
| Version | 1.0.0 |
| Release status | Beta |
| Backend | PHP |
| Frontend | JavaScript and CSS |
| Plugin components | 2 |
| Custom database tables | 3 |
| Core modifications | None |
| Standard Groups dependency | None |

## Security

The plugin uses server-side validation, capability checks, course enrolment validation and native activity availability enforcement.

Client-side controls are not used as the sole access-control mechanism.

## Known Limitations

- Restricted access must remain enabled.
- Both plugin components must remain installed and enabled.
- VPL and other third-party activity compatibility require live testing.
- Native grading and reporting lists remain unchanged.
- Automatic gradebook exclusion for unassigned students is not implemented.
- Individual course backup, restore and activity duplication require further integration.
- Live academic record preservation and access enforcement must be verified before production use.

## License

GNU General Public License, subject to the applicable source code licensing requirements.