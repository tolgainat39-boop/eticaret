---
name: bug-fixing
description: "Laravel uygulamasında bilinen arıza, regresyon veya başarısız testin nedenini düzelt."
---

# Hata kaynağını düzelt

1. Beklenen ve görülen davranışı ilgili HTTP/test girişinde doğrula. İlk hatalı veri veya yanlış geçişi bul.
2. Mevcut iş kuralı sınırında gereken en küçük düzeltmeyi yap. Hatayı kapsayan testi çalıştır ve gerekli regresyonu ekle.
3. İlgisiz refactor, biçimlendirme ve bağımlılık güncellemesini değişiklik dışında tut.
