# Approvox Backend

> [!IMPORTANT]
> This project is currently **Under Development**. Features and documentation are subject to change.

Approvox Backend is a robust API built under the OpenAPI 3.0.3 standard, designed to centralize the operational and financial management of modern agencies. Built with Laravel 12, it provides a secure and scalable foundation for agency workflows and financial intelligence.

## 🚀 Overview

The system utilizes a **Laravel Sanctum-based authentication** system with a clearly defined architectural separation between administrative roles and external clients. 

At its core, Approvox features a comprehensive **project management engine** that governs the entire development lifecycle—from initial quotations and digital contract acceptance to rigorous review and final delivery phases.

## ✨ Key Features

- **Team & Client Management**: Distinct modules for internal collaborators (with configurable hourly rates) and external clients (featuring automated on-boarding and automated account activation/password reset flows).
- **Financial Intelligence**: Real-time profitability calculations. The system contrasts agreed project prices against total costs derived from team time logs to provide accurate profit margin insights.
- **Kanban Adjustment Module**: Streamlined client-agency communication. Clients can report suggestions or corrections with file attachments, which are then assigned to team members and managed through a Kanban flow.
- **Administrative Dashboard**: A centralized view of critical agency metrics, including revenue forecasting, overall financial health, and team capacity monitoring.

## 🛠 Tech Stack

- **Framework**: [Laravel 12](https://laravel.com)
- **Authentication**: [Laravel Sanctum](https://laravel.com/docs/sanctum)
- **API Documentation**: [Scribe](https://scribe.knuckles.wtf/) (OpenAPI 3.0.3)
- **Database**: PostgreSQL (Recommended)
- **Testing**: PHPUnit / Feature Testing

## 📖 API Documentation

The API is fully documented using Scribe. Once the project is running, you can access the interactive documentation at:
`http://localhost:8000/docs`

## ⚙️ Installation

1. **Clone the repository**:
   ```bash
   git clone <repository-url>
   cd approvox-backend
   ```

2. **Install dependencies**:
   ```bash
   composer install
   ```

3. **Configure environment**:
   ```bash
   cp .env.example .env
   # Update your .env with database and mail credentials
   php artisan key:generate
   ```

4. **Run migrations & seeders**:
   ```bash
   php artisan migrate --seed
   ```

5. **Start the server**:
   ```bash
   php artisan serve
   ```

---
*Generated with ❤️ for Approvox Agency Management.*
