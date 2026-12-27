# Ödeme kabul testleri

- Sağlayıcı SDK'sının doğrulama sözleşmesine uymayan bildirimin ödeme veya iade kaydını değiştirmediğini doğrula.
- Aynı sağlayıcı olayı iki kez ulaştığında ödeme, stok ve sipariş güncellemelerinin birer kez gerçekleştiğini doğrula.
- Geçerli bir bildirimin farklı para birimi, tutar veya siparişle eşleşmediğinde reddedildiğini doğrula.
- İadeyi kalan tahsil edilmiş tutarla sınırla. Geçmiş talimat ve tahsilatı koru.
- Havale düzenlemede izin, ek doğrulama, güncel talimatın yayınlanması ve maskeli geçmişi ayrı kontrol et.
