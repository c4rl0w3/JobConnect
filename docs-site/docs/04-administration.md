# 4. Administration and User Management

## 4.1 Managing User Accounts and Roles

JobConnect has one login role, PDAO staff. All accounts have the same access. The setup page creates the first account only. The system has no User Management screen and no password change screen, so the technical administrator manages later accounts in the **users** table. The system stores passwords only as PHP password hashes.

Process: Adding an account or resetting a password

1.  On a computer that has PHP, run: php -r "echo password_hash('ChooseAStrongPassword', PASSWORD_DEFAULT);"

2.  Copy the text that the command prints.

3.  In phpMyAdmin, open the **users** table.

4.  To add an account, click **Insert**. Enter the **full_name** and **username**, paste the text into **password_hash**, leave **id** empty, and click **Go**.

5.  To reset a password, click **Edit** on the user row, paste the new text into **password_hash**, and click **Go**.

6.  Give the username and password to the staff member in private. Ask the person to keep the password secret.

## 4.2 Routine Maintenance Tasks

Table 7. Routine maintenance tasks

| **Task Description**           | **Frequency**   | **Execution Command / Method**                                                   |
|--------------------------------|-----------------|----------------------------------------------------------------------------------|
| Database Vacuum & Optimization | Monthly         | In phpMyAdmin, select all tables, then choose Optimize table.                    |
| Log Rotation and Archival      | Not applicable  | InfinityFree free hosting keeps no PHP or web server error logs.                 |
| SSL/TLS Certificate Audit      | Monthly         | Check the expiry date in the browser. Renew custom domain certificates.          |
| Database and Key Backup        | Weekly          | Export the database in phpMyAdmin. Keep a private copy of config/encryption.php. |
| Google Maps key check          | Monthly         | Check usage and domain restrictions in Google Cloud Console.                     |
| Remove one-time files          | After first use | Delete setup.php and migrate.php from the server.                                |

## 4.3 Security and Data Privacy

- **Encryption:** PWD ID number, phone number, home address, and home pin are encrypted. Names and disability types are not.

- **Login protection:** Passwords are hashed. Five failed attempts cause a 15-minute wait.

- **Public lookup:** Shows a masked name and allows 10 searches in 10 minutes.

- **Endorsement letter:** Share disability details only with the consent of the PWD.

- **Maps:** Addresses and pins used in map features are sent to Google.

- **Forms and sessions:** Every form carries a security token. An expired form shows HTTP 400. Log out ends the session. Password hashing and form tokens follow common web-security practice (OWASP Foundation, n.d.).

## 4.4 Maintenance and Update Protocol

Follow these steps each time the system or this manual changes.

1.  Tell the PDAO staff about the update and pick a quiet time.

2.  Export the database in phpMyAdmin and copy **config/encryption.php**.

3.  Upload the changed files to **htdocs**. Keep your existing **config/db.php** and **config/encryption.php**.

4.  Log in. If JobConnect opens **migrate.php**, let the page finish, then delete **migrate.php**.

5.  Run the checks in Section 2.3.

6.  Update the screenshots and steps in this manual for every screen that changed.

7.  Add a row to the revision history in Appendix D, and raise the version number.

Keep the manual and the system files in one Git repository. Make each manual change on its own branch, commit it with a clear message, and merge it after a peer review.

