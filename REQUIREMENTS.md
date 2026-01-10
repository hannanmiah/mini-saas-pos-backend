# Project Name: Mini SaaS / POS Backend System (API-First)
Project Submission Deadline: 10 January 2026 at 10:00 AM

## 1. Problem Statement
   You are required to design and develop a Multi-Tenant POS / Inventory Management Backend System using
   Laravel.
   The system must be:
   - [x] API-first
   - [x] Secure
   - [x] Scalable
   - [x] Optimized for real-world production use
   Each business operates as an independent tenant, and strict data isolation between tenants is mandatory.

## 2. Authentication & Roles
   - [x] Implement authentication using Laravel Sanctum
   - [x] Support the following user roles:
     - [x] Owner
     - [x] Staff
   - [x] Apply role-based access control using Laravel Policies or Gates
   - [x] Authorization logic must not be hard-coded inside controllers

## 3. Multi-Tenancy (Critical Requirement)
   - [x] Each tenant (business) must have its own isolated data for:
     - [x] Products
     - [x] Customers
     - [x] Orders
   - [x] Tenant context must be resolved using the HTTP request header: `X-Tenant-ID`
   - [x] Data must be fully isolated between tenants at all levels (queries, authorization, and business logic)
   Under no circumstances should one tenant be able to access another tenant’s data.

## 4. Inventory & Orders
   **Product**
   Each product must include the following fields:
   - [x] Name
   - [x] SKU (must be unique per tenant)
   - [x] Price
   - [x] Stock quantity
   - [x] Low stock threshold

   **Order**
   - [x] Orders may contain multiple products
   - [x] Order creation must:
     - [x] Deduct stock accurately
     - [x] Prevent negative inventory
     - [x] Use database transactions
   - [x] Order statuses:
     - [x] Pending
     - [x] Paid
     - [x] Cancelled
   - [x] Cancelling an order must correctly restore stock

## 5. Reporting Module
   Implement the following reports:
   1. [x] Daily sales summary
   2. [x] Top 5 selling products (based on a selected date range)
   3. [x] Low stock report

   Reporting requirements:
   - [x] Queries must be optimized
   - [x] No N+1 query issues
   - [x] Use eager loading
   - [x] Apply appropriate database indexing where required

## 6. Validation & Security
   - [x] Use Form Request validation for all inputs
   - [x] Enforce authorization using Policies
   - [x] Protect against:
     - [x] Mass assignment vulnerabilities
     - [x] Unauthorized access
   - [x] Implement API rate limiting
   - [x] Ensure secure error handling without exposing sensitive system information

## 7. Performance Considerations
   - [x] Use eager loading wherever applicable
   - [x] Optimize database queries
   - [x] Apply appropriate database indexes
   - [x] Clearly explain all performance-related decisions in the README

## 8. API Design Standards
   - [x] Follow RESTful API conventions
   - [x] Maintain a consistent JSON response structure
   - [x] Use Laravel API Resources
   - [x] Implement pagination for list endpoints

## 9. Bonus (Optional – Not Mandatory)
   Additional credit will be given for implementing any of the following:
   - [x] PHPUnit feature tests
   - [x] Docker-based development setup
   - [ ] Swagger / OpenAPI documentation
   - [x] Background jobs for reporting or heavy operations

## 10. Submission Guidelines
   Please submit the following items:
   - [ ] GitHub repository link
   - [x] README.md including:
     - [x] Project setup instructions
     - [x] Architecture overview
     - [x] Multi-tenancy strategy
     - [x] Key design decisions and trade-offs
   - [ ] Sample Postman collection or API usage examples
   - [ ] A short video demonstration of the working system, clearly explaining:
     - The overall system architecture
     - How multi-tenancy is handled (tenant isolation)
     - Authentication and role-based access control
     - Inventory and order workflow (including stock handling)
     - Reporting features

   **Video Guidelines:**
   - Duration: 5–10 minutes
   - Screen recording with voice explanation is preferred
   - The video may be shared via Google Drive, YouTube (unlisted), or similar platforms

## 11. Disqualification Criteria
   Submissions may be rejected if:
   - Tenant isolation is missing or incorrectly implemented
   - Database transactions are not used for order-related operations
   - Authorization logic is placed directly inside controllers
   - Input validation is missing
   - The solution is clearly copied from tutorials without meaningful customization

## 12. Evaluation Focus
   Your submission will be evaluated based on:
   - Overall system architecture and code structure
   - Multi-tenant data isolation
   - Business logic correctness and transaction handling
   - Security and performance awareness
   - Code readability and documentation quality
