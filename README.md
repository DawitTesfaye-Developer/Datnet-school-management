cd ~/Desktop/datnet-school-management && cat > README.md <<'MARKDOWN'
<!-- ═══════════════════════════════════════════════════════════════════════ -->
<!--                          DATNET — README.md                             -->
<!-- ═══════════════════════════════════════════════════════════════════════ -->

<div align="center">

<img src="frontend/public/logo.svg" alt="DATNET" width="220" />

# DATNET

### Unified School Management System

*One platform for the whole school — admissions, academics, attendance, exams, finance, HR, and every operational workflow.*

<br />

[![Laravel](https://img.shields.io/badge/Laravel-13-FF2D20?style=for-the-badge&logo=laravel&logoColor=white)](https://laravel.com)
[![Next.js](https://img.shields.io/badge/Next.js-16-000000?style=for-the-badge&logo=nextdotjs&logoColor=white)](https://nextjs.org)
[![PostgreSQL](https://img.shields.io/badge/PostgreSQL-16-4169E1?style=for-the-badge&logo=postgresql&logoColor=white)](https://www.postgresql.org)
[![TypeScript](https://img.shields.io/badge/TypeScript-5.7-3178C6?style=for-the-badge&logo=typescript&logoColor=white)](https://www.typescriptlang.org)

<br />

[![License](https://img.shields.io/badge/License-MIT-blue?style=flat-square)](LICENSE)
[![PRs Welcome](https://img.shields.io/badge/PRs-welcome-brightgreen?style=flat-square)](CONTRIBUTING.md)
[![Status](https://img.shields.io/badge/status-active-success?style=flat-square)](#roadmap)
[![Tests](https://img.shields.io/badge/tests-~85%20passing-success?style=flat-square)](backend/tests)

</div>

---

## 📖 Table of Contents

- [What is DATNET?](#-what-is-datnet)
- [Features](#-features)
- [Tech Stack](#-tech-stack)
- [Architecture](#-architecture)
- [Screenshots](#-screenshots)
- [Quick Start](#-quick-start)
  - [Prerequisites](#prerequisites)
  - [Docker setup](#option-a--docker-compose-recommended)
  - [Manual setup](#option-b--manual-host-native)
- [Configuration](#-configuration)
- [API Overview](#-api-overview)
- [Testing](#-testing)
- [Deployment](#-deployment)
- [Project Structure](#-project-structure)
- [Roles & Permissions](#-roles--permissions)
- [Roadmap](#-roadmap)
- [Contributing](#-contributing)
- [License](#-license)

---

## 🎯 What is DATNET?

**DATNET** is a secure, modular, multi-school-ready school management platform. It connects students, parents, teachers, school leaders, and support teams through role-specific experiences and shared data.

The initial build is deployed for one school while retaining a **tenant-aware architecture** for future expansion.

Built for the Ethiopian context (`ETB` currency, `Africa/Addis_Ababa` timezone, Amharic subject support) with full internationalization-ready configuration.

> 📄 Originally specified as *DATNET School Management System Master Project Proposal v1.0 (December 2026)*. This repository is the complete implementation of Phases 1–12.

---

## ✨ Features

<table>
<tr>
<td width="50%" valign="top">

### 🎓 Academic Management

- 📅 Academic years, terms & semesters
- 🏫 Grade levels, sections, departments
- 📚 Subjects, curricula, classrooms
- ⏰ Timetable & teacher assignments
- 🎉 Academic calendar & holidays

### 👥 Student Lifecycle

- 📝 Online/offline admission applications
- ✅ Approval workflow with section placement
- 🆔 Auto-generated student IDs
- 👨‍👩‍👧 Guardian records & linking
- 🚚 Transfer, withdrawal, graduation

### 📋 Attendance

- 📆 Daily, period, class, or subject-based
- ⏱️ Present / absent / late / excused
- ✍️ Draft → submit → approve workflow
- 🔒 Approved-record corrections with audit
- 📊 Percentage calculation & reports

### 📝 Examinations & Grading

- 🗓️ Exam periods, subjects, assessments
- 📈 Configurable grading scales
- ⚖️ Weighted percentage calculation
- 👩‍🏫 Bulk grade entry & validation
- 🚦 Submit → review → publish workflow
- 🏆 Report cards with class rank
- 🎓 Promotion eligibility check

</td>
<td width="50%" valign="top">

### 💰 Finance

- 💵 Fee structures per year/grade
- 📄 Invoices (single or bulk by section)
- 💳 Cash/bank/cheque/mobile payment
- ✔️ Pending → verified → reversed
- 🔄 Refunds with approval workflow
- 📊 Student statements
- 🧾 Non-destructive reversals & audit

### 👔 HR & Payroll

- 👤 Employee records & contracts
- 💼 Salary structures (allowance/deduction)
- 📅 Payroll periods (draft → active → closed)
- 🧮 Payslip generation from contracts
- 💳 Pay tracking & closing rules
- 📊 Period summaries

### 🏛️ Operations

- 📚 **Library** — books, copies, loans, fines
- 🚌 **Transport** — vehicles, routes, assignments
- 📦 **Inventory** — assets & allocations
- ⚠️ **Discipline** — incidents & actions

### 📢 Communication

- 📣 School-wide & role-targeted announcements
- 🔔 In-app notifications (bell + unread count)
- 📊 Reports — attendance, finance, enrollment
- 📥 Permission-aware exports

</td>
</tr>
</table>

---

## 🛠 Tech Stack

<table>
<tr>
<td><strong>Layer</strong></td>
<td><strong>Technology</strong></td>
<td><strong>Purpose</strong></td>
</tr>
<tr>
<td>Frontend</td>
<td><code>Next.js 16</code> + <code>TypeScript 5.7</code></td>
<td>Role-specific responsive web app (App Router)</td>
</tr>
<tr>
<td>UI</td>
<td><code>Tailwind CSS v4</code> + <code>lucide-react</code></td>
<td>Glassmorphic design system with brand tokens</td>
</tr>
<tr>
<td>Data fetching</td>
<td><code>TanStack Query 5</code></td>
<td>Caching, mutation, invalidation</td>
</tr>
<tr>
<td>Forms</td>
<td><code>React Hook Form 7</code> + <code>Zod 3</code></td>
<td>Client-side validation</td>
</tr>
<tr>
<td>Backend</td>
<td><code>Laravel 13</code> + <code>PHP 8.4</code></td>
<td>REST API, business logic, workflows</td>
</tr>
<tr>
<td>Authentication</td>
<td><code>Laravel Sanctum 5</code></td>
<td>Cookie-based SPA authentication</td>
</tr>
<tr>
<td>Authorization</td>
<td><code>Spatie Permission 7</code> + Laravel Policies</td>
<td>Role, permission, and record-level access</td>
</tr>
<tr>
<td>Database</td>
<td><code>PostgreSQL 16</code></td>
<td>Relational persistence, constraints, transactions</td>
</tr>
<tr>
<td>Cache / Queue</td>
<td><code>Redis 7</code> + <code>Laravel Horizon 6</code></td>
<td>Background jobs and caching</td>
</tr>
<tr>
<td>Storage</td>
<td><code>MinIO</code> / <code>S3</code></td>
<td>Protected document and media storage</td>
</tr>
<tr>
<td>Web server</td>
<td><code>Nginx 1.27</code></td>
<td>Reverse proxy and HTTP routing</td>
</tr>
<tr>
<td>Testing</td>
<td><code>Pest 4</code> · <code>Vitest</code> · <code>Playwright</code></td>
<td>Unit, feature, component, end-to-end tests</td>
</tr>
</table>

---

## 🏗 Architecture

**Modular monolith** — business domains kept separated inside a single Laravel app and one primary database. No microservices until scale, team ownership, or independent deployment requirements justify the operational cost.
