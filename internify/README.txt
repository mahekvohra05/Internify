INTERNIFY - Internship Finder System  (Core PHP + MySQL + XAMPP)  -  UPGRADED VERSION
====================================================================================

1. INSTALL ON XAMPP (Windows)
-----------------------------
 1) Open the XAMPP Control Panel and START "Apache" and "MySQL".
 2) Copy this whole folder (internify) to:   C:\xampp\htdocs\internify
 3) Open  http://localhost/phpmyadmin  ->  click "Import"  ->  Choose File
    database/internship_finder.sql  ->  click "Go".
      * Brand-new install : creates the database "internship_finder", all 11 tables and 6 sample internships.
      * Upgrading your OLD database : just import the same file. It never drops tables and never deletes
        records - it only creates the new tables and adds the new columns.
 4) The SQL file already contains a demo admin and 12 demo students:
        Admin   : admin@internify.com  /  Admin@1234   (login: admin-login.php)
        Student : aarav.shah@demo.com  /  Student@123   (all demo students use this password)
    Change the admin password in Admin > Settings. admin-setup.php is only needed if you remove the demo admin.
    (old step) Create the admin account:
        http://localhost/internify/admin-setup.php
    Choose a name, email and a password (8+ characters with letters and numbers).
 5) Open the website:         http://localhost/internify/
    Admin login:              http://localhost/internify/admin-login.php
    Student login:            http://localhost/internify/login.php
 6) If your MySQL has a password, edit db_connect.php (host / user / password).

 Charts need Chart.js. By default it is loaded from the internet (cdn.jsdelivr.net).
 To work fully offline: download https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js
 and save it as  assets/js/chart.umd.min.js  - the site then uses that local file automatically.

 Resumes are saved in  uploads/resumes/  (protected by .htaccess and only served through
 resume-download.php after a login check). If an upload says "could not be saved", check that
 the folder exists and is writable. If you change the PHP limit, raise upload_max_filesize / post_max_size
 in php.ini (resume limit in this project: 2 MB).

2. WHAT'S NEW
-------------
 Student : resume upload / replace / view / download, profile completion %, notifications (bell with unread
           count, mark as read), deadline alerts, internship stipend filter, feedback form, student ID (STU0001).
 Admin   : 10-item menu (Dashboard, Manage Students, Manage Internships, Manage Applications, Resume Management,
           Reports & Analytics, Notifications, Admin Activity Logs, Settings, Logout), activate / deactivate
           internships, internship view page, application filters by date, CSV export (students, internships,
           applications, login records, resume records), Print buttons, feedback inbox, send notifications.
 System  : login tracking (student + separate admin log), admin activity log, automatic expiry of internships
           after their deadline, notifications on approve / reject and new internships.

3. SECURITY NOTES
-----------------
 * Prepared statements everywhere, password_hash / password_verify, CSRF token on every form, POST for deletes.
 * Student and admin sessions are separate; every page checks the right login.
 * 5 wrong passwords for the same email = locked for 15 minutes (student and admin).
 * Resume upload checks: extension, real file signature, MIME type, size; stored under a random name.
 * Before putting the site online: set APP_DEBUG to false (includes/functions.php) and delete admin-setup.php.

4. FORGOT ADMIN PASSWORD?
-------------------------
 phpMyAdmin -> internship_finder -> admins -> delete the row, then open admin-setup.php again.

5. HOW TO TEST EVERYTHING (about 20 minutes)
--------------------------------------------
 A. Student registration : register.php -> fill the form. Try the same email again (must be refused), a
    weak password and mismatching passwords (must show errors). Register 2 students (A and B).
 B. Student login        : login with A. Then logout. Try a wrong password once (a "failed" log is stored).
 C. Profile              : My Profile -> change the college -> save. Change Password -> use it to login again.
                           Dashboard should show Profile Completion 70% until a resume is uploaded.
 D. Resume               : My Resume -> upload a PDF (works) -> upload a .txt or a .exe renamed to .pdf (must be
                           refused) -> replace with a DOCX -> View / Download. Completion becomes 100%.
 E. Admin login          : admin-login.php. Open Admin > Settings: change profile, change password, edit website info.
 F. Student CRUD         : Manage Students -> Add, View (see last login + resume), Edit, search / filter, Export CSV,
                           Delete (confirmation box).
 G. Internship CRUD      : Manage Internships -> Add (students get a notification), View, Edit, Deactivate
                           (it disappears from the student site) / Activate, Delete. Add one with a deadline
                           in 2 days -> "closing soon" badge appears for students.
 H. Applications         : As student A apply for an internship (second try must say "already applied").
                           As admin: Approve / Reject / Pending / Delete; filter by status and date.
                           Student A should see the new status in My Applications and a notification.
 I. Resume Management    : Admin > Resume Management -> Download / View a resume, Missing filter, export.
 J. Reports              : Admin > Reports & Analytics -> try Today / 7 days / This Month / Custom range.
                           Numbers and all 9 charts come from MySQL. Login counts increase only after a real
                           login (refreshing the page does not add one).
 K. Logs & feedback      : Admin Activity Logs show every action above. Student > Feedback -> send; Admin >
                           Notifications > Feedback Inbox -> mark Reviewed / Resolved.
 L. Security             : While logged out, open admin-dashboard.php, student-dashboard.php and
                           resume-download.php (must redirect to login). Log in as a student and open
                           resume-download.php?student=1 (must redirect to the admin login). Open
                           http://localhost/internify/uploads/resumes/ (must be forbidden).
 M. Logout               : both logouts return to their login pages; the Back button must not show private pages.
