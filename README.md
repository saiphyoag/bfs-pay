# BFS Pay – Banking and Financial System

A responsive web banking application built with **PHP** and **MySQL**, designed from the UML diagrams of the
Software Engineering final project (use case, class, activity, sequence, component and deployment diagrams).
The customer interface follows the look of mobile wallet apps such as KBZPay and works on phones, tablets and desktops.
A separate **admin console** lets the bank owner manage customers, transactions, loans and settings.

---

## 1. Features

**Customer app (phone: bottom tabs, desktop: top navigation)**
- Register (name, phone, email, address, username, password, 6-digit PIN) – a Savings account is opened automatically
- Log in with username **or** phone number
- Dashboard: total balance (hide/show), quick actions, recent activity, loan installment reminder
- Cash In / Cash Out (cash out needs PIN)
- Transfer to another user: receiver account number, live name check, recent recipients, quick amounts, note, review screen, PIN confirmation
- Receive: personal QR code (optional amount and note), copy / save / share account number; QR scan on the transfer page
- Receipt for every transaction: transaction ID, type, from, to, date and time, note, status (printable)
- History with filters (type, date range, transaction ID), money in / out totals
- Multiple bank accounts (Savings, Current, Fixed), close accounts with zero balance
- Loans: apply with live monthly-installment calculator, track progress, repay installments with PIN
- Profile: edit information, change password, change PIN
- Can be added to a phone home screen (web app manifest and icons)

**Admin console (sidebar on desktop, ☰ menu on phones)**
- Dashboard: customers, deposits held, volume today, loans waiting, outstanding principal, overdue installments
- Customers: search, edit, suspend, reset password, freeze / close accounts, delete (only if no history)
- Transactions: filter everything, teller desk for over-the-counter cash in / cash out
- Loans: review queue, risk check, approve (with final rate) or reject (with remark), disburse, repayment schedule
- Settings: loan products and interest rates, daily transfer limit, audit log

---

## 2. Technology

| Part | Technology |
|------|------------|
| Back end | PHP 7.4+ (PDO, sessions, `password_hash`) |
| Database | MySQL / MariaDB (InnoDB, foreign keys, transactions) |
| Front end | HTML5, CSS3 (responsive, no framework), vanilla JavaScript |
| QR codes | qrcode-generator 2.0.4 (bundled in `assets/qrcode.js`) |
| Server | Apache (XAMPP) or PHP built-in server |

Full list: see `requirements.txt`.

---

## 3. Installation (Windows + XAMPP – recommended)

### Step 1 – Install XAMPP
Download XAMPP 8.x from https://www.apachefriends.org and install it (default folder `C:\xampp`).

### Step 2 – Copy the project
Copy the whole `bfs` folder to:

```
C:\xampp\htdocs\bfs
```

### Step 3 – Start the servers
Open **XAMPP Control Panel** and click **Start** next to **Apache** and **MySQL**.

### Step 4 – Create the database
Choose **one** of these ways. **Warning:** `database.sql` drops and recreates all BFS tables, so importing it again erases all data.

**A) phpMyAdmin (easy)**
1. Open http://localhost/phpmyadmin
2. Click **Import** → **Choose file** → select `C:\xampp\htdocs\bfs\database.sql` → **Import**
3. A database called `bfs_db` with 8 tables appears.

**B) Command line**
```bat
C:\xampp\mysql\bin\mysql.exe -u root < C:\xampp\htdocs\bfs\database.sql
```

### Step 5 – Check the database settings
Open `db.php`. The defaults match a fresh XAMPP install, so normally you change nothing:

```php
$DB = ['host' => '127.0.0.1', 'name' => 'bfs_db', 'user' => 'root', 'pass' => ''];
```

If your MySQL `root` user has a password, put it in `'pass'`.

### Step 6 – Open the application
```
http://localhost/bfs/
```

### Linux (Ubuntu / Debian)
```bash
sudo apt update
sudo apt install apache2 mariadb-server php php-mysql php-mbstring libapache2-mod-php
sudo cp -r bfs /var/www/html/bfs
sudo mysql < /var/www/html/bfs/database.sql
# The app connects as root with an empty password by default. Create a dedicated user instead:
sudo mysql -e "CREATE USER 'bfs'@'localhost' IDENTIFIED BY 'ChangeMe123'; GRANT ALL ON bfs_db.* TO 'bfs'@'localhost';"
# then edit /var/www/html/bfs/db.php  ->  'user' => 'bfs', 'pass' => 'ChangeMe123'
```
Open http://localhost/bfs/

### Quick test without Apache (any OS with PHP installed)
Start MySQL, import `database.sql`, then from the folder that contains `bfs`:
```bash
php -S localhost:8000 -t bfs
```
Open http://localhost:8000/

---

## 4. First login

| Role | Username | Password |
|------|----------|----------|
| Admin (bank owner) | `admin` | `Admin@123` |
| Customer | register at `/register.php` | your own password + 6-digit PIN |

The admin account is created automatically the first time the login page opens.
Admin and customers use the same login page; the system sends each person to the right place.

