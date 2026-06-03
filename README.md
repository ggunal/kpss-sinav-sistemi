# KPSS Yerel Sınav Sistemi

PHP 8, MariaDB, basit MVC, Bootstrap 5 ve Chart.js ile local Docker ortamında çalışan KPSS deneme sistemi.

## Çalıştırma

```bash
docker compose up --build
```

Adres: http://localhost:8081

## Girişler

- Admin: `admin@example.com` / `123456`
- Öğrenci: `kizim@example.com` / `123456`

## 5 otomatik sınav havuzu

- GY-GK: 100 soru, 20'şer soruluk 5 deneme
- Eğitim Bilimleri: 100 soru, 20'şer soruluk 5 deneme
- Alan Bilimleri: 100 soru, 20'şer soruluk 5 deneme
- Türkçe Konu: 100 soru, 20'şer soruluk 5 deneme
- Karma Hız: 100 soru, 20'şer soruluk 5 deneme
- 2004 KPSS Çalışma: 100 soru, 20'şer soruluk 5 deneme

Toplam 600 soru ve 30 adet 20 soruluk deneme üretilir. Seed soruları KPSS çıkmış soru formatına uygun özgün/lisanssız içeriktir. Gerçek çıkmış sorular için lisanslı içerik CSV ile aynı tablo alanlarına aktarılabilir: `source_year`, `source_label`, `pool_code`, `pool_order`.

Her deneme başlatıldığında ilgili 20 soruluk bölüm korunur, fakat soru sırası yeniden karıştırılır.

## Gerçek KPSS sınavı içe aktarma

ÖSYM soruları telifli olabileceği için gerçek sınav soruları repoya gömülmez. Elinizde lisanslı/izinli soru CSV'si varsa aşağıdaki formatla içe aktarabilirsiniz:

```bash
/Applications/Docker.app/Contents/Resources/bin/docker compose exec app php /var/www/private/scripts/import_official_exam.php /var/www/private/imports/kpss_2024_gygk.csv
```

CSV başlıkları:

```csv
exam_code,exam_title,year,score_type,duration_minutes,subject,topic,question_no,body,option_a,option_b,option_c,option_d,option_e,correct,explanation
```

Örnek dosya: `private/imports/sample_official_exam.csv`

Örnek sınav kodları:

- `KPSS2024_GYGK`
- `KPSS2024_EGITIM`
- `KPSS2024_ALAN`
- `KPSS2023_GYGK`
- `KPSS2004_GYGK`

İçe aktarılan sınavlar `published` durumunda görünür. Sınav başlatıldığında resmi sınav soruları da karışık sırayla gelir.
