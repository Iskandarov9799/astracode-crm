# Kadirov Inc CRM

Foydalanuvchilar, kompaniyalar va mijozlarni boshqarish tizimi.

- **Frontend:** Vue 3 + Vite (`frontend/`), dizayn: [Figma](https://www.figma.com/design/Q88bSvfCFXxdeD9kXIJcIg/CRM)
- **Backend:** Symfony 7.4 + Doctrine ORM (`backend/`), JSON API
- **Ma'lumotlar ombori:** SQLite (`backend/var/data.db`)

## Ishga tushirish

Kerak: PHP 8.2+ (`pdo_sqlite`, `mbstring`), Composer, Node.js 20.19+.

### Backend

    cd backend
    composer install
    php bin/console doctrine:migrations:migrate -n
    php bin/console app:user admin@example.com Parol12345
    php -S 127.0.0.1:8000 -t public

`app:user` birinchi foydalanuvchini yaratadi (email va parolni o'zingizniki bilan almashtiring). Qolganlarini tizim ichidan qo'shasiz.

### Frontend (yangi terminalda)

    cd frontend
    npm install
    npm run dev

So'ng http://localhost:5173 ni oching.

## Testlar

    cd backend
    php bin/phpunit

## API

`/api/login` dan tashqari hamma so'rovga `Authorization: Bearer <token>` kerak. `{type}`: `users`, `companies` yoki `clients`.

| Metod | Manzil | Vazifasi |
|---|---|---|
| POST | `/api/login` | Kirish, token qaytaradi |
| GET | `/api/me` | Joriy foydalanuvchi |
| POST | `/api/logout` | Chiqish |
| GET | `/api/{type}` | Ro'yxat; qidiruv: `name`, `email`, `activeAt`, `company`, `companyId` |
| POST | `/api/{type}` | Yaratish |
| PUT | `/api/{type}/{id}` | O'zgartirish |
| DELETE | `/api/{type}/{id}` | O'chirish |

## Eslatmalar

- Parollar xeshlangan holda saqlanadi, shuning uchun jadvalda `••••••••` ko'rinadi va parol bo'yicha qidiruv yo'q.
- Mijozlari bor kompaniyani va o'zingizni o'chirib bo'lmaydi.
- Windows'da backend sekin bo'lsa, opcache bilan ishga tushiring: `php -d zend_extension=opcache -d opcache.enable=1 -S 127.0.0.1:8000 -t public`
- Har foydalanuvchida bitta faol sessiya bo'ladi: boshqa qurilmadan kirilsa, avvalgisi yopiladi.
