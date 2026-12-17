# Car Rental System (PHP + MySQL/MariaDB)

## Setup
1. Import the database (creates `car_rental` + demo data):
   `mysql -u root < database/car_rental.sql`   (or import the file from phpMyAdmin)
2. Edit `config.php` if your MySQL user/password differ.
3. Put the folder in `htdocs` (XAMPP) or run `php -S localhost:8000` inside it, then open `index.php`.

## Demo accounts
| Role     | Email                  | Password      |
|----------|------------------------|---------------|
| Admin    | admin@carrental.com    | Admin@123     |
| Staff    | mona@carrental.com     | Staff@123     |
| Customer | ahmed@example.com      | Customer@123  |

## Roles
- **Customer**: register, search cars (brand, model, color, year, fuel, transmission, seats, branch, max price, availability for a period), reserve, cancel own reservation, view own payments.
- **Staff**: confirm / pick up / return reservations, record payments, view all reservations & payments, reports.
- **Admin**: everything staff can do + cars (add/edit/status), branches, employees (create/activate/deactivate), cancel any reservation.

## Reservation life cycle
`pending` -> `confirmed` (staff) -> `picked_up` (staff, from the start date) -> `completed` (staff; the car moves to the return branch). `cancelled` is possible from pending/confirmed.
Car status in the "status on a day" report is derived: Out of Service / Rented (picked up) / Reserved / Available.

## ERD
```mermaid
erDiagram
  BRANCHES ||--o{ EMPLOYEES : employs
  BRANCHES ||--o{ CARS : holds
  BRANCHES ||--o{ RESERVATIONS : "pickup / return"
  CUSTOMERS ||--o{ RESERVATIONS : makes
  CARS ||--o{ RESERVATIONS : "is booked in"
  RESERVATIONS ||--o{ PAYMENTS : "is paid by"
  EMPLOYEES ||--o{ PAYMENTS : receives
```
