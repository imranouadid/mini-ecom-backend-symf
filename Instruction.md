# 🛍️ Backend E-shop Management Kata

**Version: 1.2**

## 🌟 Context

Build a simple, functional backend MVP for an e-commerce system. This kata focuses on creating the core backend services for product management, user authentication, and order handling, excluding any frontend implementation.

## 📋 Instructions

Develop a simplified MVP demonstrating basic e-commerce functionalities, including managing products, users, and orders. The backend should handle all business logic, validation, error handling, and data persistence.

### 🔧 Constraints

| Aspect                | Detail                                                           |
|-----------------------|----------------------------------------------------------------- |
| **⏱️ Recommended Time** | 2-4 hours (core MVP, excluding bonus features)                 |
| **🖥️ Backend**          | PHP Framework (align with job description: Symfony or Laravel) |
| **🚀 Installation**     | Easy installation & setup (e.g., using Docker)                 |
| **✍️ Authenticity**      | All code must be your own work                                 |
| **📜 Documentation**    | API documentation should be included in the README file        |

> **Note:** Focus on backend logic, ensuring API routes are well-structured and secured.

### 📦 Deliverables

The code must be available in this GitLab repository.

Once completed, inform us of the completion of the exercise via [this Google Form]("https://docs.google.com/forms/d/e/1FAIpQLScJLo01qFeIn-mkP5iUoT6J05fcVJkjfdIfwg1_8ZEuVHbqrg/viewform?usp=pp_url&entry.1667738751=imran.ouadid@gmail.com&entry.1031799305=72779723").

### 🏆 Evaluation Criteria

| Criteria              | Description                                                   |
|-----------------------|---------------------------------------------------------------|
| **Functionality**      | Fulfills basic API requirements (CRUD, user roles, order processing) |
| **Code Quality**       | Best practices, clean architecture, error handling, and validation |
| **Technical Proficiency** | Effective use of PHP frameworks, secured endpoints, and optimized database queries |
| **Comprehension**      | Ability to explain the backend logic and all implemented features |
| **Development Process** | Clear commit history and modular codebase                    |
| **Documentation**      | README.md with setup instructions, API routes, and architecture overview |

## 🚀 Challenge Details

### 📦 User Story 1: Product Creation

- Implement the ability to **create products** in the database.
- Each product should have the following attributes: name, description, price, stock, SKU, and category.
- Ensure validation for required fields and correct data types.

### 🛒 User Story 2: Order Management

- Create an order that includes multiple products.
- Ensure stock availability is checked before order confirmation.
- Each order should have: a unique ID, a list of ordered products, the total price, and a status (e.g., "pending", "processed", "delivered").
- Allow updating the order status as it progresses.

### 👥 User Story 3: User Management

- Implement user registration and login.
- Manage two roles: **admin** and **customer**.
- Admins should manage products and orders, while customers can create and view their orders.
- Secure API routes based on roles using token authentication (e.g., JWT).

## 🌟 Bonus Features (Optional)

- Promotion Codes: Implement discount codes that apply to the total order price.
- Order History: Allow customers to view their past orders.
- Caching: Add caching for frequently accessed products.

## 💡 Tips

| Area | Details                                                   |
|------|-----------------------------------------------------------|
| **Development** | • Prioritize core functionality like product creation and order management<br>• Ensure API security (e.g., role-based access control) |
| **Code & Documentation** | • Focus on clean and maintainable code<br>• Document API endpoints and architecture in the README |
| **Interview Preparation** | • Be ready to explain your approach, decision-making, and any challenges faced during implementation |
| **Skill Showcase** | • Demonstrate expertise in PHP frameworks, API design, and database management |

---

*Enjoy the challenge and keep growing!* 🌱