# Appendix A: Database Tables

Table 12. Database tables

| **Table**    | **Stores**     | **Main columns**                                                                                                                                                                                                         |
|--------------|----------------|--------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------|
| users        | Staff accounts | id, full_name, username, password_hash, created_at                                                                                                                                                                       |
| jobseekers   | PWD records    | id, first_name, middle_name, last_name, birthdate, sex, disability_type, pwd_id_no, phone, address, geo, education, skills, certifications, preferred_category, notes, status, status_changed_at, created_by, created_at |
| jobs         | Job openings   | title, company, category, location, latitude, longitude, description, requirements, required_skills, required_certifications, accepted_disabilities, vacancies, status, created_by, created_at                           |
| matches      | Endorsements   | id, jobseeker_id, job_id, status, remarks, matched_by, score, note, matched_at, resolved_at                                                                                                                              |
| activity_log | Recent actions | user_id, icon, message, created_at                                                                                                                                                                                       |

The script **jobconnect_schema.sql** creates these tables. Import it in phpMyAdmin (Section 2.2). Export the live database again after any schema change so that the script stays current. The **disability_type** column accepts visual, hearing, speech, physical, intellectual, psychosocial, learning, chronic_illness, and multiple. The status columns accept standby, pending, and success for job seekers; open, closed, and filled for jobs; and pending, success, and declined for matches.

