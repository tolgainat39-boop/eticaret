# Hedefli keşif

- Şartname bölümünü, örneğin `sed -n '/^## 03\./,/^## 04\./p' E-Ticaret-Ana-Proje-Sartnamesi.md` ile oku.
- Alan sembolü için `bash .agents/skills/context-manager/scripts/find-symbol.sh StoreSettings app routes tests` kullan. Yolu daralt ve eşleşen fonksiyonu satır aralığıyla aç.
- Rota için bağımlılıklar kuruluysa `php artisan route:list --name=admin.settings` çalıştır. Paket rotası ilgili davranışı gerçekten yönetiyorsa yalnız o paketin ilgili sınıfına bak.
- Bir değişikliğin geldiği revizyonu incelerken `git log -3 -- yol` veya `git diff -- yol` kullan.
