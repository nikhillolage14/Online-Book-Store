# Online Book Store System

A comprehensive online book store system that supports both book purchases and rentals, with secure payment processing and user management.

## 🌟 Features

### User Management
- User registration and authentication
- Role-based access control (User/Admin)
- Profile management
- Secure password handling

### Book Management
- Browse books by categories
- Search functionality
- Book details with images
- Stock management
- Support for both purchase and rental options

### Shopping Experience
- Shopping cart functionality
- Multiple payment methods
- Order tracking
- Rental period selection
- Real-time stock updates

### Admin Features
- Book inventory management
- Order management
- User management
- Category management
- Sales reports

## 🛠️ Technology Stack

### Backend
- PHP
- MySQL Database
- RESTful API Architecture

### Frontend
- HTML5
- CSS3
- JavaScript
- Bootstrap for responsive design

### Security
- Password encryption
- Secure payment processing
- XSS/CSRF protection
- SQL injection prevention

## 📋 Database Schema

The system uses the following main tables:

1. **Users**
   - User authentication
   - Profile information
   - Role management

2. **Books**
   - Book details
   - Pricing information
   - Stock management
   - Category association

3. **Categories**
   - Book categorization
   - Category management

4. **Orders**
   - Order processing
   - Payment information
   - Shipping details

5. **OrderItems**
   - Individual items in orders
   - Purchase/rental details

6. **Cart**
   - Shopping cart management
   - Temporary storage

7. **BankDetails**
   - Secure payment information
   - User payment methods

## 🚀 Installation

1. **Prerequisites**
   - PHP 7.4 or higher
   - MySQL 5.7 or higher
   - Apache/Nginx web server
   - Composer (PHP package manager)

2. **Setup Steps**
   ```bash
   # Clone the repository
   git clone [repository-url]

   # Navigate to project directory
   cd online-bookstore

   # Install dependencies
   composer install

   # Configure database
   - Create a new MySQL database
   - Import database_schema.sql
   - Update config.php with database credentials

   # Configure web server
   - Point web server to project directory
   - Ensure proper permissions
   ```

3. **Configuration**
   - Update database credentials in `config.php`
   - Configure email settings
   - Set up payment gateway credentials
   - Configure security settings

## 🔒 Security Features

- Encrypted password storage
- Secure session management
- Input validation and sanitization
- CSRF protection
- XSS prevention
- SQL injection protection
- Secure payment processing

## 📱 User Interface

### User Pages
- Home page with featured books
- Book catalog with search
- Book details page
- Shopping cart
- Checkout process
- Order history
- User profile

### Admin Pages
- Dashboard
- Book management
- Order management
- User management
- Category management
- Reports and analytics

## 🔄 Business Logic

### Book Purchase Process
1. User adds book to cart
2. Proceeds to checkout
3. Enters shipping details
4. Selects payment method
5. Confirms order
6. Receives order confirmation

### Book Rental Process
1. User selects rental option
2. Chooses rental period
3. Adds to cart
4. Completes checkout
5. Receives rental confirmation

## 📊 Complete System Flow

### 1. User Authentication Flow
1. **Registration**
   - User enters personal details
   - System validates input
   - Creates user account
   - Sends verification email
   - User verifies email

2. **Login**
   - User enters credentials
   - System authenticates
   - Creates secure session
   - Redirects to dashboard

### 2. Book Browsing Flow
1. **Homepage**
   - Featured books display
   - Category navigation
   - Search functionality
   - Special offers section

2. **Book Search**
   - Search by title/author
   - Filter by category
   - Sort by price/rating
   - View search results

3. **Book Details**
   - View book information
   - Check availability
   - Read reviews
   - Select purchase/rental

### 3. Shopping Cart Flow
1. **Adding Items**
   - Select book
   - Choose quantity
   - Select purchase/rental
   - Add to cart
   - View cart summary

2. **Cart Management**
   - Update quantities
   - Remove items
   - Save for later
   - Proceed to checkout

### 4. Checkout Flow
1. **Purchase Process**
   - Review cart items
   - Enter shipping details
   - Select payment method
   - Enter payment details
   - Confirm order
   - Receive confirmation

2. **Rental Process**
   - Select rental period
   - Review rental terms
   - Enter shipping details
   - Process payment
   - Receive rental confirmation

### 5. Order Processing Flow
1. **Order Confirmation**
   - Generate order number
   - Send confirmation email
   - Update inventory
   - Process payment
   - Create shipping label

2. **Order Tracking**
   - View order status
   - Track shipping
   - Receive delivery updates
   - Access digital content

### 6. Admin Management Flow
1. **Inventory Management**
   - Add new books
   - Update stock levels
   - Manage categories
   - Set prices
   - Handle returns

2. **Order Management**
   - View all orders
   - Process orders
   - Handle cancellations
   - Manage refunds
   - Generate reports

3. **User Management**
   - View user accounts
   - Handle user issues
   - Manage permissions
   - Monitor activities

### 7. Payment Processing Flow
1. **Payment Methods**
   - Credit/Debit cards
   - UPI payments
   - Net banking
   - Digital wallets

2. **Security Measures**
   - Encrypt payment data
   - Validate transactions
   - Prevent fraud
   - Handle refunds

### 8. Rental Management Flow
1. **Rental Process**
   - Set rental periods
   - Calculate rental fees
   - Track due dates
   - Handle returns

2. **Return Process**
   - Verify book condition
   - Process late fees
   - Update inventory
   - Handle damages

### 9. Notification System
1. **User Notifications**
   - Order confirmations
   - Shipping updates
   - Return reminders
   - Special offers

2. **Admin Notifications**
   - Low stock alerts
   - Order updates
   - System issues
   - Security alerts

### 10. Maintenance Flow
1. **Regular Maintenance**
   - Database backups
   - System updates
   - Performance monitoring
   - Security checks

2. **Troubleshooting**
   - Error logging
   - Issue tracking
   - User support
   - System recovery

## 🧪 Testing

- Unit testing for core functionality
- Integration testing for API endpoints
- UI testing for user interface
- Security testing
- Performance testing

## 📈 Performance Optimization

- Database indexing
- Query optimization
- Caching implementation
- Image optimization
- Code minification

## 🔧 Maintenance

### Regular Tasks
- Database backups
- Log rotation
- Security updates
- Performance monitoring
- Error tracking

### Troubleshooting
- Common issues and solutions
- Error logging
- Debug procedures
- Recovery procedures

## 📄 License

This project is licensed under the MIT License - see the LICENSE file for details.

## 👥 Contributing

1. Fork the repository
2. Create your feature branch
3. Commit your changes
4. Push to the branch
5. Create a Pull Request

## 📞 Support

For support, please contact [support-email] or create an issue in the repository.

## 🔄 Updates

- Regular security updates
- Feature additions
- Bug fixes
- Performance improvements

---

Made with ❤️ by [Your Team Name] 