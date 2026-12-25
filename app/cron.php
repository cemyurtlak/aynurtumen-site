<?php
// İsteğe bağlı zamanlanmış görev (Hostinger > Gelişmiş > Cron İşleri; Instagram paylaşımı dakikasında olsun diye 5 dakikada bir önerilir):
//   /usr/bin/php /home/KULLANICI/domains/aynurtumen.com.tr/public_html/app/cron.php
// Kurulmasa da site çalışır: takvim ve çeviriler ziyaretçi geldikçe arka planda yenilenir.

if (empty($_SERVER['HTTP_HOST'])) { $_SERVER['HTTP_HOST'] = 'www.aynurtumen.com.tr'; $_SERVER['HTTPS'] = 'on'; }
require __DIR__ . '/bootstrap.php';
Calendar::refresh();
Translate::syncNow();
Translate::flush();
print_r(YaziCeviri::run(40)['progress'] ?? []);
Asistan::tick(true);
Uye::tick(true);
if (IgOto::on()) { echo 'instagram: ' . json_encode(IgOto::tara(), JSON_UNESCAPED_UNICODE) . "\n"; if (IgOto::dmOn()) echo 'dm: ' . json_encode(IgOto::dmTara(), JSON_UNESCAPED_UNICODE) . "\n"; }
if (IgYayin::on()) echo 'yayin: ' . json_encode(IgYayin::tara(), JSON_UNESCAPED_UNICODE) . "\n";
echo "tamam\n";
