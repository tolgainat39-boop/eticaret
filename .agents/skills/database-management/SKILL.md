---
name: database-management
description: "MySQL/MariaDB şema, migration, indeks, kısıt, transaction veya sorgu bakımı yap."
---

# Şema ve migration yönetimi

1. İlgili tablo migration zincirini ve yazan akışları hedefle. İş kuralını uygun foreign key, unique kısıt ve indeksle destekle.
2. Eski kayıtları, backfill sırasını, kilit süresini ve rollback etkisini belgele. Yıkıcı değişiklik için AGENTS.md kuralını uygula.
3. Kilitleme ve eşzamanlılık iddiasını gerçek MySQL/MariaDB üzerinde bağımsız bağlantılarla doğrula.
