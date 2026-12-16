# 2. Installation and Configuration Guide

This chapter is for the person who deploys JobConnect on InfinityFree (InfinityFree, n.d.). PDAO staff who only use the system can go to Chapter 3.

## 2.1 Pre-Installation Checklist

- An InfinityFree hosting account with a domain or free subdomain.

- An SSL certificate, so the address starts with https. Free subdomains receive a managed certificate. Custom domains need manual setup and renewal.

- The JobConnect system files.

- A Google Maps API key with the Maps JavaScript, Places, and Maps Embed APIs enabled (Google, n.d.).

- A private copy of the encryption keys, if the database already has records.

## 2.2 Step-by-Step Deployment Instructions

1.  In the InfinityFree control panel, open **MySQL Databases** and create a database.

2.  Note the host name, username, password, and database name.

3.  Open **phpMyAdmin**, select the new database, click **Import**, and choose **jobconnect_schema.sql**. Appendix A lists the tables.

4.  Upload the system files into the **htdocs** folder with File Manager or FTP.

5.  Edit **config/db.php**. Enter the database details, **BASE_URL**, and **GOOGLE_MAPS_API_KEY**.

6.  For a new installation, create two keys for **config/encryption.php**: ENCRYPTION_KEY_BASE64 and HASH_KEY_BASE64. Run the command below twice on a computer that has PHP (The PHP Group, n.d.).

php -r "echo base64_encode(random_bytes(32));"

**Warning:** If the database already has records, keep the existing keys. A new key cannot read old encrypted data.

In Google Cloud Console, restrict the API key to the domain of the website.

### Creating the first account

The setup page creates the first PDAO account (Figure 2). It works only while no account exists.

<img src="img/media/image4.png" title="Figure 2. Creating the first PDAO account" style="width:5in;height:3.125in" alt="Creating the first PDAO account" />

Figure 2. Creating the first PDAO account

1.  Open **setup.php** in the browser.

2.  Enter the **Full name** (1) and **Username** (2).

3.  Enter a **Password** (3) of at least 10 characters.

4.  Click **Create account** (4).

5.  Delete **setup.php** from the server.

### Updating an existing database

An older database needs new columns for matching. After you log in, JobConnect opens **migrate.php** automatically when columns are missing. Back up the database first. The page adds the columns and does not delete records. Then delete **migrate.php** from the server.

## 2.3 Post-Installation Verification

- The Home page opens without an error message.

- The address starts with https and shows no certificate warning.

- You can log in and open the Dashboard.

- The Add job form shows address suggestions and a map.

