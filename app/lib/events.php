<?php
// Sitedeki etkinliklerin tek kaynağı: Google Takvim'den gelenler + yönetim panelinden elle eklenenler
// + app/vitrin.json'daki kodla yönetilen öne çıkan etkinlikler.
// Google Takvim bağlıysa data/events.json içindeki "ornek": true kayıtları gizlenir.
// vitrin.json'daki "gizle" listesindeki id'ler hiçbir kaynaktan gösterilmez.
final class Events {
  static function vitrin(): array {
    static $v = null;
    if ($v !== null) return $v;
    $j = is_file(APP_DIR . '/vitrin.json') ? json_decode((string)file_get_contents(APP_DIR . '/vitrin.json'), true) : null;
    return $v = ['gizle' => (array)($j['gizle'] ?? []), 'etkinlikler' => array_values(array_filter((array)($j['etkinlikler'] ?? []), 'is_array'))];
  }
  static function all(): array {
    $conf = Calendar::configured();
    $vit = self::vitrin();
    $manual = array_values(array_filter(Store::read('events', []), fn($e) => !(!empty($e['ornek']) && $conf)));
    $list = array_merge($manual, Calendar::events(), $vit['etkinlikler']);
    $list = array_values(array_filter($list, fn($e) => !in_array($e['id'] ?? '', $vit['gizle'], true)));
    usort($list, fn($a, $b) => strtotime($a['start']) <=> strtotime($b['start']));
    return $list;
  }
  static function find(string $id): ?array { foreach (self::all() as $e) if ($e['id'] === $id) return $e; return null; }
  // Etkinlik "gorunurBitis" (yoksa başlangıç) anına kadar listede kalır
  static function upcoming(): array { $now = time(); return array_values(array_filter(self::all(), fn($e) => strtotime($e['gorunurBitis'] ?? $e['start']) > $now)); }
  // Ana sayfa bandı ve üst şerit için en yakın öne çıkan etkinlik
  static function featured(): ?array { foreach (self::upcoming() as $e) if (!empty($e['featured'])) return $e; return null; }
}
