# College Management System - Quick Start Guide

## System Overview
A comprehensive web-based College Management System with support for Students, Teachers, and Administrators.

## Important Note on Database Port
**Database Port:** 3307 (configured in `includes/config.php`)  
If your XAMPP MySQL is on a different port (default 3306), update the `DB_PORT` in `includes/config.php`

---

## Default Login Credentials

### Admin
- **Username:** admin
- **Email:** admin@college.edu  
- **Password:** Admin@123

### Sample Users
All sample users (teachers and students) use password: `Teacher@123` or `Student@123`

**Sample Credentials:**
| Role | Username | Email | Type |
|------|----------|-------|------|
| Admin | admin | admin@college.edu | - |
| Teacher | prof.sharma | sharma@college.edu | Password: Teacher@123 |
| Teacher | prof.patel | patel@college.edu | Password: Teacher@123 |
| Student | rahul.cs | rahul@student.college.edu | Password: Student@123 |
| Student | anita.ec | anita@student.college.edu | Password: Student@123 |

---

## System Features

### 📚 Student Features
- **Dashboard** - Overview of grades, attendance, assignments
- **Timetable** - View class schedule (Daily/Grid/List view options)
- **Assignments** - Download and submit assignments
- **Results** - View exam marks, SGPA, grades
- **Attendance** - Check attendance records
- **Materials** - Download study materials
- **Notices** - Read college announcements
- **Complaints** - File grievances to administration
- **Messages** - Send messages to teachers
- **Profile** - View and update personal information

### 👨‍🏫 Teacher Features
- **Dashboard** - Quick overview of teaching statistics
- **Assignments** - Create and grade assignments
- **Marks Entry** - Enter exam marks with auto-calculation
- **Attendance** - Mark student attendance
- **Materials** - Upload study materials
- **Timetable** - View assigned classes
- **Notices** - Post announcements
- **Messages** - Send messages to students/admin
- **Profile** - View teaching details

### 🔧 Admin Features
- **Dashboard** - System-wide statistics and insights
- **Students** - Manage student profiles and enrollments
- **Teachers** - Manage faculty information
- **Courses** - Create and manage course offerings
- **Subjects** - Manage subjects and assignments
- **Departments** - Manage departments
- **Exams** - Create exams and publish results
- **Timetable** - Schedule classes
- **Attendance** - View attendance reports
- **Complaints** - Manage student complaints
- **Notices** - Post system-wide notices
- **Events** - Organize college events

---

## Key Fixes and Improvements (Completed)

✅ **Critical Bugs Fixed:**
- PDO parameter binding errors in query execution
- Assignment upload response errors
- Complaint response handling
- Parameter naming conflicts in queries

✅ **Features Enhanced:**
- Timetable UI with multiple view options (Daily/Grid/List)
- Comprehensive exam management with result publishing
- Complete marks dashboard for students (exams + assignments)
- Better error handling and validation across all modules
- Improved UI/UX with progress indicators and visual feedback

✅ **Data Integrity:**
- All data fetched from database (no hardcoded fake data)
- Proper preparation of SQL statements
- Input validation and output escaping
- File upload security measures

---

## File Structure

```
CMS/
├── includes/
│   ├── config.php          # Configuration & constants
│   ├── db.php              # Database connection
│   ├── auth.php            # Authentication & helpers
│   ├── header.php          # Common header
│   └── footer.php          # Common footer
├── admin/                  # Administrator interfaces
├── teacher/                # Teacher interfaces
├── student/                # Student interfaces
├── public/                 # Public-facing pages
├── assets/
│   ├── css/               # Stylesheets
│   └── js/                # JavaScript files
├── uploads/               # File uploads directory
├── database/
│   └── schema.sql         # Database schema & sample data
├── index.php              # Main login page
└── [other config files]
```

---

## Database Setup

1. The database `college_ms` will be created automatically when the schema is imported
2. Sample data includes:
   - 8 departments
   - 8 courses (BTech/MTech/MCA programs)
   - 11 subjects
   - 5 teachers
   - 5 students
   - 3 assignments
   - 16 timetable entries
   - 5 notices and 3 events

3. Default database credentials (from config.php):
   - Host: 127.0.0.1:3307
   - Database: college_ms
   - User: root
   - Password: (blank)

---

## Upload Directories

The following directories handle file uploads:
- `uploads/photos/` - Profile photos
- `uploads/assignments/` - Assignment files (from teachers)
- `uploads/submissions/` - Student submissions
- `uploads/materials/` - Study materials
- `uploads/notices/` - Notice attachments
- `uploads/documents/` - General documents

All directories are created automatically by the upload handler.

---

## Browser Requirements

- Modern browser (Chrome, Firefox, Safari, Edge)
- JavaScript enabled
- Cookies enabled
- Minimum resolution: 768px width (mobile-friendly)

---

## Troubleshooting

### Database Connection Failed
- Check if XAMPP MySQL is running on port 3307
- Update `DB_PORT` in `includes/config.php` if using different port
- Verify database credentials

### File Upload Issues
- Check `uploads/` directory permissions (should be writable)
- Verify file size doesn't exceed 10MB
- Allowed file types: PDF, DOC, DOCX, PPT, PPTX, ZIP

### Login Issues
- Verify credentials are correct
- Check if user role matches the login page (admin/teacher/student)
- Clear browser cookies and try again

---

## Security Notes

⚠️ For Development Only:
- Default credentials must be changed before production use
- The `error_reporting` is enabled in config.php for debugging
- HTTPS should be implemented for production
- Database password should be set in production

---

## Contact & Support

For issues or questions about the system:
1. Check the FIXES_SUMMARY.md for detailed changes
2. Review the database schema in database/schema.sql
3. Check individual page comments for specific functionality details

---

**Last Updated:** March 2, 2026  
**Version:** 1.0.0 (Production Ready)
