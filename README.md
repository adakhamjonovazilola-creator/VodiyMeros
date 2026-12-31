# MEROS — O‘zbekiston turistik hududlari

**Muallif:** Adaxamjonova Zilola (KI-25-05)

O‘zbekistonning 14 hududi va ularning turistik obyektlari haqidagi veb-sayt.
Ma’lumotlar **MySQL** bazasida saqlanadi. Sayt ularni **PHP (OOP)** API orqali **AJAX** bilan oladi.
Administrator panelda hududlar, obyektlar va aloqa so‘rovlarini boshqaradi (CRUD).

**Texnologiyalar:** HTML5, CSS3, JavaScript, jQuery 3.7, PHP 8 (OOP, PDO), MySQL / MariaDB, Apache (XAMPP).

---

## Tekshiruv izohlari bo‘yicha nima qilindi

| # | Izoh | Yechim |
|---|------|--------|
| 1 | `script.js` forma uchun `contact.php` ga so‘rov yuboradi, lekin bu fayl yo‘q (404) | [`contact.php`](contact.php) yaratildi. U ma’lumotni serverda tekshiradi va `contact_requests` jadvaliga yozadi. Javob JSON ko‘rinishida qaytadi: `201` saqlandi, `422` maydon xatolari, `429` juda tez-tez yuborildi. |
| 2 | Ma’lumotlar ikki joyda: `destinations.json` va `script.js` ichidagi massiv | Ikkalasi ham o‘chirildi. Endi yagona manba — MySQL. Kartalar, filtr tugmalari va modal oyna `api/regions.php` va `api/categories.php` dan AJAX bilan olinadi. |
| 3 | `localStorage` dagi `merosFavorites` noto‘g‘ri bo‘lsa, `JSON.parse` skriptni to‘xtatadi | `readFavorites()` funksiyasi `try/catch` ichida o‘qiydi va qiymat massiv ekanini tekshiradi. Buzilgan qiymat o‘chiriladi, sayt ishlashda davom etadi. `localStorage` ga har bir murojaat himoyalangan. |
| 4 | PHP OOP, MySQL, SQL fayl, admin va CRUD yo‘q | `src/` papkasida klasslar bor: `Database`, abstrakt `Model` va undan meros oluvchi 5 ta model, `Validator`, `Auth`, `Csrf`, `Session`, `Response`. SQL fayl: [`database/vodiy_meros.sql`](database/vodiy_meros.sql) (5 ta jadval). Admin panelda login, hududlar va obyektlar CRUD, xabarlarni boshqarish bor. |
| 5 | Dinamik ro‘yxat, qidiruv/filtr va AJAX serverga ulanmagan | Qidiruv va filtr **serverda**, SQL so‘rov orqali bajariladi (`LIKE` + `EXISTS`). Qidiruv hudud, shahar, tavsif va obyekt nomlari bo‘yicha ishlaydi. Filtr tugmalari bazadagi turlardan yasaladi. |
| 6 | Server validatsiyasi yo‘q | `App\Validator` klassi aloqa formasi va admin formalarining barchasida ishlaydi. Xatolar o‘zbek tilida, har bir maydon ostida chiqadi. |

Qo‘shimcha tuzatishlar:
- Wikimedia rasmlari asl o‘lchamida yuklanardi (8000 px gacha, bir necha MB). Endi kichraytirilgan nusxasi so‘raladi (`?width=800`).
- Rasm ochilmasa, kulrang bo‘sh joy o‘rniga hudud nomi yozilgan fon chiqadi. Oldin `image-unavailable` klassi CSS da yo‘q edi.
- `⌘K` / `Ctrl+K` qidiruvga o‘tadi. Oldin tugma ko‘rsatilgan, lekin ishlamas edi.
- Google Fonts ikki marta yuklanardi (`@import` + `<link>`), bittasi olib tashlandi.
- Modal oyna `role="dialog"` oldi, ochilganda fokus "Yopish" tugmasiga o‘tadi, yopilganda joyiga qaytadi.
- Modaldagi “Sayohat haqida so‘rash” tugmasi aloqa formasida shu hududni avtomatik tanlaydi.
- Bosh sahifadagi “100+ sayohat manzili” o‘rniga bazadagi haqiqiy obyektlar soni ko‘rsatiladi.
- Eski `README.txt` mavjud bo‘lmagan fayllarni (`data/messages.json` va h.k.) tasvirlardi. U shu fayl bilan almashtirildi.

---

## Papkalar tuzilishi

