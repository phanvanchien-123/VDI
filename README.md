# VDI File Management System

Hệ thống quản lý tài liệu với tích hợp Zoho People - File Management System với khả năng đồng bộ dữ liệu từ Zoho People.

## 📚 Tài liệu

Tất cả tài liệu chi tiết được lưu trong thư mục `documentations/`. Mở các file HTML trực tiếp trong trình duyệt để xem.

### 📖 Tài liệu có sẵn

1. **[Hướng dẫn Deployment](./documentations/2_DEPLOYMENT.html)**
   - Cài đặt và triển khai hệ thống
   - Local Development & Production
   - Cấu hình môi trường, SSL/HTTPS
   - Database Management
   - Troubleshooting

2. **[Hướng dẫn kết nối Zoho People](./documentations/1_ZOHO_PEOPLE_CONNECTION.html)**
   - Tạo OAuth2 Application trong Zoho
   - Cấu hình và kết nối với Zoho People
   - Quản lý tokens
   - Troubleshooting

3. **[API Documentation](./documentations/3_API_DOCUMENTATION.html)**
   - Authentication
   - Tất cả API endpoints
   - Request/Response format
   - Code examples

## 🚀 Quick Start

### Với Docker (Khuyến nghị)

```bash
# Clone repository
git clone <repository-url>
cd file-management-system

# Khởi động local development
make local

# Hoặc với Docker Compose
docker compose -f docker-compose.local.yml up -d
```

**Services sẽ chạy tại:**
- 🌐 Web App: http://localhost:8088
- ⚡ Vite Dev Server: http://localhost:5173
- 🔌 Reverb WebSocket: ws://localhost:8080
- 🗄️ PostgreSQL: localhost:5434

### Không dùng Docker

```bash
# Clone repository
git clone <repository-url>
cd file-management-system

# Cài đặt dependencies
composer install
npm install

# Cấu hình môi trường
cp .env.example .env
php artisan key:generate

# Chạy migrations và seeders
php artisan migrate
php artisan db:seed

# Build assets
npm run build

# Khởi động services (cần 3 terminals)
php artisan serve          # Terminal 1
php artisan reverb:start   # Terminal 2
php artisan queue:work     # Terminal 3
```

## 📋 Bạn muốn làm gì?

### 🐳 Triển khai hệ thống
👉 Mở: **[documentations/2_DEPLOYMENT.html](./documentations/2_DEPLOYMENT.html)**

### 🔗 Kết nối với Zoho People
👉 Mở: **[documentations/1_ZOHO_PEOPLE_CONNECTION.html](./documentations/1_ZOHO_PEOPLE_CONNECTION.html)**

### 🌐 Sử dụng API
👉 Mở: **[documentations/3_API_DOCUMENTATION.html](./documentations/3_API_DOCUMENTATION.html)**

## 🛠️ Make Commands

### Local Development

```bash
make local              # Start local environment
make local-stop         # Stop local environment
make local-logs         # View logs
make local-shell        # Open shell in PHP container
make local-fresh        # Fresh database with seeds
```

### Production

```bash
make production         # Deploy to production
make production-stop    # Stop production
make production-logs    # View logs
make production-migrate # Run migrations
```

### Utilities

```bash
make clean              # Remove all containers & volumes
make generate-key       # Generate APP_KEY
make generate-reverb-keys  # Generate Reverb keys
```

## ✨ Tính năng chính

- **📁 Quản lý Files & Folders**: Upload, tổ chức và quản lý tài liệu
- **🏷️ Tag System**: Gắn thẻ và phân loại tài liệu
- **🔗 Zoho People Integration**: Đồng bộ dữ liệu từ Zoho People
- **🔔 Real-time Notifications**: Laravel Reverb
- **🌐 RESTful API**: API đầy đủ cho tích hợp
- **📊 Background Jobs**: Xử lý đồng bộ dữ liệu bất đồng bộ

## 📋 Yêu cầu hệ thống

### Với Docker (Khuyến nghị)
- Docker >= 20.10
- Docker Compose >= 2.0
- Make (optional)

### Không dùng Docker
- PHP >= 8.3
- Node.js >= 22
- Composer
- PostgreSQL >= 16

## 📞 Support

Nếu gặp vấn đề:

1. Kiểm tra các tài liệu trong thư mục `documentations/`
2. Xem phần Troubleshooting trong [Deployment Guide](./documentations/2_DEPLOYMENT.html)
3. Tạo issue trên GitHub với thông tin chi tiết

---

**📚 Tất cả tài liệu chi tiết tại:** [documentations/](./documentations/)
