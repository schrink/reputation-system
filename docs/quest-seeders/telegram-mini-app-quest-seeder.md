# Telegram Mini App Integration Quest Seeder

Ovaj seeder kreira "Telegram Mini App Integration" quest koji omogućava korisnicima da povežu svoje Telegram naloge sa Rep System-om i konvertuju TG Mini App points u Rep System points.

## 🎯 Quest Opis

Quest se sastoji od dva stepa:

1. **Connect Telegram Account** - Korisnik se loguje sa Telegram nalogom
2. **Convert TG Points** - Konvertuje TG points u Rep System points po formuli: `points = 5000*(1-exp(-tgpoints/25000))`

## 🚀 Pokretanje Seedera

### Opcija 1: Direktno pokretanje seedera
```bash
docker exec apex-faucet-laravel.test-1 php artisan db:seed --class=TelegramMiniAppQuestSeeder
```

### Opcija 2: Korišćenje Artisan komande
```bash
docker exec apex-faucet-laravel.test-1 php artisan quest:seed-telegram
```

### Opcija 3: Kroz DatabaseSeeder
```bash
docker exec apex-faucet-laravel.test-1 php artisan db:seed
```

## 📋 Quest Detalji

- **Quest Type**: Social (ID: 1)
- **Activity**: Social Media (ID: 2) - 100 base points
- **Badge**: "TG Points Converter"
- **Status**: Published (odmah dostupan korisnicima)
- **Labels**: telegram, social, integration, points, conversion

## 🔧 Tehnički Detalji

### Kreirani Komponenti:
- `TelegramApiService` - Servis za komunikaciju sa TG API-jem
- `TelegramApiVerifier` - Verifier za TG API poziv
- Quest sa dva stepa i proper konfiguracijom
- Quest labels za kategorizaciju
- Linkovanje sa Social Media aktivnošću

### API Endpoint:
- `https://api-tg-app.apexfusion.org/snapshot/user?tgId={tgId}`

### Konverzija Points-a:
- Formula: `points = 5000*(1-exp(-tgpoints/25000))`
- Primeri konverzije:
  - 0 TG points → 0 Rep points
  - 1000 TG points → 196 Rep points
  - 5000 TG points → 906 Rep points
  - 25000 TG points → 3161 Rep points

### Konfiguracija TG Aktivnosti:
- Konvertovani poeni se upisuju u aktivnost definisanu u `tg_activity_id` parametru
- Lokalno: koristi se Social Media aktivnost (ID: 2)
- Produkcija: treba kreirati "TG Mini App" aktivnost i postaviti njen ID u `tg_activity_id`
- Quest završavanje: Social Media aktivnost dobija poene definisane u quest_activity_quest tabeli (100 poena)

## ✅ Testiranje

Quest je testiran i potvrđeno da radi kako treba:
- ✅ Telegram API poziv funkcioniše
- ✅ Konverzija points-a radi po formuli
- ✅ Error handling za korisnike bez TG points
- ✅ Quest completion i Quest Activity Log funkcionišu
- ✅ Points se upisuju u Rep System

## 📁 Fajlovi

- `database/seeders/TelegramMiniAppQuestSeeder.php` - Glavni seeder
- `app/Console/Commands/SeedTelegramQuest.php` - Artisan komanda
- `app/Services/TelegramApiService.php` - API servis
- `app/RepScore/Verification/Verifiers/TelegramApiVerifier.php` - Verifier

## 🎉 Rezultat

Nakon pokretanja seedera, korisnici mogu:
1. Da se loguju sa Telegram nalogom
2. Da konvertuju svoje TG Mini App points u Rep System points
3. Da dobiju badge "TG Points Converter"
4. Da zarade base points (100) + konvertovane TG points
5. Da koriste quest kao most između Telegram Mini App-a i Rep System-a
