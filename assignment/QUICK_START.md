# Quick Start Guide - How to Run the Website

## Step-by-Step Instructions

### 1. Start XAMPP Server

1. Open **XAMPP Control Panel**
2. Start **Apache** (click "Start" button)
3. Start **MySQL** (click "Start" button)
   - Both should show green "Running" status

### 2. Setup Database

1. Open your browser
2. Go to: `http://localhost/phpmyadmin`
3. Click on **"Import"** tab
4. Click **"Choose File"** and select `database.sql` from your project folder
5. Click **"Go"** button at the bottom
6. Wait for "Import has been successfully finished" message

### 3. Setup Passwords

1. In your browser, go to: `http://localhost/assignment/setup.php`
2. You should see "Setup completed successfully!" message

### 4. Access the Website

1. Open your browser
2. Go to: `http://localhost/assignment/public/login.php`
3. Login with:
   - **Username:** `admin`
   - **Password:** `admin123`

## Important URLs

- **Login Page:** `http://localhost/assignment/public/login.php`
- **Home/Listings:** `http://localhost/assignment/public/index.php`
- **Search:** `http://localhost/assignment/public/search.php`

## Working with Sublime Text

1. **Open the project folder in Sublime Text:**
   - File → Open Folder → Select `C:\xampp\htdocs\assignment`

2. **Edit files:**
   - All PHP files are in the `public/` folder
   - CSS is in `assets/css/style.css`
   - JavaScript is in `assets/js/main.js`

3. **View changes:**
   - Save your file in Sublime Text
   - Refresh your browser (F5) to see changes
   - **No need to restart Apache** for most changes

## Troubleshooting

### If you see "Connection failed" error:
- Make sure MySQL is running in XAMPP
- Check `config/db.php` - make sure database name is `real_estate_db`

### If you see "404 Not Found":
- Make sure Apache is running
- Check the URL: should be `http://localhost/assignment/public/login.php`
- Make sure your files are in `C:\xampp\htdocs\assignment\`

### If login doesn't work:
- Make sure you ran `setup.php` first
- Try: `http://localhost/assignment/setup.php` again

## File Structure Reminder

```
assignment/
├── public/          ← Main website files (PHP)
├── config/          ← Database config
├── includes/        ← Header, footer, functions
├── assets/          ← CSS and JavaScript
└── database.sql     ← Database file to import
```

## Notes

- **You cannot open PHP files directly** by double-clicking them
- **You must access them through:** `http://localhost/assignment/public/...`
- **Sublime Text is for editing**, not running the website
- **XAMPP provides the web server** to run PHP files
