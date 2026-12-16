# 1. System Architecture and Overview

JobConnect is a web-based job matching and endorsement system for the Persons with Disabilities Affairs Office (PDAO) of Pagadian City. PDAO staff record Persons with Disabilities (PWDs) who need work and the job openings of local companies. The system scores how well each person fits each job. Staff then endorse a qualified PWD to the company, and the company decides whether to hire.

## 1.1 High-Level Architecture

JobConnect uses a three-tier web architecture.

- **Presentation Layer:** Web pages built with HTML, CSS, and JavaScript. They work on computers and phones and have light and dark modes.

- **Application Layer:** PHP scripts that handle login, forms, fit scoring, endorsements, and the printable letter.

- **Data Persistence Layer:** A MySQL or MariaDB database (Oracle Corporation, n.d.). The PWD ID number, phone number, home address, and home map pin are encrypted with AES-256-GCM.

- **External Service:** Google Maps provides address suggestions, map pins, and route previews.

Figure 1 shows the overall workflow.

<img src="img/media/image3.png" title="Figure 1. JobConnect overall system workflow" style="width:4.93421in;height:6.25in" alt="JobConnect overall system workflow" />

Figure 1. JobConnect overall system workflow

## 1.2 System Prerequisites

Table 2. Hardware and software prerequisites

| **Requirement Category** | **Minimum Specification**                                       | **Recommended Specification**                                  |
|--------------------------|-----------------------------------------------------------------|----------------------------------------------------------------|
| Operating System         | Client: Windows 10, Android, or iOS                             | Client: latest OS version                                      |
| CPU Resources            | Client: dual-core processor                                     | Client: quad-core processor                                    |
| Memory (RAM)             | Client: 2 GB                                                    | Client: 4 GB or more                                           |
| Storage Space            | Server: within the 5 GB of the InfinityFree free plan           | Database backups on a separate office computer                 |
| Browser                  | Browser with JavaScript and cookies turned on                   | Latest Chrome, Edge, Firefox, or Safari                        |
| Server                   | InfinityFree hosting with PHP 8.0 or later and MySQL or MariaDB | PHP 8.4 and MariaDB 11.8 (the tested InfinityFree environment) |
| Network                  | Internet connection                                             | Stable broadband                                               |

## 1.3 User Roles and Permissions

Table 3. Role-based permissions

| **Function**                        | **PDAO Staff**                                     | **PWD / Public** |
|-------------------------------------|----------------------------------------------------|------------------|
| Check an endorsement status by name | Yes (from the public Home page, after you log out) | Yes              |
| Add, search, and edit job seekers   | Yes                                                | No               |
| Add, edit, close, and reopen jobs   | Yes                                                | No               |
| Endorse a job seeker to a company   | Yes                                                | No               |
| Print the endorsement letter        | Yes                                                | No               |
| Record Hired or Not hired           | Yes                                                | No               |

PWDs and companies do not have accounts.

## 1.4 Audience Analysis and Scope

JobConnect serves three groups. This manual writes each task for the group that performs it. The system covers the operation and maintenance phases of the software development life cycle.

Table 4. Intended users and their needs

| **User group**          | **Who they are**                                                              | **Technical skill**                                                   | **Main tasks**                                            | **Read**         |
|-------------------------|-------------------------------------------------------------------------------|-----------------------------------------------------------------------|-----------------------------------------------------------|------------------|
| PDAO staff              | Office personnel who register PWDs and jobs and who endorse PWDs to companies | Basic computer and web skills. No programming.                        | Register, match, endorse, print letters, record decisions | Chapter 3        |
| PWD job seeker          | A person with a disability registered with the PDAO                           | Can use a web browser on a phone or computer. May ask staff for help. | Check endorsement status                                  | Section 3.3.9    |
| Technical administrator | IT personnel who deploy and maintain the system                               | Knows PHP hosting, phpMyAdmin, and databases.                         | Install, back up, update, manage accounts                 | Chapters 2, 4, 5 |

**In scope:** job seeker records, job openings, fit scoring, endorsement letters, company decisions, and the public status check.

**Out of scope:** company accounts, PWD accounts, online job applications, automatic hiring, and payroll.

