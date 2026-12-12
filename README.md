# 🚕 Taxi Booking System

**Projet de Fin d'Études (PFE) - 2ème Année BTS Développement des Systèmes d'Information**

A comprehensive web-based application designed to streamline taxi bookings, connecting passengers with drivers and administrators efficiently. This system includes user authentication, real-time ride booking, driver assignment, live map tracking, and a dedicated support ticketing system.

*Application web complète conçue pour rationaliser les réservations de taxi, en connectant efficacement les passagers, les chauffeurs et les administrateurs. Ce système comprend l'authentification des utilisateurs, la réservation de courses en temps réel, l'attribution des chauffeurs, le suivi cartographique en direct et un système dédié de tickets de support.*

---

## 📸 Screenshots

### 1. Admin Dashboard & Analytics
*Admin overview showing total/completed rides, a weekly earnings chart, and the latest incoming ride requests.*
![Admin Dashboard](./images/driver2.png)

### 2. Live Ride Tracking (Driver View)
*Detailed map view with driver information, active route, and options to call, chat, or view trip details.*
![Ride Tracking](./images/driver2.png)

### 3. Active Rides Management
*List of active and pending rides with OpenStreetMap integration, showing user details and accept/cancel buttons.*
![Active Rides](./images/driver3.png)

### 4. Support Ticket System
*Interface for users/drivers to create a new support ticket by selecting the issue type and describing the problem.*
![Support Ticket](./images/driver4.png)

### 5. User Dashboard
*The main landing page for users showing their total/completed rides and the "Start Your Ride Now" button.*
![User Dashboard](./images/user1.png)

### 6. Book a Ride Interface
*Form to select pickup/drop-off locations, date, time, and payment method (Cash), alongside a map preview.*
![Book Ride](./images/user2.png)

Driver Live Tracking Interface
*Real-time navigation view for the driver. Shows the active route on OpenStreetMap, driver details (name, vehicle info), and includes quick action buttons to call the client, message them, or open the separate chat page. It also displays live trip details like distance and estimated time.*
![Driver Live Tracking](./images/user3.png)

## ⚙️ Admin & System Features (Description)

Based on the system interface, the admin and driver dashboard includes the following capabilities:

*   **Dashboard Analytics:** Admins can view a summary of the total number of rides, completed rides, and graphical representations of weekly income and ride statistics.
*   **Ride Management:** Live monitoring of incoming requests. Admins/Drivers can accept or cancel rides directly from the dashboard.
*   **Live Map Integration:** Integration with OpenStreetMap to display the exact pickup and drop-off locations, along with the calculated route.
*   **Driver Communication:** Built-in buttons to call, message, or open a chat interface with the client directly from the active ride card.
*   **Support Ticketing System:** A dedicated "Create New Support Ticket" page where users can submit the type of issue, a title, and detailed problem descriptions for admin review within 24 hours.

---

## 📂 Project Structure

Here is an overview of the key directories and files:

*   **admin/** - Dashboard and controls for system administrators.
*   **driver_dashboard/** - Interface for drivers to manage their rides and view earnings.
*   **users/** - The main user portal containing the core logic:
    *   `index.php` - Landing page.
    *   `login.php` & `register_process.php` - Authentication.
    *   `book_ride.php` & `process_booking.php` - Ride creation logic.
    *   `my_rides.php` - User ride history.
    *   `find_driver.php` & `assign_driver.php` - Driver matching logic.
    *   `get_driver_location.php` - Location tracking.
    *   `chat_client.php` - Communication module.

---

## 🛠️ Technologies Used

*   **Backend:** PHP
*   **Database:** MySQL
*   **Frontend:** HTML5, CSS3, JavaScript, Bootstrap
*   **Map API:** OpenStreetMap (Leaflet)
*   **Environment:** XAMPP / WAMP

