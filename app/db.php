<?php
function db(): PDO {
  static $p; if ($p) return $p;
  $c = cfg();
  $p = new PDO($c['db_dsn'], $c['db_user'], $c['db_pass'], [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC, PDO::ATTR_EMULATE_PREPARES => false]);
  $my = $p->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql';
  try { $p->query('SELECT 1 FROM settings LIMIT 1'); } catch (PDOException $e) { migrate($p, $my); }
  foreach (['plans' => ['free_months' => 'INT DEFAULT 0', 'hidden' => 'INT DEFAULT 0', 'art' => "VARCHAR(190) DEFAULT ''"],
    'posts' => ['html' => 'INT DEFAULT 0', 'draft' => 'INT DEFAULT 0', 'image' => "VARCHAR(190) DEFAULT ''", 'image_alt' => "VARCHAR(190) DEFAULT ''", 'source' => "VARCHAR(190) DEFAULT ''", 'source_url' => "VARCHAR(600) DEFAULT ''"]] as $t => $cs) // columns added after the first release
    try { $p->query('SELECT ' . implode(',', array_keys($cs)) . " FROM $t LIMIT 1"); }
    catch (PDOException $e) { foreach ($cs as $c => $d) try { $p->query("SELECT $c FROM $t LIMIT 1"); } catch (PDOException $e) { $p->exec("ALTER TABLE $t ADD COLUMN $c $d"); } }
  return $p;
}
function q(string $sql, array $a = []): PDOStatement { $s = db()->prepare($sql); $s->execute($a); return $s; }
function rows(string $sql, array $a = []): array { return q($sql, $a)->fetchAll(); }
function row(string $sql, array $a = []): ?array { return q($sql, $a)->fetch() ?: null; }
function ins(string $t, array $d): int {
  q("INSERT INTO $t (" . implode(',', array_keys($d)) . ') VALUES (' . implode(',', array_fill(0, count($d), '?')) . ')', array_values($d));
  return (int) db()->lastInsertId();
}
function migrate(PDO $p, bool $my): void {
  $id = $my ? 'INT AUTO_INCREMENT PRIMARY KEY' : 'INTEGER PRIMARY KEY AUTOINCREMENT';
  $v = 'VARCHAR(190)';
  foreach ([
    "settings (k $v PRIMARY KEY, v TEXT)",
    "admins (id $id, email $v UNIQUE, pass $v)",
    "throttle (id $id, k $v, at INT)",
    "users (id $id, name $v, email $v UNIQUE, phone $v, kyc INT DEFAULT 0, esign INT DEFAULT 0, created $v)",
    "otps (id $id, email $v, hash $v, expires INT, tries INT DEFAULT 0)",
    "leads (id $id, kind $v, name $v, phone $v, email $v, message TEXT, consent INT, status $v DEFAULT 'new', created $v)",
    "plans (id $id, slug $v UNIQUE, name $v, segment $v, grp $v, months INT, free_months INT DEFAULT 0, cap_min INT, cap_max INT, price INT, price_sample INT DEFAULT 1, featured INT DEFAULT 0, hidden INT DEFAULT 0, art $v DEFAULT '', tagline TEXT, features TEXT, types TEXT, ideal TEXT, ord INT)",
    "orders (id $id, user_id INT, plan_id INT, plan_name $v, months INT, base INT, gst INT, total INT, family_fees INT DEFAULT 0, status $v, gateway_order $v, gateway_payment $v, invoice_no $v, created $v, paid_at $v, start_date $v, end_date $v)",
    "calls (id $id, segment $v, style $v, instrument $v, side $v, entry $v, stop_loss $v, target1 $v, target2 $v, reason TEXT, follow_up TEXT, status $v DEFAULT 'open', is_public INT DEFAULT 0, created $v)",
    "posts (id $id, slug $v UNIQUE, type $v, title $v, summary TEXT, body TEXT, tags $v, is_sample INT DEFAULT 0, created $v, html INT DEFAULT 0, draft INT DEFAULT 0, image $v DEFAULT '', image_alt $v DEFAULT '', source $v DEFAULT '', source_url VARCHAR(600) DEFAULT '')",
    "events (id $id, kind $v, company $v, event_date $v, detail TEXT, is_sample INT DEFAULT 0)",
    "sharks (id $id, investor $v, company $v, stake $v, quarter $v, is_sample INT DEFAULT 0)",
    "team (id $id, name $v, role $v, nism $v, bio TEXT)",
    "complaints (id $id, month_label $v, carried INT, received INT, resolved INT, pending INT)",
  ] as $t) $p->exec("CREATE TABLE $t" . ($my ? ' DEFAULT CHARSET=utf8mb4' : ''));
  $GLOBALS['__seed'] = $p; require __DIR__ . '/seed.php';
}
