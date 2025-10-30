# Laravel API Starter Kit

Starter kit API Laravel dengan fitur lengkap untuk authentication JWT, profile management, dan menu management. Dibangun dengan prinsip clean code dan modular architecture.

## Features

### 🔐 Authentication
- **Register** - Registrasi user baru
- **Login** - Login dengan JWT token
- **Logout** - Logout dan invalidate token
- **Refresh Token** - Refresh JWT token
- **Profile** - Get authenticated user profile

### 👤 Profile Management
- **View Profile** - Lihat profil user
- **Update Profile** - Update data profil (nama, email, phone, password)
- **Upload Avatar** - Upload dan update avatar
- **Remove Avatar** - Hapus avatar

### 📋 Menu Management
- **List Menus** - Get all menus (flat/hierarchical)
- **Create Menu** - Buat menu baru
- **Update Menu** - Update menu existing
- **Delete Menu** - Hapus menu
- **Toggle Status** - Aktifkan/nonaktifkan menu
- **Reorder Menus** - Ubah urutan menu

## Installation

### Requirements
- PHP >= 8.1
- Composer
- MySQL/PostgreSQL
- Laravel 11

### Setup

1. **Clone repository**
```bash
git clone <repository-url>
cd backend-app
```

2. **Install dependencies**
```bash
composer install
```

3. **Environment setup**
```bash
cp .env.example .env
php artisan key:generate
php artisan jwt:secret
```

4. **Database setup**
```bash
# Update database config in .env
php artisan migrate
php artisan db:seed
```

5. **Storage link**
```bash
php artisan storage:link
```

6. **Run server**
```bash
php artisan serve
```

## API Endpoints

### Authentication
```
POST /api/auth/register     - Register user baru
POST /api/auth/login        - Login user
POST /api/auth/logout       - Logout user
POST /api/auth/refresh      - Refresh token
GET  /api/auth/me          - Get user profile
```

### Profile Management
```
GET    /api/profile         - Get profile
PUT    /api/profile         - Update profile
POST   /api/profile/avatar  - Upload avatar
DELETE /api/profile/avatar  - Remove avatar
```

### Menu Management
```
GET    /api/menus                    - List all menus
POST   /api/menus                    - Create menu
GET    /api/menus/{id}               - Get menu detail
PUT    /api/menus/{id}               - Update menu
DELETE /api/menus/{id}               - Delete menu
PATCH  /api/menus/{id}/toggle-status - Toggle menu status
PUT    /api/menus/reorder            - Reorder menus
```

## Usage Examples

### 1. Register User
```bash
curl -X POST http://localhost:8000/api/auth/register \
  -H "Content-Type: application/json" \
  -d '{
    "name": "John Doe",
    "email": "john@example.com",
    "password": "password123",
    "password_confirmation": "password123",
    "phone": "08123456789"
  }'
```

### 2. Login
```bash
curl -X POST http://localhost:8000/api/auth/login \
  -H "Content-Type: application/json" \
  -d '{
    "email": "john@example.com",
    "password": "password123"
  }'
```

### 3. Get Profile (dengan token)
```bash
curl -X GET http://localhost:8000/api/profile \
  -H "Authorization: Bearer YOUR_JWT_TOKEN"
```

### 4. Update Profile
```bash
curl -X PUT http://localhost:8000/api/profile \
  -H "Authorization: Bearer YOUR_JWT_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "name": "John Updated",
    "phone": "08987654321"
  }'
```

### 5. Get Menus (Hierarchical)
```bash
curl -X GET "http://localhost:8000/api/menus?hierarchical=true" \
  -H "Authorization: Bearer YOUR_JWT_TOKEN"
```

### 6. Create Menu
```bash
curl -X POST http://localhost:8000/api/menus \
  -H "Authorization: Bearer YOUR_JWT_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "name": "Reports",
    "slug": "reports",
    "url": "/reports",
    "icon": "fas fa-chart-bar",
    "sort_order": 4,
    "is_active": true,
    "permissions": ["view_reports"]
  }'
```

## Architecture

### 📁 Folder Structure
```
app/
├── Http/
│   ├── Controllers/Api/     # API Controllers
│   ├── Requests/           # Form Requests (Validations)
│   └── Resources/          # API Resources (Response format)
├── Models/                 # Eloquent Models
├── Repositories/           # Repository Pattern
└── Services/              # Business Logic Services

database/
├── migrations/            # Database migrations
└── seeders/              # Database seeders
```

### 🏗️ Design Patterns

1. **Repository Pattern**
   - `BaseRepository` - Generic repository operations
   - `UserRepository` - User-specific operations
   - `MenuRepository` - Menu-specific operations

2. **Service Layer**
   - `AuthService` - Authentication logic
   - `ProfileService` - Profile management logic
   - `MenuService` - Menu management logic

3. **Request Validation**
   - `RegisterRequest` - Registration validation
   - `LoginRequest` - Login validation
   - `UpdateProfileRequest` - Profile update validation
   - `MenuRequest` - Menu validation

4. **API Resources**
   - `UserResource` - User response formatting
   - `MenuResource` - Menu response formatting

## Response Format

### Success Response
```json
{
  "success": true,
  "message": "Operation successful",
  "data": {
    // response data
  }
}
```

### Error Response
```json
{
  "success": false,
  "message": "Error message",
  "error": "Detailed error (in development mode)"
}
```

### Validation Error Response
```json
{
  "message": "The given data was invalid.",
  "errors": {
    "field_name": [
      "Validation error message"
    ]
  }
}
```

## Database Schema

### Users Table
```sql
- id (bigint, primary key)
- name (varchar)
- email (varchar, unique)
- phone (varchar, nullable, unique)
- avatar (varchar, nullable)
- email_verified_at (timestamp, nullable)
- password (varchar)
- created_at (timestamp)
- updated_at (timestamp)
```

### Menus Table
```sql
- id (bigint, primary key)
- name (varchar)
- slug (varchar, unique)
- url (varchar, nullable)
- icon (varchar, nullable)
- parent_id (integer, nullable)
- sort_order (integer, default 0)
- is_active (boolean, default true)
- permissions (json, nullable)
- created_at (timestamp)
- updated_at (timestamp)
```

## Configuration

### JWT Configuration
File: `config/jwt.php`
- Token TTL: 60 minutes (default)
- Refresh TTL: 20160 minutes (2 weeks)
- Algorithm: HS256

### Auth Configuration
File: `config/auth.php`
- API Guard: JWT driver
- User Provider: Eloquent

## Security Features

1. **JWT Authentication** - Secure token-based authentication
2. **Input Validation** - Comprehensive request validation
3. **Password Hashing** - Bcrypt password hashing
4. **File Upload Security** - Image validation for avatars
5. **SQL Injection Protection** - Eloquent ORM protection

## Testing

Gunakan tools seperti Postman, Insomnia, atau curl untuk testing API endpoints.

### Test User (dari seeder)
- Email: `test@example.com`
- Password: `password`

## Contributing

1. Fork repository
2. Create feature branch
3. Commit changes
4. Push to branch
5. Create Pull Request

## License

This project is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).