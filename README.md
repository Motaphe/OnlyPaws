# OnlyPaws - Cat Photo Sharing Platform

OnlyFans for cats, but safe for work and wholesome! A web application where cat owners can create profiles for their cats, share photos, and subscribers can follow their favorite felines.

## Features

### Core Functionality
- **User Authentication**: Register, login, and logout with session-based authentication
- **Cat Profiles**: Create and manage cat profiles with photos and bios
- **Photo Posts**: Full CRUD functionality for cat photos
  - **Create**: Upload new cat photos with captions
  - **Read**: View all posts from subscribed cats
  - **Update**: Edit captions and replace images
  - **Delete**: Remove unwanted posts
- **Subscriptions**: Subscribe/unsubscribe to cat profiles
- **Feed**: Personalized feed showing posts from subscribed cats

### Design & UX
- **Catppuccin Theme**: Beautiful color scheme with dark (Mocha) and light (Latte) modes
- **Dark/Light Mode Toggle**: Persistent theme selection using localStorage
- **Responsive Design**: Works on desktop and mobile devices
- **Form Validation**: Client-side JavaScript validation for all forms

## Pages

1. **index.php** - Home page (public) with featured cats
2. **register.php** - User registration (public)
3. **login.php** - User login (public)
4. **dashboard.php** - User dashboard (protected) showing your cats and feed
5. **create-cat.php** - Create cat profile (protected)
6. **browse.php** - Browse all cats (protected)
7. **cat-profile.php** - View cat profile and posts (protected)
8. **manage-posts.php** - CRUD operations for posts (protected)
9. **logout.php** - Logout functionality

## Database Schema

### users
- `id` - Primary key
- `username` - Unique username
- `email` - Unique email address
- `password` - Hashed password
- `created_at` - Timestamp

### cats
- `id` - Primary key
- `user_id` - Foreign key to users
- `name` - Cat's name
- `bio` - Cat's biography
- `profile_pic` - Profile picture filename
- `created_at` - Timestamp

### posts
- `id` - Primary key
- `cat_id` - Foreign key to cats
- `caption` - Post caption
- `image_path` - Image filename
- `created_at` - Timestamp

### subscriptions
- `id` - Primary key
- `user_id` - Foreign key to users
- `cat_id` - Foreign key to cats
- `created_at` - Timestamp

## Technologies Used

- **Backend**: PHP with MySQLi
- **Frontend**: HTML5, CSS3, JavaScript (Vanilla)
- **Database**: MySQL
- **Session Management**: PHP Sessions
- **File Upload**: PHP file handling for images
- **Security**: Password hashing, prepared statements, input validation

## Installation

### Option 1: Docker (Recommended) 🐳

**Prerequisites:**
- Docker
- Docker Compose

**Quick Start:**

1. Clone the repository:
   ```bash
   git clone <repository-url> OnlyPaws
   cd OnlyPaws
   ```

2. Start the containers:
   ```bash
   docker-compose up -d
   ```

3. Access the application:
   - **OnlyPaws**: http://localhost:3001
   - **phpMyAdmin**: http://localhost:3002

4. That's it! The database will be created automatically.

**Docker Services:**
- `web` - PHP 8.2 with Apache (port 3001)
- `db` - MySQL 8.0 (port 3307)
- `phpmyadmin` - Database management (port 3002)

**Docker Commands:**
```bash
# Start containers
docker-compose up -d

# Stop containers
docker-compose down

# View logs
docker-compose logs -f web

# Rebuild after code changes
docker-compose up -d --build

# Remove everything (including database)
docker-compose down -v
```

### Option 2: Traditional Setup (XAMPP/WAMP/MAMP)

**Prerequisites:**
- PHP 7.4 or higher
- MySQL 5.7 or higher
- Apache/Nginx web server
- XAMPP/WAMP/MAMP (recommended for local development)

**Setup Instructions:**

1. Clone or download this repository to your web server directory:
   ```bash
   cd /path/to/webserver/htdocs  # or www
   git clone <repository-url> OnlyPaws
   ```

2. The database configuration uses environment variables with defaults for local development:
   - Default DB_HOST: `localhost`
   - Default DB_USER: `root`
   - Default DB_PASS: `` (empty)
   - Default DB_NAME: `onlypaws`

3. The database and tables will be created automatically when you first access the site.

4. Ensure the `uploads` directory has write permissions:
   ```bash
   chmod 777 uploads
   ```

5. Access the application in your browser:
   ```
   http://localhost/OnlyPaws
   ```

6. Register a new account and start using OnlyPaws!

## JavaScript Validation

All forms include client-side validation:
- **Registration**: Username length, email format, password strength, password confirmation
- **Login**: Email format, required fields
- **Cat Profile**: Name length, bio character limit
- **Posts**: Caption length, image file type and size validation
- **Real-time Feedback**: Instant validation as you type
- **Character Counters**: Live character counts for text areas

## Security Features

- Password hashing using PHP's `password_hash()`
- Prepared SQL statements to prevent SQL injection
- Input sanitization with `htmlspecialchars()`
- File upload validation (type and size)
- Session-based authentication
- Protected pages require login
- Owner verification for CRUD operations

## Project Structure

```
OnlyPaws/
├── index.php               # Home page (root)
├── includes/               # Core PHP files
│   ├── config.php          # Database configuration and setup
│   └── auth.php            # Authentication helper functions
├── pages/                  # Application pages
│   ├── login.php           # Login page
│   ├── register.php        # Registration page
│   ├── logout.php          # Logout handler
│   ├── dashboard.php       # User dashboard
│   ├── create-cat.php      # Create cat profile
│   ├── browse.php          # Browse cats
│   ├── cat-profile.php     # View cat profile
│   └── manage-posts.php    # CRUD for posts
├── public/                 # Public assets
│   ├── css/
│   │   └── style.css       # Catppuccin theme styles
│   └── js/
│       └── script.js       # Form validation and theme toggle
├── uploads/                # User-uploaded images
├── Dockerfile              # Docker image configuration
├── docker-compose.yml      # Docker multi-container setup
├── .dockerignore           # Docker ignore file
├── .gitignore              # Git ignore file
└── README.md               # This file
```

## Theme Colors

### Catppuccin Mocha (Dark Mode)
- Base: `#1e1e2e`
- Pink: `#f5c2e7`
- Lavender: `#b4befe`
- Text: `#cdd6f4`

### Catppuccin Latte (Light Mode)
- Base: `#eff1f5`
- Pink: `#ea76cb`
- Lavender: `#7287fd`
- Text: `#4c4f69`

## Usage

1. **Register an Account**: Create your user account
2. **Create a Cat Profile**: Add your cat with a photo and bio
3. **Share Posts**: Upload adorable cat photos with captions
4. **Browse Cats**: Discover other cats on the platform
5. **Subscribe**: Follow your favorite cats
6. **View Feed**: See posts from subscribed cats on your dashboard
7. **Manage Content**: Edit or delete your posts anytime