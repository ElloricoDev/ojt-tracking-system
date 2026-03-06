# OJT DTR Tracking System - Client User Guide

## 1. Login and Role Access
1. Open the web app login page.
2. Enter your email and password.
3. The system redirects based on role:
- Admin -> Admin Dashboard
- Supervisor -> Supervisor Dashboard
- Student -> Student Dashboard

If your email is not yet verified, you will be redirected to the Verify Email page.

## 2. Admin Guide

### 2.1 Create Company
1. Open `Company Management`.
2. Click `Add Company`.
3. Fill in company details and save.

### 2.2 Create User With Role Profile
1. Open `User Management`.
2. Click `Add User`.
3. Fill account details.
4. Select role:
- `Student`: fill Student Profile section (school, course, hours, status).
- `Supervisor`: fill Supervisor Profile section (company, position).
5. Save.

### 2.3 Edit User and Profile
1. Open `User Management`.
2. Click `Edit` on target user.
3. Update user details and role profile section.
4. Save.

### 2.4 Assign Student to Supervisor
1. Open `Intern Management`.
2. Create assignment linking student, supervisor, and company.

### 2.5 Reports
1. Open `Reports`.
2. Export DTR/Attendance/Progress files (Excel/PDF).

## 3. Student Guide
1. Open `DTR Page`.
2. Click `Time In` at start of shift.
3. Click `Time Out` at end of shift.
4. Open `Daily Reports` and submit report details.
5. Review rendered and remaining hours on dashboard.

## 4. Supervisor Guide
1. Open `DTR Page` (pending approvals).
2. Review intern entries.
3. Click `Approve` or `Reject` (with remarks).
4. Check dashboard analytics and intern reports.

## 5. Error Handling and Meaning
- `403 Forbidden`: You are not allowed to access that endpoint/page for your role.
- `422 Unprocessable`: Input is invalid or profile setup is incomplete.
- `Invalid credentials`: Email/password combination is incorrect.

## 6. Recommended Daily Process
1. Admin checks dashboard and pending setup issues.
2. Students complete attendance and daily reports.
3. Supervisors approve/reject DTR logs before end of day.
4. Admin exports reports weekly.

## 7. Screenshot Map
Use these capture targets for client training deck:
- `docs/screenshots/01-login.png`
- `docs/screenshots/02-admin-dashboard.png`
- `docs/screenshots/03-user-create-with-profile.png`
- `docs/screenshots/04-user-edit-profile.png`
- `docs/screenshots/05-company-management.png`
- `docs/screenshots/06-intern-assignment.png`
- `docs/screenshots/07-student-dashboard.png`
- `docs/screenshots/08-dtr-timein-timeout.png`
- `docs/screenshots/09-daily-report-submit.png`
- `docs/screenshots/10-supervisor-dtr-approval.png`
- `docs/screenshots/11-reports-export.png`
