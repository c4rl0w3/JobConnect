# 5. Troubleshooting, Diagnostics, and Error Codes

## 5.1 Common Error Codes and Resolutions

“Message” in the Error Code column means that the system shows text without a numbered code.

Table 8. Common error codes and resolutions

| **Error Code** | **Symptom**                                                                 | **Root Cause**                                  | **Resolution Steps**                                |
|----------------|-----------------------------------------------------------------------------|-------------------------------------------------|-----------------------------------------------------|
| HTTP 400       | Invalid or expired form.                                                    | The form or session expired                     | Go back, reload, and try again.                     |
| HTTP 403       | Setup already done.                                                         | An account already exists                       | Delete setup.php and log in.                        |
| HTTP 500       | We are having trouble connecting right now.                                 | Database connection failed                      | Check the MySQL details in config/db.php.           |
| Message        | Incorrect username or password.                                             | Wrong login details                             | Check the spelling and Caps Lock.                   |
| Message        | Too many failed attempts.                                                   | Five failed logins                              | Wait 15 minutes.                                    |
| Message        | That job seeker is no longer on Standby or the job is no longer open.       | The record changed                              | Reload Matching and select again.                   |
| Message        | This job seeker was already endorsed to that job.                           | Repeated pairing                                | Choose another job.                                 |
| Message        | That job does not list this disability type.                                | Confirmation box not ticked                     | Confirm with the company, then tick the box.        |
| Message        | Could not load jobs.                                                        | Session ended or network problem                | Reload the page and log in again.                   |
| Message        | Google Maps could not load, so you can type the address instead.            | Maps key missing, restricted, or over quota     | Check the key in config/db.php and Google Cloud.    |
| Message        | We couldn’t find a record for that name.                                    | Name not found                                  | Check the spelling or visit the PDAO.               |
| Message        | Too many searches.                                                          | 10 searches in 10 minutes                       | Wait a few minutes.                                 |
| Message        | Fill every field. Password must be at least 10 characters.                  | A setup field is empty or the password is short | Complete every field and use 10 or more characters. |
| Message        | Please fill in name, birthdate, disability type and preferred job category. | A required job seeker field is empty            | Complete the fields marked \* and save again.       |
| Message        | Title, company and category are required.                                   | A required job field is empty                   | Complete the three fields and save again.           |
| Message        | Could not search. Reload the page and log in again if needed.               | Session ended or network problem                | Reload the page and log in again.                   |

## 5.2 Log File Locations

InfinityFree free hosting does not keep PHP or web server error logs.

- **Application Access Logs:** not available on the free plan.

- **Core Error Logs:** not available. To see an error, set **Display Errors** to On under **Alter PHP Config**, reload, then turn it off again.

- **Database Transaction Logs:** not provided to the user. The Dashboard activity list is stored in the activity_log table.

## 5.3 Frequently Asked Questions

Table 9. Frequently asked questions

| **Question**                                         | **Answer**                                                                                                                       |
|------------------------------------------------------|----------------------------------------------------------------------------------------------------------------------------------|
| Does the system hire or endorse automatically?       | No. Staff click Endorse, and the company decides whether to hire.                                                                |
| Why is a job seeker missing from Pending match?      | The person is not on Standby, no open job accepts the disability type, the score is below 50%, or the pair was already endorsed. |
| Can a person have two endorsements at the same time? | No. Only Standby job seekers can be endorsed.                                                                                    |
| Why is there no distance on a match?                 | A map pin is missing on the job seeker or the job. Edit the record and set the pin.                                              |
| Can I delete a record?                               | The screens have no delete function. Ask the technical administrator.                                                            |
| Why do I see the Dashboard and not the Home page?    | JobConnect opens the Dashboard for logged-in staff. Log out to see the public Home page.                                         |
| A staff member forgot the password. What now?        | The technical administrator sets a new password hash (see Section 4.1).                                                          |