```
Vodiy-Meros/
├── index.html              Sayt sahifasi
├── style.css               Sayt dizayni
├── script.js               jQuery: AJAX, qidiruv, filtr, modal, forma, saqlanganlar
├── contact.php             POST — aloqa formasi (validatsiya + MySQL)
├── api/
│   ├── regions.php         GET — hududlar ro‘yxati (?q=qidiruv&category=nature)
│   └── categories.php      GET — filtr turlari va har biridagi hududlar soni
├── admin/                  Administrator paneli
│   ├── setup.php           Birinchi administratorni yaratish (bir marta)
│   ├── login.php, logout.php
│   ├── index.php           Bosh panel (statistika, so‘nggi xabarlar)
│   ├── regions.php         Hududlar CRUD
│   ├── attractions.php     Turistik obyektlar CRUD
│   ├── messages.php        Aloqa so‘rovlari (holat, o‘chirish)
│   ├── password.php        Parolni o‘zgartirish
│   ├── includes/admin.php  Umumiy shablon va yordamchi funksiyalar
│   └── assets/             admin.css, admin.js
├── src/                    PHP klasslar (brauzerdan yopiq)
│   ├── bootstrap.php       Autoload, sozlamalar
│   ├── Config.php, Database.php, Session.php, Csrf.php, Auth.php, Validator.php, Response.php
│   └── Models/             Model (abstrakt), Region, Attraction, Category, ContactRequest, Admin
├── config/config.php       MySQL ulanish sozlamalari (brauzerdan yopiq)
└── database/vodiy_meros.sql  Jadvallar + 14 hudud, 51 obyekt (brauzerdan yopiq)
```

## Ma’lumotlar bazasi

```mermaid
erDiagram
    regions ||--o{ attractions : "hududda obyektlar"
    categories ||--o{ attractions : "obyekt turi"
    regions |o--o{ contact_requests : "qaysi hudud bo'yicha"
    regions {
        int id PK
        varchar name UK
        varchar city
        text description
        varchar image_url
        varchar image_alt
        varchar image_tag
        smallint sort_order
    }
    attractions {
        int id PK
        int region_id FK
        tinyint category_id FK
        varchar name
        text description
    }
    categories {
        tinyint id PK
        varchar slug UK
        varchar name
    }
    contact_requests {
        int id PK
        int region_id FK "NULL bo'lishi mumkin"
        varchar name
        varchar email
        text message
        enum status "new, read, answered"
    }
    admins {
        int id PK
        varchar username UK
        varchar password_hash
    }
```

- Hudud o‘chirilsa, uning obyektlari ham o‘chadi (`ON DELETE CASCADE`). Xabarlar saqlanib qoladi, faqat hudud bog‘lanishi bo‘shatiladi (`ON DELETE SET NULL`).
- Hududning filtrdagi turi (Tarixiy / Tabiat / Madaniyat) alohida saqlanmaydi. U shu hududdagi obyektlar turidan olinadi. Admin obyekt qo‘shsa, filtr o‘zi yangilanadi.

---

## XAMPP da ishga tushirish

### 1. Loyihani `htdocs` ga ko‘chirish
Loyiha papkasini **`Vodiy-Meros`** nomi bilan `htdocs` ichiga joylang:

- **Windows:** `C:\xampp\htdocs\Vodiy-Meros\`
- **macOS:** `/Applications/XAMPP/xamppfiles/htdocs/Vodiy-Meros/`

Yoki git bilan:
```bash
cd /Applications/XAMPP/xamppfiles/htdocs
git clone https://github.com/adakhamjonovazilola-creator/Vodiy-Meros.git
```

### 2. Apache va MySQL ni yoqish
XAMPP Control Panel (macOS: *manager-osx* → *Manage Servers*) da **Apache** va **MySQL** ni **Start** qiling.

### 3. Bazani import qilish
1. Brauzerda oching: <http://localhost/phpmyadmin>
2. Yuqoridagi **Import** bo‘limi → **Choose File** → `Vodiy-Meros/database/vodiy_meros.sql` ni tanlang.
3. Pastdagi **Import** tugmasini bosing. `vodiy_meros` bazasi o‘zi yaratiladi.

Terminal orqali ham bo‘ladi:
```bash
/Applications/XAMPP/xamppfiles/bin/mysql -u root < database/vodiy_meros.sql
```

### 4. Saytni ochish
<http://localhost/Vodiy-Meros/>

> `index.html` ni Finder/Explorer’dan ikki marta bosib ochmang (`file://...`). Bu holda PHP ishlamaydi va forma ham, ro‘yxat ham yuklanmaydi. Sayt **albatta** `http://localhost/...` orqali ochilishi kerak.

### 5. Administratorni yaratish
<http://localhost/Vodiy-Meros/admin/> ni oching. Bazada hali admin yo‘q, shuning uchun **“Administrator yaratish”** sahifasi chiqadi. Login va parol (kamida 8 belgi) kiriting.
Bu sahifa faqat bir marta ishlaydi. Keyin faqat login sahifasi ochiladi.

> SQL faylga atayin standart parol qo‘yilmagan: hammaga ma’lum `admin/admin123` kabi parol xavfsizlik teshigi bo‘ladi.

### MySQL paroli bo‘lsa
XAMPP standartida `root` foydalanuvchisining paroli yo‘q. Agar siz parol o‘rnatgan bo‘lsangiz, [`config/config.php`](config/config.php) dagi `'pass'` qiymatini o‘zgartiring.

---

## Domlaga ko‘rsatish ssenariysi

