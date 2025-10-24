<?php
require_once __DIR__ . '/../vendor/autoload.php';
use App\DB;

$pdo = DB::getConnection();

// Create tables
$pdo->exec("PRAGMA foreign_keys = ON;
CREATE TABLE IF NOT EXISTS users (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  name TEXT,
  email TEXT UNIQUE,
  password TEXT,
  role TEXT DEFAULT 'user',
  credit REAL DEFAULT 0
);
CREATE TABLE IF NOT EXISTS firms (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  name TEXT NOT NULL
);
CREATE TABLE IF NOT EXISTS trips (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  firm_id INTEGER,
  from_city TEXT,
  to_city TEXT,
  date TEXT,
  time TEXT,
  price REAL,
  seats INTEGER,
  FOREIGN KEY(firm_id) REFERENCES firms(id) ON DELETE CASCADE
);
CREATE TABLE IF NOT EXISTS tickets (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  user_id INTEGER,
  trip_id INTEGER,
  seat_no INTEGER,
  price REAL,
  purchased_at TEXT,
  canceled_at TEXT DEFAULT NULL,
  FOREIGN KEY(user_id) REFERENCES users(id),
  FOREIGN KEY(trip_id) REFERENCES trips(id)
);
CREATE TABLE IF NOT EXISTS coupons (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  code TEXT UNIQUE,
  firm_id INTEGER DEFAULT NULL,
  discount_percent INTEGER,
  usage_limit INTEGER,
  used_count INTEGER DEFAULT 0,
  expires_at TEXT
);
");

// Seed admin
$stmt = $pdo->prepare('SELECT COUNT(*) as c FROM users');
$stmt->execute();
$row = $stmt->fetch(\PDO::FETCH_ASSOC);
if ($row['c'] == 0) {
    $pw = password_hash('admin123', PASSWORD_DEFAULT);
    $pdo->prepare('INSERT INTO users (name,email,password,role,credit) VALUES (?,?,?,?,?)')
        ->execute(['System Admin','admin@local',''. $pw,'admin',1000]);

    // sample firm
    $pdo->exec("INSERT INTO firms (name) VALUES ('Metro Turizm');");
    $firmId = $pdo->lastInsertId();

    // sample firm admin
    $pw2 = password_hash('firmadmin', PASSWORD_DEFAULT);
    $pdo->prepare('INSERT INTO users (name,email,password,role,credit) VALUES (?,?,?,?,?)')
        ->execute(['Firma Admin','firm@local',''. $pw2,'firm_admin',0]);

    // sample trips
    $pdo->prepare('INSERT INTO trips (firm_id,from_city,to_city,date,time,price,seats) VALUES (?,?,?,?,?,?,?)')
        ->execute([$firmId,'Ankara','Istanbul','2025-12-01','09:00',120.0,40]);
    $pdo->prepare('INSERT INTO trips (firm_id,from_city,to_city,date,time,price,seats) VALUES (?,?,?,?,?,?,?)')
        ->execute([$firmId,'Istanbul','Izmir','2025-12-02','14:30',150.0,40]);

    echo "Seeded initial data\n";
} else {
    echo "DB already has data, skipping seed.\n";
}

echo "Database initialized at: " . DB::getPath() . PHP_EOL;
