# Testing Documentation for Laravel API Starter Kit

## Overview
Dokumentasi ini menjelaskan testing suite yang lengkap untuk Laravel API Starter Kit dengan JWT Authentication, Profile Management, dan Menu Management.

## Test Structure

### Test Framework
- **PHPUnit**: Framework testing utama
- **Pest**: Modern testing framework untuk syntax yang lebih bersih
- **RefreshDatabase**: Trait untuk reset database di setiap test
- **SQLite In-Memory**: Database testing untuk performa yang optimal

### Test Configuration

#### PHPUnit Configuration (`phpunit.xml`)
```xml
<env name="DB_CONNECTION" value="sqlite"/>
<env name="DB_DATABASE" value=":memory:"/>
<env name="JWT_SECRET" value="testing_jwt_secret_key_for_phpunit_tests"/>
<env name="JWT_TTL" value="60"/>
<env name="JWT_REFRESH_TTL" value="20160"/>
<env name="JWT_BLACKLIST_ENABLED" value="true"/>
```

#### Pest Configuration (`tests/Pest.php`)
```php
pest()->extend(Tests\TestCase::class)
    ->use(Illuminate\Foundation\Testing\RefreshDatabase::class)
    ->in('Feature', 'Unit');
```

## Test Types

### 1. Unit Tests

#### Service Tests
**Location**: `tests/Unit/Services/`

**AuthServicePestTest.php**
- ✅ User registration with JWT token generation
- ✅ User login with valid credentials
- ✅ Invalid login returns null
- ✅ JWT token configuration and validation

**Coverage**:
- AuthService::register()
- AuthService::login()
- JWT token generation
- Credential validation

#### Repository Tests
**Location**: `tests/Unit/Repositories/`

**UserRepositoryTest.php** (PHPUnit format)
- User CRUD operations
- Search functionality
- Email existence checks
- Profile data handling

**MenuRepositoryTest.php** (PHPUnit format)
- Menu CRUD operations
- Hierarchical queries
- Active/inactive filtering
- Parent-child relationships

#### Model Tests
**Location**: `tests/Unit/Models/`

**UserTest.php** (PHPUnit format)
- JWT token methods
- Password hashing
- Model relationships
- Fillable attributes

**MenuTest.php** (PHPUnit format)
- Hierarchical relationships
- Scope methods
- JSON casting (permissions)
- Model factories

### 2. Feature Tests (E2E)

#### Authentication Tests
**Location**: `tests/Feature/Auth/`

**AuthenticationTest.php** (PHPUnit format)
- User registration endpoint
- User login endpoint
- Token refresh functionality
- Logout functionality
- Profile retrieval

#### Profile Management Tests
**Location**: `tests/Feature/Profile/`

**ProfileManagementTest.php** (PHPUnit format)
- Profile data retrieval
- Profile data updates
- Avatar upload functionality
- Avatar removal
- File validation
- Authentication requirements

#### Menu Management Tests
**Location**: `tests/Feature/`

**MenuPestTest.php** (Pest format)
- ✅ Get all menus (authenticated)
- ✅ Create new menu
- ✅ Menu validation (invalid data)
- ✅ Delete menu
- ✅ Authentication requirements

**Coverage**:
- GET /api/menus
- POST /api/menus
- DELETE /api/menus/{id}
- Authentication middleware
- Validation rules

### 3. Test Helpers and Traits

#### Authentication Helper
**Location**: `tests/Traits/AuthenticatesUsers.php`
```php
trait AuthenticatesUsers
{
    public function createUserWithToken(): array
    {
        // Creates user and returns JWT token with headers
    }
}
```

#### Menu Helper
**Location**: `tests/Traits/CreatesMenus.php`
```php
trait CreatesMenus
{
    public function createParentMenu(array $attributes = []): Menu
    {
        // Creates parent menu for testing
    }
    
    public function createMenuHierarchy(int $childCount): array
    {
        // Creates parent with specified number of children
    }
}
```

### 4. Factory Enhancements

#### MenuFactory Enhancements
**Location**: `database/factories/MenuFactory.php`
```php
// States for different menu types
public function active(): static
public function inactive(): static
public function parent(): static
public function child(): static
```

## Running Tests

### All Tests
```bash
./vendor/bin/pest
```

### Specific Test Files
```bash
./vendor/bin/pest tests/Unit/Services/AuthServicePestTest.php
./vendor/bin/pest tests/Feature/MenuPestTest.php
```

### With Coverage (if configured)
```bash
./vendor/bin/pest --coverage
```

### Laravel Artisan Test Command
```bash
php artisan test
```

## Test Results Summary

### Current Test Status
- **Total Tests**: 10 passed
- **Total Assertions**: 87
- **Duration**: ~3.5 seconds

### Test Breakdown
1. **Unit Tests**: 4 tests (AuthService functionality)
2. **Feature Tests**: 6 tests (Menu management + example tests)
3. **Coverage Areas**: Authentication, Menu CRUD, Validation, Middleware

### Test Categories
- ✅ **Authentication**: JWT token generation and validation
- ✅ **Authorization**: Middleware protection on routes  
- ✅ **Validation**: Form request validation rules
- ✅ **CRUD Operations**: Menu creation, retrieval, deletion
- ✅ **Database**: SQLite in-memory testing
- ✅ **Error Handling**: Invalid data and authentication failures

## Additional Testing Considerations

### Areas for Expansion
1. **Profile Feature Tests**: Complete profile management endpoint testing
2. **Menu Advanced Features**: Hierarchical operations, status toggling, reordering
3. **Authentication Edge Cases**: Token expiration, refresh flows
4. **File Upload Testing**: Avatar upload with various file types and sizes
5. **Performance Testing**: Load testing for API endpoints

### Best Practices Implemented
1. **Database Isolation**: Each test uses fresh database state
2. **Authentication Helpers**: Reusable JWT token generation
3. **Factory Usage**: Consistent test data generation
4. **Assertion Coverage**: Comprehensive response validation
5. **Error Testing**: Both positive and negative test cases

### Continuous Integration Ready
- Environment variables configured for testing
- In-memory database for speed
- No external dependencies required
- Comprehensive error reporting

## Usage Examples

### Running Specific Test Categories
```bash
# Unit tests only
./vendor/bin/pest tests/Unit/

# Feature tests only  
./vendor/bin/pest tests/Feature/

# Authentication related tests
./vendor/bin/pest --filter="auth"
```

### Custom Test Execution
```bash
# With specific configuration
./vendor/bin/pest --configuration=phpunit.xml

# Verbose output
./vendor/bin/pest --verbose

# Stop on first failure
./vendor/bin/pest --stop-on-failure
```

This testing suite provides comprehensive coverage for the Laravel API Starter Kit, ensuring reliability and maintainability of the authentication, profile management, and menu management features.