**Change the admin password before real use.** Generate a hash, then update it in phpMyAdmin:
```bash
php -r "echo password_hash('YourNewPassword', PASSWORD_DEFAULT);"
```
```sql
UPDATE customer SET password = 'PASTE_THE_HASH_HERE' WHERE username = 'admin';
```

### Try it in 5 minutes
1. Register two customers, e.g. `user1` and `user2` (remember each PIN).
2. Log in as `user1` → **Cash In** 1,000,000 Ks.
3. Log in as `user2` (other browser or private window) → **Receive** shows the account number and QR.
4. As `user1` → **Transfer** → type that account number (the name appears) → amount → note → **Continue** → enter PIN.
5. Both users see the transaction in **History**; open it for the receipt.
6. As `user1` → **Loans → Apply**. Log in as `admin` → **Loans** → **Approve** → **Disburse**.
7. As `user1` open the loan and pay the first installment with the PIN.

---

## 5. Using it on a phone

1. Phone and PC on the same Wi-Fi, Apache and MySQL running.
2. On the PC run `ipconfig` and note the IPv4 address (example `192.168.1.5`).
3. On the phone open `http://192.168.1.5/bfs/` (allow Apache in Windows Firewall if it does not load).
4. Browser menu → **Add to Home screen** for an app-like icon.

Camera features (QR **Scan**) and full app installation require **HTTPS** or `localhost`; everything else works over plain HTTP.

---

## 6. Project structure

```
bfs/
├── index.php            Login (also creates the default admin on first run)
├── register.php         Customer registration (+ first Savings account)
├── logout.php
├── config.php           Session, helpers, money-transfer core, page layouts
├── db.php               Database connection (edit your MySQL settings here)
├── database.sql         Database schema + default loan products and settings
├── manifest.json        Web app manifest (home-screen install)
├── dashboard.php        Customer home
├── cash.php             Cash in / cash out
├── transfer.php         Transfer between users (review + PIN)
├── lookup.php           Receiver-name check used by the transfer page
├── receive.php          Receive money with QR code
├── receipt.php          Transaction receipt
├── history.php          Transaction history and filters
├── accounts.php         Bank accounts
├── loans.php            Loan list + application form
├── loan.php             Loan details, schedule and repayment
├── profile.php          Profile, password, PIN
├── admin/
│   ├── index.php        Admin dashboard
│   ├── customers.php    Customer management
│   ├── transactions.php All transactions + teller desk
│   ├── loans.php        Loan review, approval, disbursement
│   ├── settings.php     Loan products, limits, audit log
│   └── txtable.php      Shared transaction table
└── assets/
    ├── style.css        Responsive styles (phone, tablet, desktop, admin)
    ├── qrcode.js        QR code generator (MIT)
    └── icon-192.png, icon-512.png
```

**Database tables:** `customer`, `account`, `txn`, `loan_product`, `loan`, `loan_schedule`, `setting`, `audit_log`.

---

## 7. How the main processes work

**Money transfer** (`moveMoney()` in `config.php`): inside one database transaction the system locks both accounts, checks that
they are active, that the balance is enough and that the daily limit is not exceeded, updates both balances and writes a
`txn` row with a unique ID such as `TX261204123456AB`. If anything fails, everything is rolled back.

**Loan process**
1. **Apply** – customer chooses a product, amount, term, income, purpose and the account to receive the money.
2. **Review** – admin sees the installment-to-income ratio, open loans and overdue installments.
3. **Approve / Reject** – approve with the final interest rate, or reject with a required remark.
4. **Disburse** – the amount is credited to the account and the monthly repayment schedule is created
   (reducing-balance installments).
5. **Repay** – the customer pays each installment with the PIN; after the last one the loan becomes *paid*.

---

## 8. Security notes (student project)

- Passwords and PINs are stored as hashes (`password_hash`); SQL uses prepared statements; forms use CSRF tokens; output is escaped.
- Change the default admin password and use a dedicated MySQL user with a password before showing the system to anyone.
- Use HTTPS if you ever publish it online.
- Not included: late-payment penalties, login lockout after failed attempts, e-mail / SMS notifications, Burmese language.

---

## 9. Troubleshooting

| Problem | Fix |
|---------|-----|
| "Database connection failed" | Start MySQL in XAMPP, check `db.php`, make sure `database.sql` was imported |
| Blank page or HTTP 500 | Check `C:\xampp\apache\logs\error.log`; make sure PHP extensions `pdo_mysql` and `mbstring` are enabled in `php.ini` |
| Username or password wrong | Customers must register first. Importing `database.sql` again deletes all users. Admin: `admin` / `Admin@123` |
| Registration says "already registered" | The username, phone or email is already used |
| Page looks unstyled | Open `http://localhost/bfs/` (folder name must match) and press Ctrl+F5 |
| Phone cannot open the site | Same Wi-Fi, use the PC's IPv4 address, allow Apache in the firewall |
| QR Scan does nothing | Needs Chrome/Edge and HTTPS or `localhost`; type the account number instead |

---

## 10. Credits

Software Engineering final project – Informatics.
QR codes: [qrcode-generator](https://github.com/kazuhikoarase/qrcode-generator) by Kazuhiko Arase (MIT license).
