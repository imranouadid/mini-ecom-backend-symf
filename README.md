# 🛒 E‑Commerce API

A modern RESTful API for managing an e‑commerce platform. Built with **Symfony 6.4** and **API Platform 4.1**, this service powers product catalogs, categories, promotions, orders, and authentication with role‑based access control.

---

## 🚀 Features

* ✅ Category & product management
* ✅ Promotion code validation & discounts
* ✅ Secure authentication (JWT)
* ✅ User & role management (Admin / Customer)
* ✅ Order processing with detailed tracking
* ✅ Clean RESTful design with JSON payloads

---

##  Requirements

* ✅ [Docker](https://www.docker.com/get-started)
* ✅ [Make](https://www.gnu.org/software/make/)
---

## ⚙️ Installation

```bash
git clone git@gitlab.com:fr_kata_sf/c4-sf-2025-08-11-mini-ecomm-imra.git
cd c4-sf-2025-08-11-mini-ecomm-imra
make setup
```
API URL: http://localhost:8091/api <br>
After that you need create new admin account by executing this command:
```bash
make create-admin-account
```

---

## 🔐 Authentication

This API uses **JWT authentication**.

1. Register a new user: `POST /api/users`
2. Login to obtain a token: `POST /api/login`
3. Send the token in the `Authorization` header:

   ```http
   Authorization: Bearer <your_token>
   ```

---

## 📚 API Documentation

### 📦 Categories

| Method   | Endpoint               | Description     | Auth   |
|----------|------------------------|-----------------| ------ |
| `GET`    | `/api/categories`      | List categories | Public |
| `GET`    | `/api/categories/{id}`     | Get category    | Public |
| `POST`   | `/api/categories`      | Create category | Admin  |
| `PATCH`  | `/api/categories/{id}` | Update category | Admin  |
| `DELETE` | `/api/categories/{id}` | Delete category | Admin  |

### 🛍️ Products

| Method   | Endpoint             | Description         | Auth   |
|----------| -------------------- | ------------------- | ------ |
| `GET`    | `/api/products`      | List products       | Public |
| `GET`    | `/api/products/{id}` | Get product details | Public |
| `POST`   | `/api/products`      | Create product      | Admin  |
| `PATCH`  | `/api/products/{id}` | Update product      | Admin  |
| `DELETE` | `/api/products/{id}` | Delete product      | Admin  |

### 🎟️ Promotion Codes

| Method   | Endpoint                      | Description             | Auth   |
| -------- | ----------------------------- | ----------------------- | ------ |
| `GET`    | `/api/promotion_codes/{code}` | Validate promotion code | Admin |
| `POST`   | `/api/promotion_codes`        | Create promo code       | Admin  |
| `PATCH`    | `/api/promotion_codes/{id}`   | Update promo code       | Admin  |
| `DELETE` | `/api/promotion_codes/{id}`   | Delete promo code       | Admin  |

### 👤 Users

| Method | Endpoint          | Description       | Auth          |
| ------ |-------------------| ----------------- | ------------- |
| `POST` | `/api/users`      | Register new user | Public        |

### 🔑 Auth

| Method | Endpoint     | Description       | Auth   |
| ------ | ------------ | ----------------- | ------ |
| `POST` | `/api/login` | Login and get JWT | Public |

### 🧾 Orders

| Method   | Endpoint           | Description       | Auth                                |
|----------| ------------------ | ----------------- |-------------------------------------|
| `GET`    | `/api/orders`      | List orders       | Customer (own orders) / Admin (all) |
| `GET`    | `/api/orders/{id}` | Get order details | Customer (own order) / Admin        |
| `POST`   | `/api/orders`      | Create order      | Customer or admin                   |
| `PATCH`  | `/api/orders/{id}` | Update order      | Admin                               |
| `DELETE` | `/api/orders/{id}` | Delete order      | Admin                               |

---

## 📝 Role‑Based Access

* **Admin**: Full access to manage categories, products, promo codes, users, and orders.
* **Customer**: Can register, login, browse products, apply promo codes, and manage own orders.
* **Public**: Can view products and categories.

---

## 🧪 Example Request

```bash
  curl -X POST http://localhost:8091/api/orders \
    -H "Authorization: Bearer <your_token>" \
    -H "Content-Type: application/json" \
    -d '{
      "products": [
        {"id": 1, "quantity": 2},
        {"id": 3, "quantity": 1}
      ],
      "promotionCode": "SAVE10"
    }'
```

---

# Request examples
**Base URL:** `http://localhost:8091/api`

## 🔑 Authentication
### POST / login (PUBLIC)
- Request :
```bash
  {
    "email":"user@example.com",
    "password":"password"
  }
``` 
- Response:
```bash
  {
    "token":"eyJ0eXAiOiJKV1QiLCJhbGciOiJSUzI1NiJ9..."
  }
``` 


## 👤 Users
### POST / users (PUBLIC)
- Request:

```bash
  {
    "firstName":"John",
    "lastName":"Doe",
    "email":"john@example.com",
    "password":"password"
  }
```

- Response:
```bash
  {
    "id":1,
    "firstName":"John",
    "lastName":"Doe",
    "email":"john@example.com"
  }
```

## 📦 Categories
### GET /categories (PUBLIC)
- Response:
```bash
  [
    {
      "id":1,
      "name":"Kitchen"
    },
    {
      "id":2,
      "name":"Electronic"
    }
  ]
```

### GET /categories/{id}** (PUBLIC)
```bash
  {
    "id":1,
    "name":"Kitchen"
  }
```

### POST /categories** (ROLE_ADMIN)
- Request:
```bash
  {
    "name":"Smartphones"
  }
```
- Response:
```bash
  {
    "id":3,
    "name": "Smartphones"
  }
```

### PATCH /categories/{id}** (ROLE_ADMIN)
- Request:
```bash
  {
    "name":"Books"
  }
```
- Response:
```bash
  {
    "id":1,
    "name":"Books"
  }
```

### DELETE /categories/{id}** (ROLE_ADMIN)
Response: `204 No Content`

## 🛍️ Products
### GET /products** (PUBLIC)
- Response:
```bash
  [
    {
      "id":3,
      "name":"ErgoComfort Pro",
      "description":"...",
      "price":700.0,
      "stock":30,
      "SKU":"CHR-805",
      "category":
        {
          "id":2,
          "name":"Electronic"
          }
    }
  ]
```

### GET /products/{id}** (PUBLIC)
- Response:
```bash
  {
    "id":3,
    "name":"ErgoComfort Pro",
    "description":"...",
    "price":700.0,
    "stock":30,
    "SKU":"CHR-805",
    "category":
      {
        "id":2,
        "name":"Electronic"
      }
  }
```

### POST /products** (ROLE_ADMIN)
- Request:
```bash
  {
    "name":"Product",
    "description":"...",
    "price":400,
    "stock":30,
    "SKU":"ABCD34534",
    "category":2
  }
```
- Response:
```bash
  {
    "id":5,
    "name":"Product",
    "description":"...",
    "price":400.0,
    "stock":30,
    "SKU":"ABCD34534",
    "category":
      {
        "id":2,
        "name":"Electronic"
      }
    }
```

### PATCH /products/{id}** (ROLE_ADMIN)
- Request:
```bash
  {
    "name":"Updated",
    "stock":120
  }
```

- Response:
```bash
  {
    "id":5,
    "name":"Updated",
    "description":"...",
    "price":400.0,
    "stock":30,
    "SKU":"ABCD34534",
    "category":
      {
        "id":2,
        "name":"Electronic"
      }
    }
```

### DELETE /products/{id}** (ROLE_ADMIN)
- Response: `204 No Content`

## 🎟️ Promotion Codes
### GET /promotion_codes** (ROLE_ADMIN)
Response:
```bash
  [
    {
      "id":1,
      "code":"MF734873",
      "type":"percent",
      "value":10.0,
      "expiresAt":"2025-09-07",
      "active":true
    }
  ]
```

### GET /promotion_codes/{id}** (ROLE_ADMIN)
- Response:
```bash
  {
    "id":1,
    "code":"MF734873",
    "type":"percent",
    "value":10.0,
    "expiresAt":"2025-09-07",
    "active":true
  }
```

### POST /promotion_codes** (ROLE_ADMIN)
- Request:
```bash
  {
    "code":"SD546546",
    "type":"fixed",
    "value":10,
    "expiresAt":"2025-01-09"
  }
```
- Response:
```bash
  {
    "id":2,
    "code":"SD546546",
    "type":"fixed",
    "value":10.0,
    "expiresAt":"2025-01-09",
    "active":false
  }
```

### PATCH /promotion_codes/{id}** (ROLE_ADMIN)
- Request:
```bash
  {
    "isActive":true,
    "expiresAt":"2025-10-07"
  }
```
- Response:
```bash
{
    "id":2,
    "code":"SD546546",
    "type":"fixed",
    "value":10.0,
    "expiresAt":"2025-10-07",
    "active":false
  }
```

### DELETE /promotion_codes/{id}** (ROLE_ADMIN)
- Response: `204 No Content`

## 🧾 Orders
### GET /orders (ROLE_CUSTOMER/ROLE_ADMIN)
- Response:
```bash
  [
    {
      "id":"1f853ec0...",
      "customer":
      {
        "id":4,
        "firstName":"Imran",
        "lastName":"Ouadid"
      },
      "totalPrice":1200.0,
      "status":"pending",
      "orderDetails":
      [
        {
          "id":33,
          "product":
          {
            "id":3,
            "name":"ErgoComfort Pro",
            "price":700.0
          },
          "quantity":1
        }
      ]
    }
  ]
```

### GET /orders/{id} (ROLE_CUSTOMER/ROLE_ADMIN)
- Response:
```bash
  {
      "id":"1f853ec0...",
      "customer":
      {
        "id":4,
        "firstName":"Imran",
        "lastName":"Ouadid"
      },
      "totalPrice":1200.0,
      "status":"pending",
      "orderDetails":
      [
        {
          "id":33,
          "product":
          {
            "id":3,
            "name":"ErgoComfort Pro",
            "price":700.0
          },
          "quantity":1
        }
      ]
  }
```


### POST /orders (ROLE_CUSTOMER/ROLE_ADMIN)
- Customer Request:
```bash
  {
    "orderDetails":
    [
      {
        "quantity":2,
        "product":3
      }
    ]
  }
```

- Admin Request:
```bash
  {
    "customer":3,
    "orderDetails":
    [
      {
        "quantity":2,
        "product":3
      }
    ]
  }
```

- Request with Promo code:
```bash
  {
    "promoCode":"MK67437853",
    "orderDetails":
    [
      {
        "quantity":2,
        "product":3
      }
    ]
  }
```

- Response: Order object
```bash
  {
      "id":"1f853ec0...",
      "customer":
      {
        "id":4,
        "firstName":"Imran",
        "lastName":"Ouadid"
      },
      "totalPrice":1200.0,
      "status":"pending",
      "orderDetails":
      [
        {
          "id":33,
          "product":
          {
            "id":3,
            "name":"ErgoComfort Pro",
            "price":700.0
          },
          "quantity":1
        }
      ]
  }
```

### PATCH /orders/{id} (ROLE_ADMIN)
- Request:
```bash
  {
    "status":"processed"
  }
```

- Response: Updated order

### DELETE /orders/{id} (ROLE_ADMIN)
Response: `204 No Content`

## Rules
- **Categories:** Public view, admin modify, no delete if products exist
- **Products:** Public view, admin modify, no delete if orders exist
- **Orders:** Customers see own orders, admins see all
- **Promotion Codes:** Admin only access