1. **Sayt** → <http://localhost/Vodiy-Meros/>: 14 ta karta MySQL dan yuklanadi. DevTools → Network da `api/regions.php` so‘rovi ko‘rinadi.
2. **Filtr** → “Tabiat” ni bosing: so‘rov `api/regions.php?category=nature` ga ketadi, 9 ta hudud qaytadi.
3. **Qidiruv** → `registon` yoki `qo'qon` deb yozing. Obyekt nomi bo‘yicha ham, oddiy apostrof bilan ham topiladi.
4. **Modal** → “Toshkent viloyati” → “Hududni ko‘rish”: obyektlar bazadan chiqadi. “Sayohat haqida so‘rash” bosilsa, formada hudud tanlangan bo‘ladi.
5. **Server validatsiyasi** → formani bo‘sh yuboring: har bir maydon ostida PHP qaytargan xato chiqadi (`422`).
6. **Saqlash** → to‘g‘ri ma’lumot bilan yuboring: “Rahmat! Xabaringiz saqlandi” (`201`). phpMyAdmin → `contact_requests` jadvalida yangi qator paydo bo‘ladi.
7. **Admin** → <http://localhost/Vodiy-Meros/admin/>: bosh panelda xabar “Yangi” holatida turadi.
8. **CRUD** → yangi hudud qo‘shing, unga “Tabiat” turidagi obyekt qo‘shing. Saytni yangilang: hudud ro‘yxatda va “Tabiat” filtrida chiqadi. Keyin tahrirlang va o‘chiring.
9. **Xavfsizlik** → <http://localhost/Vodiy-Meros/config/config.php> ni oching: **403 Forbidden** (parollar ko‘rinmaydi).
10. **localStorage** → DevTools Console’da `localStorage.setItem('merosFavorites', '{buzuq')` yozib, sahifani yangilang. Sayt ishlayveradi, Console’da ogohlantirish chiqadi.

---

## API

| Usul | Manzil | Tavsif |
|------|--------|--------|
| GET | `api/regions.php` | Barcha hududlar, har biri obyektlari va turlari bilan |
| GET | `api/regions.php?q=chorvoq` | Qidiruv: nom, shahar, tavsif, obyekt nomi |
| GET | `api/regions.php?category=history` | Filtr: `history`, `nature`, `culture` |
| GET | `api/categories.php` | Turlar va har bir turdagi hududlar soni |
| POST | `contact.php` | `name`, `email`, `message`, ixtiyoriy `region_id` |

Javob namunasi (`api/regions.php?q=chimgan`):
```json
{
  "success": true,
  "data": [{
    "id": 2, "name": "Toshkent viloyati", "city": "Nurafshon",
    "categories": ["nature"],
    "attractions": [{ "id": 5, "name": "Chorvoq suv ombori", "category": "nature", "category_name": "Tabiat" }]
  }],
  "meta": { "count": 1, "total_regions": 14, "total_attractions": 51 }
}
```

## Xavfsizlik

- **SQL injection:** barcha so‘rovlar PDO prepared statement orqali bajariladi.
- **XSS:** PHP da `htmlspecialchars` (`e()` yordamchisi), JavaScript da faqat `.text()` ishlatiladi. Bazadagi matn HTML sifatida bajarilmaydi.
- **Parollar:** `password_hash()` / `password_verify()`. Login’dan keyin sessiya ID yangilanadi. 5 ta xato urinishdan keyin 60 soniya blok.
- **CSRF:** admin paneldagi har bir POST forma token bilan yuboriladi. Chiqish ham faqat POST orqali.
- **Rasm manzili:** faqat `http://` / `https://` qabul qilinadi (`javascript:` kabi havolalar rad etiladi).
- **Spam:** aloqa formasida yashirin “tuzoq” maydon va 30 soniyalik cheklov bor.
- `config/`, `src/`, `database/` papkalari `.htaccess` orqali brauzerdan yopilgan.

## Muammolar va yechimlar

| Belgi | Sabab va yechim |
|-------|-----------------|
| “Sayt fayl sifatida ochilgan…” | Sayt `file://` orqali ochilgan. `http://localhost/Vodiy-Meros/` dan oching. |
| “Ma’lumotlar bazasiga ulanib bo‘lmadi” | MySQL yoqilmagan yoki `vodiy_meros.sql` import qilinmagan (3-qadam). |
| `Access denied for user 'root'` | MySQL paroli bor: `config/config.php` dagi `pass` ni to‘ldiring. |
| MySQL ishga tushmaydi | 3306-portni boshqa dastur egallagan. Uni to‘xtating yoki XAMPP’da portni o‘zgartiring va `config/config.php` dagi `port` ni ham moslang. |
| Admin parol esdan chiqdi | phpMyAdmin’da `admins` jadvalidagi qatorni o‘chiring va `admin/` ni qayta oching. Setup sahifasi yana chiqadi. |

## Manbalar
Rasm va ma’lumot manbalari: [SOURCES.txt](SOURCES.txt).
