---
name: git-workflow
description: "Git dalı, commit, PR, diff ve GitHub teslim geçmişini mevcut kullanıcı değişikliklerini koruyarak yönet."
---

# Dal ve teslim geçmişini yönet

1. git status, ilgili dal ve taban revizyonunu kontrol et. Depo için anlamlı, birbirinden bağımsız commit oluştur.
2. Staged diff ve CI sonucunu incele. .env, gerçek veri, yedek ve üretilmiş artefaktların commit dışında kaldığını doğrula.
3. GitHub değişikliğini yetkili dala gönder. PR açıldığında kapsam, test, migration etkisi ve bekleyen doğrulamaları bildir.
