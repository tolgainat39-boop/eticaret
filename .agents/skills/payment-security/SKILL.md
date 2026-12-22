---
name: payment-security
description: "Ödeme adaptörü, webhook, havale ayarı, yeniden ödeme ve iade güvenlik kontrollerini geliştir."
---

# Ödeme uçlarını güvenli tut

1. Kart için sağlayıcının onaylı akışını kullan. Kart verisini depolama ve loglara dahil etme.
2. Doğrulanmış gönderici, olay kimliği, sipariş, tutar ve para birimi kontrolünden sonra işlem durumunu güncelle.
3. Havale hesabı değişikliklerini ek doğrulama ve maskeli kayıtla sınırla. Mevcut talimat ve finans geçmişini koru.
4. İmza reddi, olay tekrarı ve eşzamanlı ödeme durumlarını [ödeme testlerine](references/payment-tests.md) göre doğrula.
